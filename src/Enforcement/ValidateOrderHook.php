<?php

declare(strict_types=1);

namespace Trusteed\Enforcement;

use Trusteed\Enforcement\FailurePolicy;
use Trusteed\Enforcement\PriceSnapVerifier;
use Trusteed\Enforcement\RuleCode;
use Trusteed\Storage\FileCache;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Trusteed CEL Hook Handler for PrestaShop.
 *
 * IMPORTANT: `actionValidateOrderBefore` does NOT exist in PS 8.2 core (confirmed
 * by T000c spike). The primary blocking path for PS 8.x is the PaymentModule
 * override in override/classes/PaymentModule.php.
 *
 * This class:
 *  - Registers `actionValidateOrderBefore` for PS 9+ forward compatibility
 *    (no-op when the hook does not exist in PS 8.2).
 *  - Implements `actionCartSave` for non-blocking telemetry (early signal).
 *
 * @package Trusteed\Enforcement
 */
class ValidateOrderHook
{
    /** Módulo de pago pasado por el override (R022); vacío si no hay. */
    private string $paymentHint = '';

    /**
     * Frases fijas al comprador/agente (d57e71e37, f22991e9f; las mismas que
     * Magento, `CheckoutSubmitBefore.php`). Sin código de regla ni umbrales: el
     * motivo real del servidor va al log del comerciante, no a quien compra.
     */
    private const BLOCKED_MESSAGE = 'trusteed:CEL-BLOCKED — Your order could not be completed because it did not pass the store\'s agent verification rules. Please contact the store if you believe this is an error. requires_escalation: true';

    private const PENDING_REVIEW_MESSAGE = 'trusteed:CEL-PENDING-REVIEW — Your order is pending review and requires merchant approval before it can be completed. You will be notified once it has been reviewed. requires_escalation: true';

    /**
     * Plan 04 Task 8 — costura de prueba: de dónde sale el SnapshotClient.
     * `null` (lo que usan el override y el módulo) = MerchantResolver, como
     * siempre. `tests/enforcement/ValidateOrderHookAgenticFlowTest.php` inyecta
     * el cliente REAL con los bordes de red sustituidos.
     */
    private ?\Closure $snapshotClientFactory;

    /** Firma RFC 9421 del agente de navegador; null = la del módulo (se crea al usarla). */
    private ?BrowserAgentSignature $browserSignature;

    /** Firma ya verificada en una petición anterior de la sesión; null = la del módulo (tabla propia). */
    private ?BrowserSignatureSession $browserSession;

    public function __construct(?\Closure $snapshotClientFactory = null, ?BrowserAgentSignature $browserSignature = null, ?BrowserSignatureSession $browserSession = null)
    {
        $this->snapshotClientFactory = $snapshotClientFactory;
        $this->browserSignature      = $browserSignature;
        $this->browserSession        = $browserSession;
    }

    /**
     * Agente de navegador firmado (RFC 9421). Sólo en `enforce` cambia la clasificación, y sólo con
     * verified/spoofed: unverified, error o timeout dejan todo como estaba (fail-open). Nunca lanza.
     *
     * Si la petición del pedido no trae firma, usa la que se verificó antes en la MISMA sesión y carrito
     * ({@see BrowserSignatureSession}); `source` dice de dónde sale.
     *
     * @return array{agentic:bool, identity:?string, source:?string, verifiedAt:?string} identity = `wba:…` sólo si verified.
     */
    private function resolveBrowserSignature(int $shopId, \Cart $cart): array
    {
        $none = ['agentic' => false, 'identity' => null, 'source' => null, 'verifiedAt' => null];
        try {
            $this->browserSignature ??= new BrowserAgentSignature();
            $mode   = $this->browserSignature->mode($shopId);
            $result = $this->browserSignature->resolveFromServer($_SERVER, $shopId);
            if ($result !== null && $result['status'] !== 'error') {
                $result['source']     = BrowserSignatureSession::SOURCE_ORDER;
                $result['verifiedAt'] = null;
                $this->withSession(static fn (BrowserSignatureSession $s) => $s->apply($result, $cart, $shopId));
            } elseif ($mode !== 'off') {
                // Sin firma en el pedido, o una avería nuestra (error/timeout): se consulta lo guardado.
                $carried = $this->withSession(static fn (BrowserSignatureSession $s) => $s->recall($cart, $shopId));
                $result  = $carried ?? $result;
            }
            if ($result === null) {
                return $none;
            }
            $verified = $result['status'] === 'verified' && $result['identity'] !== '';
            if ($verified) {
                // Rastro en la fila (observe y enforce): qué firma se usó; el id de pedido lo enlaza actionValidateOrder.
                $this->withSession(static fn (BrowserSignatureSession $s) => $s->markUsed($cart, $shopId, (string) $result['source']));
                if ($result['source'] === BrowserSignatureSession::SOURCE_EARLIER) {
                    \PrestaShopLogger::addLog('[trusteed.browser_signature.carried] mode=' . $mode . ' source=' . $result['source'], 1);
                }
            }
            if ($mode !== 'enforce') {
                return $none;
            }
            if ($verified) {
                return ['agentic' => true, 'identity' => $result['identity'], 'source' => $result['source'], 'verifiedAt' => $result['verifiedAt']];
            }

            return $result['status'] === 'spoofed' ? ['agentic' => true, 'identity' => null, 'source' => $result['source'], 'verifiedAt' => null] : $none;
        } catch (\Throwable $e) {
            return $none;
        }
    }

    /**
     * La sesión se crea y se usa aparte: si su clase no carga (override desactualizado, `validateOrder` desde
     * cron o admin) o la BD falla, la firma de la propia petición del pedido se sigue usando. null si falla.
     *
     * @template T
     * @param \Closure(BrowserSignatureSession): T $fn
     * @return T|null
     */
    private function withSession(\Closure $fn)
    {
        try {
            $this->browserSession ??= new BrowserSignatureSession();

            return $fn($this->browserSession);
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function hasWebmcpMark(\Cart $cart): bool
    {
        if ((int) $cart->id <= 0 || !class_exists('Trusteed\\Storage\\CartAgentStorage')) {
            return false;
        }
        try {
            return \Trusteed\Storage\CartAgentStorage::getChannel((int) $cart->id) === 'webmcp';
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Register CEL hooks on the module.
     * Called from Trusteed::install().
     */
    public static function register(\Trusteed $module): void
    {
        // PS 9+ forward compat — no-op in PS 8.2 (hook does not exist in core)
        $module->registerHook('actionValidateOrderBefore');

        // Telemetry: cart add/update — non-blocking early signal
        $module->registerHook('actionCartSave');
    }

    /**
     * Unregister CEL hooks on the module.
     * Called from Trusteed::uninstall().
     */
    public static function unregister(\Trusteed $module): void
    {
        $module->unregisterHook('actionValidateOrderBefore');
        $module->unregisterHook('actionCartSave');
    }

    /**
     * PS 9+ pre-validate hook (forward compatibility).
     *
     * In PS 9+ if this hook exists in core, we block here too.
     * Throws PrestaShopException matching the PaymentModule override behavior.
     *
     * @param array $params May contain 'cart' key with the active Cart object.
     * @throws \PrestaShopException when the agent token fails CEL evaluation.
     */
    public function hookActionValidateOrderBefore(array $params): void
    {
        $cart = $params['cart'] ?? null;

        if (!($cart instanceof \Cart)) {
            return;
        }

        // GHSA-2j2x-5q52-g48m, D3: `PaymentModule::validateOrder()` stays
        // the single AUTHORITATIVE blocking point in every PS version this
        // module supports — this hook is belt-and-suspenders, never the only
        // defense (no PS9 core here to confirm whether Hook::exec() still
        // swallows an exception thrown from a hook). Logging immediately
        // before the re-throw means a blocked attempt on this path leaves a
        // searchable trail even if PS9 core discards what follows.
        try {
            $this->evaluateCart($cart);
        } catch (\PrestaShopException $e) {
            \PrestaShopLogger::addLog(
                '[trusteed.cel.ps9_hook_block_attempt] ' . $e->getMessage(),
                \PrestaShopLogger::LOG_SEVERITY_ERROR,
                null,
                'Cart',
                (int) $cart->id,
                true
            );
            throw $e;
        }
    }

    /**
     * Cart save hook — non-blocking telemetry (PS 8.2 + PS 9+).
     *
     * Kept as a registered, inert seam (no logging, no blocking).
     *
     * @param array $params May contain 'cart' key.
     */
    public function hookActionCartSave(array $params): void
    {
        $cart = $params['cart'] ?? null;

        if (!($cart instanceof \Cart)) {
            return;
        }

        $shopId  = MerchantResolver::currentShopId();
        if (!MerchantResolver::isEnabled($shopId)) {
            return;
        }

        // RUI-109: no per-save breadcrumb. It wrote one identical INFO row to ps_log on every
        // cart save of an agentic cart; the verdict log of the order hook already covers it.
    }

    /**
     * Shared evaluation logic used by PS 9+ hook and PaymentModule override.
     *
     * Pulls snapshot, verifies agent token, evaluates rules.
     * Throws PrestaShopException with UCP reason_code on BLOCK.
     *
     * @throws \PrestaShopException when CEL rules block the order.
     */
    public function evaluateCart(\Cart $cart, string $paymentHint = ''): void
    {
        // R022 (2026-10-26): módulo de pago que llega por el override de
        // PaymentModule::validateOrder(); es la señal cuando el POST no trae
        // `payment` (pasarelas de redirección, hooks de retorno, webservice).
        $this->paymentHint = $paymentHint;

        // D1 (plan 04, 2026-09-27) y Task 26: una excepción NUESTRA no bloquea
        // nunca a un humano ni es un permiso para un agente: se decide con
        // FailurePolicy (InternalErrorGuard) y sólo un agente sale retenido, con
        // `trusteed:CEL-INTERNAL-ERROR`. Un checkout cuyo token ni siquiera se
        // pudo leer cuenta como agente. Los veredictos de este método son
        // CelVerdictException y pasan intactos; una \PrestaShopException del
        // núcleo es una avería como cualquier otra.
        try {
            $isHuman = $this->resolveAgentToken($cart) === '';
        } catch (\Throwable $ignored) {
            $isHuman = false;
        }

        try {
            $this->evaluateCartUnguarded($cart);
        } catch (CelVerdictException $e) {
            throw $e;
        } catch (\Throwable $e) {
            InternalErrorGuard::resolve($e, !$isHuman, (int) $cart->id);
        }
    }

    /** El flujo de siempre; {@see evaluateCart} decide qué hacer con sus averías. */
    private function evaluateCartUnguarded(\Cart $cart): void
    {
        $shopId = MerchantResolver::currentShopId();

        if (!MerchantResolver::isEnabled($shopId)) {
            return;
        }

        // App Store remediation (2026-07-11): previously this method returned
        // immediately for any cart with no agent token ("human flow, not
        // subject to CEL") — which meant merchant-wide policy rules (R019
        // country restriction, R020 business hours, R030 max-order-amount,
        // etc., all routed to layer 2 by RuleCode::needsServer()) never applied to a human
        // checkout. `$agentToken` may now be '' — $claims stays null in that
        // case (no verification attempted, since there is nothing to verify)
        // and every AGENT-specific branch below is gated on `$claims !== null`
        // so it degrades to a no-op exactly as it already did for an absent
        // snapshot/misconfigured merchant. The shared Layer-2 evaluator
        // resolves each rule's `appliesTo` from ruleCode identity and safely
        // excludes AGENT-only rules (R001, etc.) when `agentId` is null.
        $agentToken = $this->resolveAgentToken($cart);
        // Plan 04 Task 8 (M3): un token PRESENTADO es un agente aunque no
        // verifique; sin token, humano. Es la única señal agéntica de PS.
        // Marca de servidor de las tools WebMCP del checkout (CartAgentStorage, no cookie): cuenta como agente.
        $isAgentic = FailurePolicy::isAgentic(null, $agentToken !== '', $this->hasWebmcpMark($cart));
        // Agente de navegador con firma RFC 9421 (sólo `enforce`): verified ⇒ identidad wba; spoofed ⇒ anónimo.
        $browser   = $this->resolveBrowserSignature($shopId, $cart);
        $isAgentic = $isAgentic || $browser['agentic'];

        $snapshotClient = $this->snapshotClientFactory !== null
            ? ($this->snapshotClientFactory)($shopId)
            : MerchantResolver::buildSnapshotClient($shopId);
        if ($snapshotClient === null) {
            // CEL sin configurar: `layer_disabled` (configuración, no avería) ⇒
            // nadie retenido, como con TRUSTEED_CEL_ENABLED apagado arriba.
            return;
        }

        // Plan 04 Task 22: `pullResult()` distingue un snapshot MANIPULADO (el
        // recién servido no verifica tras re-descargar el JWKS) de uno NO
        // DISPONIBLE (red, HTTP ≠ 200, caché que ya no verifica); la causa
        // decide ({@see onSnapshotUnavailable()}).
        $pulled  = $snapshotClient->pullResult();
        $payload = $pulled['payload'];
        if ($pulled['status'] !== SnapshotClient::PULL_OK || $payload === null) {
            $this->onSnapshotUnavailable(
                $shopId,
                $pulled['status'] === SnapshotClient::PULL_TAMPERED ? 'snapshot_verify_failed' : 'snapshot_pull_failed',
                $isAgentic,
                $agentToken !== ''
            );

            return;
        }

        $claims = null;
        $nonceAttrs = [];

        if ($agentToken !== '') {
            // Compute checkoutIntentHash from cart
            $intentHash = $this->computeCartHash($cart, $payload['merchantId'] ?? '');

            $verifier = new TokenVerifier(
                (array) ($payload['agentDidResolver'] ?? []),
                MerchantResolver::getMerchantId($shopId)
            );

            $claims = $verifier->verify($agentToken, $intentHash);

            if ($claims === null) {
                // Token PRESENTED but invalid — evaluate as unverified agent
                // under fallback policy. This is distinct from "no token at
                // all" (handled below the outer `if`), which must never hit
                // this fail-closed path.
                $fallback = MerchantResolver::getFallbackMode($shopId);
                if ($fallback === 'strict') {
                    throw new CelVerdictException(
                        'trusteed:R001 — Agent identity not verified. '
                        . 'requires_escalation: true'
                    );
                }
                // Plan 04 Task 8 (M3): fuera de strict el token inválido ya no
                // se trata como «sin token»: sigue siendo un agente (sin
                // identidad: agentId null) y el servidor lo ve (R001/R002).
                $nonceAttrs = array_merge($nonceAttrs, [
                    '_agent_token_present'           => 'true',
                    '_agent_token_signature_invalid' => 'true',
                ]);
            } else {
                // Spec-048 P2.8 — single-use replay protection via backend
                // nonce-consume. verify() guarantees the single-use identifier
                // (`nonce`, or the legacy `jti` alias; claims['jti']) is present +
                // well-formed; consume it now so any subsequent reuse of the
                // same token returns REPLAY. Failure_mode tri-state (Gap 5/6
                // parity with WC):
                //   ACCEPTED      → continue
                //   REPLAY        → treat as INVALID, apply fallbackMode (strict throws)
                //   INDETERMINATE → strict=block (throws), balanced/permissive=allow + telemetry attr
                $nonceAttrs = $this->consumeAgentNonce($snapshotClient, $shopId, $claims);
                // Plan 04 Task 29c (L1): un token REUTILIZADO ya no prueba
                // identidad. Fuera de strict (que lanzó arriba) el agente sigue
                // siéndolo, pero anónimo: sin DID, sin trust score, sin reglas
                // locales de identidad. INDETERMINATE conserva la identidad
                // (el token sí verificó; la allowlist del servidor no exime con
                // `_agent_token_nonce_unavailable`).
                if (($nonceAttrs['_agent_token_replay'] ?? '') === 'true') {
                    $claims = null;
                }
            }
        }

        // Local (offline) tier-1 rules from the snapshot — R001/R043 etc. are
        // genuinely agent-specific (evaluateRule()'s default branch ALLOWs
        // any rule it does not explicitly implement), so this loop is
        // meaningless — and must not run — without verified claims.
        if ($claims !== null) {
            $rules = (array) ($payload['rules'] ?? []);
            foreach ($rules as $rule) {
                if (!is_array($rule)) {
                    continue;
                }

                $ruleCode = (string) ($rule['ruleCode'] ?? '');
                $decision = $this->evaluateRule($rule, $claims, $payload);

                if ($decision === 'BLOCK') {
                    $rulePrefix  = preg_match('/^(R\d{3})/', $ruleCode, $m) ? $m[1] : substr($ruleCode, 0, 4);
                    $helpUrl     = 'https://trusteed.xyz/es/agent-rules#' . $rulePrefix;
                    // B4 (revisión 2026-10-10): código de regla, mensaje y enlace van al
                    // log del comerciante; el comprador ve la frase fija (d57e71e37).
                    \PrestaShopLogger::addLog(
                        '[trusteed.cel.block] ' . self::jsonLog([
                            'ruleCode' => $ruleCode,
                            'reason'   => (string) ($rule['localizedMessage'] ?? 'Checkout blocked by Trusteed CEL policy.'),
                            'help'     => $helpUrl,
                            'tier'     => 'local',
                        ]),
                        \PrestaShopLogger::LOG_SEVERITY_WARNING,
                        null,
                        'Cart',
                        (int) $cart->id,
                        true
                    );
                    throw new CelVerdictException(self::BLOCKED_MESSAGE);
                }
            }
        }

        $rules = (array) ($payload['rules'] ?? []);

        // ── Capa 2: toda regla habilitada que no se decide localmente ────────
        // P0-3: membership resolved on the NORMALISED code. Plan 04 Task 8
        // (A9): derivada de RuleCode::LOCAL_ONLY_SHORT_CODES (vacía), ya no de
        // la lista «tier-2» R002–R030 escrita a mano, que dejaba sin evaluar
        // R001 y todo lo ≥R031 (un comerciante con sólo R035 no llegaba aquí).
        //
        // Barrido 2026-10-10 (f15dde1e9): la consulta ya NO depende de que el
        // snapshot traiga reglas habilitadas. Los techos de plataforma R052/R053
        // los inyecta sólo el evaluador de capa 2 (sin fila del comerciante), y el
        // kill-switch y la salvaguarda R005 también viven allí; con
        // `RuleCode::needsServer($rules)` un comerciante sin reglas quedaba sin
        // ellos. `needsServer` sigue siendo el contrato del fixture compartido
        // («¿hay una regla habilitada que el port no evalúe?»), no la puerta.
        // Sin reglas habilitadas no hay nada que HACER CUMPLIR si el servidor cae:
        // `hasEnforcingServerRule` es false y el bloque de avería no bloquea.
        $needsServer = true;

        // App Store remediation (2026-07-11): Layer-2 must run even without
        // verified claims (organic checkout) — $agentId is null in that case
        // and the shared evaluator's ruleCode-identity `appliesTo` partition
        // safely excludes AGENT-only rules while still evaluating universal
        // ones (R014/R018/R019/R020/R025/R027/R030) against orderContext.
        if ($needsServer) {
            $agentId         = $claims !== null ? (string) ($claims['agentId'] ?? '') : null;
            $identityLevel   = null;
            if (($agentId === null || $agentId === '') && $browser['identity'] !== null) {
                $agentId       = $browser['identity'];
                $identityLevel = 'verified_signature';
            }
            $agentTrustScore = isset($claims['trustScore']) ? (float) $claims['trustScore'] : null;
            $products        = $cart->getProducts();
            $cartTotalCents  = (int) round((float) $cart->getOrderTotal(true, \Cart::BOTH) * 100);
            $currency        = \Currency::getCurrencyInstance((int) $cart->id_currency)->iso_code ?? 'EUR';

            $psCartCtx = $this->buildCartContext($cart, $claims ?? [], $payload);
            // Merge spec-048 P2.8 nonce-consume flags (replay/indeterminate) into
            // cartAttributes so backend tier-2 evaluators can react.
            if (!empty($nonceAttrs)) {
                if (!isset($psCartCtx['cartAttributes']) || !is_array($psCartCtx['cartAttributes'])) {
                    $psCartCtx['cartAttributes'] = [];
                }
                $psCartCtx['cartAttributes'] = array_merge($psCartCtx['cartAttributes'], $nonceAttrs);
            }
            $layer2 = $snapshotClient->callRulesEvaluate(
                $agentId,
                $cartTotalCents,
                $currency,
                count($products),
                $agentTrustScore,
                $psCartCtx,
                $isAgentic,
                $identityLevel
            );

            $fallback = MerchantResolver::getFallbackMode($shopId);
            if ($layer2 === null) {
                // Sprint C T13: try the 24h local snapshot cache before
                // applying FallbackMode. See PaymentModule::runCelEvaluation
                // and `docs/analysis/rules_claude.md` §4.1 / §6.2.
                $cached = $snapshotClient->getLocalSnapshotCache();
                if ($cached !== null) {
                    \PrestaShopLogger::addLog(
                        sprintf(
                            '[trusteed.snapshot.cache_fallback] {"merchantId":"%s","cacheAgeSeconds":%d,"reason":"layer2_unavailable"}',
                            (string) MerchantResolver::getMerchantId($shopId),
                            (int) $cached['ageSeconds']
                        ),
                        \PrestaShopLogger::LOG_SEVERITY_WARNING,
                        null,
                        'Cart',
                        (int) $cart->id,
                        true
                    );

                    // App Store remediation follow-up (2026-07-11): the
                    // cached snapshot was previously ONLY used for this log
                    // breadcrumb — nothing actually re-evaluated the cart
                    // against it, so a merchant's own safety-valve rules
                    // (max order amount, blocked countries, business hours,
                    // PO-box block, gift-card cap...) silently never fired
                    // during a Layer-2 outage. Evaluate the offline-capable
                    // subset now, using the same last-known-good rules[].
                    $cachedRules = $this->decodeCachedSnapshotRules($cached['jws']);
                    // Plan 04 Task 8 (A8): a un humano sólo le aplican las
                    // reglas ALL/HUMAN del comerciante (el tope de R030…).
                    $cachedRules = $cachedRules === null ? null : FailurePolicy::offlineRulesFor($cachedRules, $isAgentic);
                    if ($cachedRules !== null) {
                        $offlineBlock = OfflineSafetyValveEvaluator::evaluate(
                            $cachedRules,
                            [
                                'cartTotalCents' => $cartTotalCents,
                                'itemCount' => count($products),
                                'billingCountry' => $psCartCtx['billingCountry'] ?? null,
                                'shippingCountry' => $psCartCtx['shippingCountry'] ?? null,
                                'lineItems' => $psCartCtx['lineItems'] ?? [],
                                // M1: actor signal for the valve's currency branch.
                                'agentCheckout' => $isAgentic,
                            ],
                            $psCartCtx['cartAttributes'] ?? []
                        );
                        if ($offlineBlock !== null) {
                            \PrestaShopLogger::addLog(
                                '[trusteed.offline_safety_valve] ' . self::jsonLog([
                                    'ruleCode' => $offlineBlock['ruleCode'],
                                    'reason'   => $offlineBlock['reason'],
                                ]),
                                \PrestaShopLogger::LOG_SEVERITY_WARNING,
                                null,
                                'Cart',
                                (int) $cart->id,
                                true
                            );
                            // El detalle (regla y umbral) queda en el log de arriba;
                            // al comprador, frase fija (d57e71e37, como Magento).
                            throw new CelVerdictException(self::BLOCKED_MESSAGE);
                        }
                    }
                }

                // Plan 04 Task 22 (I1-PS): tras la válvula sin bloqueo —con
                // caché o sin ella— decide el modo, SÓLO para agentes. Antes,
                // con caché nunca se consultaba y un agente en `strict` pasaba;
                // y como cada pull correcto escribe esa caché, era el caso normal.
                // OBSERVE-only server rules: even in strict, do not block.
                $hasEnforce = RuleCode::hasEnforcingServerRule($rules);
                if ($hasEnforce && FailurePolicy::decideOnDegradedEnforcement(
                    FailurePolicy::KIND_EVALUATOR_UNAVAILABLE,
                    $isAgentic,
                    $agentToken !== '',
                    $fallback,
                    false
                ) === 'BLOCK') {
                    throw new CelVerdictException(
                        'trusteed:CEL-TIMEOUT — Rules evaluation service unavailable. requires_escalation: true'
                    );
                }

                if ($snapshotClient->claimFallbackLogSlot()) {
                    \PrestaShopLogger::addLog(
                        sprintf(
                            '[trusteed.snapshot.fallback_open] {"merchantId":"%s","fallbackMode":"%s","reason":"%s"}',
                            (string) MerchantResolver::getMerchantId($shopId),
                            $fallback,
                            $cached !== null ? 'layer2_unavailable_cached' : 'layer2_unavailable_no_cache'
                        ),
                        \PrestaShopLogger::LOG_SEVERITY_WARNING,
                        null,
                        'Cart',
                        (int) $cart->id,
                        true
                    );
                }
            } elseif ($layer2['decision'] === 'BLOCK') {
                // H2: R043 HITL outcomes (decision=BLOCK + ucp.state=
                // requires_escalation + ucp.reason_code=trusteed:R043…) must be
                // HONORED via R043HitlGate rather than treated like a plain block
                // or, worse, allowed. In the PS validateOrder() context the only
                // safe primitive is to NOT create the order (a true create-then-
                // freeze would require manipulating the parent order state, which
                // is out of scope for the enforcement seam). We therefore block
                // with the gate-derived R043 reason/evaluation id and log the
                // freeze intent so the merchant dashboard escalation is traceable.
                if (R043HitlGate::isHitlResponse($layer2)) {
                    $freeze   = R043HitlGate::buildFreezePayload($layer2);
                    $ruleCode = $freeze['rule_code'] !== '' ? $freeze['rule_code'] : 'R043';
                    \PrestaShopLogger::addLog(
                        sprintf(
                            '[trusteed.r043_hitl] {"ruleCode":"%s","evaluationId":"%s","action":"block_pending_review"}',
                            $ruleCode,
                            $freeze['evaluation_id']
                        ),
                        \PrestaShopLogger::LOG_SEVERITY_WARNING,
                        null,
                        'Cart',
                        (int) $cart->id,
                        true
                    );
                    // H5(b): mirror Magento's local quote freeze (is_active=0 +
                    // QUOTE_META_HITL_PENDING) with a durable per-cart pending
                    // record before aborting. The throw below keeps the order
                    // from being created (parity with Magento, which also throws
                    // and creates no order).
                    $this->applyHitlFreeze($cart, $freeze);
                    // Regla, motivo y umbral ya van al log ([trusteed.r043_hitl]); el
                    // comprador ve la frase fija de «pendiente de revisión» (como Magento).
                    throw new CelVerdictException(self::PENDING_REVIEW_MESSAGE);
                }

                $blockedCode   = $layer2['ruleCode'] !== '' ? $layer2['ruleCode'] : 'R000';
                $blockedReason = $layer2['reason'] !== '' ? $layer2['reason'] : 'Checkout blocked by Trusteed CEL policy.';
                // d57e71e37 / f22991e9f: el motivo literal del servidor (con umbrales) y
                // el código de regla (R066…) no se copian al comprador ni al agente.
                // Quedan en el log del comerciante; el mensaje es una frase fija.
                \PrestaShopLogger::addLog(
                    '[trusteed.cel.block] ' . self::jsonLog(['ruleCode' => $blockedCode, 'reason' => $blockedReason]),
                    \PrestaShopLogger::LOG_SEVERITY_WARNING,
                    null,
                    'Cart',
                    (int) $cart->id,
                    true
                );
                // Con `agent_reason` (saneado) el comprador recibe la frase de categoría;
                // sin él (servidor antiguo) la frase fija genérica.
                throw new CelVerdictException(
                    AgentReason::message('trusteed:CEL-BLOCKED', $layer2['agentReason'] ?? null, self::BLOCKED_MESSAGE, (string) $currency)
                );
            }
        }

        // ALLOW path: persist agentDid so OrderEventsEmitter can include it
        // in the webhook payload for R023 agentIdHash propagation to PlatformOrder.
        // Plan 04 Task 22: `verify()` devuelve el DID verificado en `agentId`
        // (nunca `iss`, así que esto no se ejecutaba jamás) y sólo cuenta con el
        // nonce ACEPTADO ($nonceAttrs vacío): ni REPLAY ni INDETERMINATE.
        if (
            $claims !== null
            && $nonceAttrs === []
            && isset($claims['agentId'])
            && (string) $claims['agentId'] !== ''
            && (int) $cart->id > 0
            && class_exists('Trusteed\\Storage\\CartAgentStorage')
        ) {
            try {
                \Trusteed\Storage\CartAgentStorage::set((int) $cart->id, (string) $claims['agentId']);
            } catch (\Throwable) {
                // Non-fatal — R023 will fail-open.
            }
        }
    }

    /**
     * Resolve agent token from cart attributes or cookie.
     *
     * GHSA-2j2x-5q52-g48m issue 2 (D1): `\Cart` (and its parent
     * `\ObjectModel`) does not define `getContext()` — that was always a
     * fatal `\Error`, thrown before the signed rule snapshot was even
     * requested, for every checkout that reached this method without
     * `_trusteed_agent_token` already in the POST body. That is every
     * organic human checkout, plus any agent relying on the cookie fallback
     * instead of the request parameter. The correct PrestaShop API for the
     * current request's cookie jar is `\Context::getContext()->cookie`.
     */
    private function resolveAgentToken(\Cart $cart): string
    {
        // Task 26: la lectura vive en InternalErrorGuard (el override la usa
        // sin carrito); una sola fuente para la señal agéntica.
        return InternalErrorGuard::presentedToken();
    }

    /**
     * App Store remediation follow-up (2026-07-11) — decode the `rules[]`
     * array from a cached, already-verified snapshot JWS (written by
     * SnapshotClient::pull() only after signature verification, so no
     * re-verification — and no JWKS network call — is needed here; this
     * runs on the Layer-2-unavailable path specifically to avoid one).
     *
     * @return array|null Snapshot `rules[]`, or null on any decode failure.
     */
    private function decodeCachedSnapshotRules(string $jws): ?array
    {
        $payload = SnapshotPayloadDecoder::payloadOfCachedVerifiedJws($jws);
        if (!is_array($payload) || !isset($payload['rules']) || !is_array($payload['rules'])) {
            return null;
        }
        return $payload['rules'];
    }

    /**
     * Compute a checkoutIntentHash from cart contents for offline token binding.
     *
     * ── M2 INVESTIGATION NOTE — canonical format divergence (documented, NOT changed)
     *
     * The CANONICAL checkoutIntentHash SSOT is the TypeScript JCS (RFC 8785)
     * implementation at
     *   packages/shared/src/enforcement/checkout-intent-hash.service.ts
     *     ::computeCheckoutIntentHash()
     * which produces `sha256:<hex>` over a fixed field set
     * {billingCountry, cartTotalCents, currency, customerEmailHash,
     *  discountCodes, itemCount, lineItems[{id,priceCents,qty}], paymentMethod,
     *  shippingCountry, taxAmountCents}, keys sorted lexicographically.
     *
     * This PS routine instead emits a BARE sha256 hex (no `sha256:` prefix) over
     * a different, smaller shape {merchantId, lineItems[{id,qty}], currency}
     * via plain json_encode (NOT JcsCanonicalize). This DIVERGES from the SSOT.
     *
     * Why it is intentionally left as-is here:
     *   - `computeCheckoutIntentHash` has NO production caller in apps/ — the
     *     backend does not currently mint agent tokens that embed the JCS hash;
     *     the agent/SDK side supplies the token's checkoutIntentHash.
     *   - The deployed, WC-parity model (wp-plugin token-verifier) likewise uses
     *     a platform-specific cart identifier, not the JCS hash.
     *   - Switching this to JCS unilaterally (without the agent-side minting the
     *     SAME field set) would make NO token match → every agentic order
     *     rejected. That is a worse failure than the current best-effort binding.
     *
     * ACTION REQUIRED FOR ALIGNMENT (future, coordinated): port
     * `computeCheckoutIntentHash` to PHP using JcsCanonicalize (src/Hmac/),
     * emit the `sha256:` prefix and the full field set, AND verify against the
     * cross-language golden vectors — simultaneously with the token-minting side.
     * Do NOT change one side in isolation.
     */
    private function computeCartHash(\Cart $cart, string $merchantId): string
    {
        $products = $cart->getProducts();
        $items    = [];

        foreach ($products as $p) {
            $items[] = [
                'id'  => (string) ($p['id_product'] ?? ''),
                'qty' => (int) ($p['cart_quantity'] ?? 0),
            ];
        }

        usort($items, static fn($a, $b) => strcmp($a['id'], $b['id']));

        $canonical = json_encode([
            'merchantId' => $merchantId,
            'lineItems'  => $items,
            'currency'   => $cart->id_currency ?? '',
        ], JSON_THROW_ON_ERROR);

        return hash('sha256', $canonical);
    }

    /**
     * Evaluate a single rule against verified agent claims.
     * Returns 'ALLOW' or 'BLOCK'.
     */
    private function evaluateRule(array $rule, array $claims, array $snapshot): string
    {
        $ruleCode = (string) ($rule['ruleCode'] ?? '');
        $enabled  = (bool) ($rule['enabled'] ?? true);

        if (!$enabled) {
            return 'ALLOW';
        }

        // P0-3: dispatch on the NORMALISED code — a canonical row
        // (`R001.verified-agent-required`) used to fall through to `default`
        // and return ALLOW, i.e. the offline layer was inert in silence.
        switch (RuleCode::shortCode($ruleCode)) {
            case 'R001':
                // Agent identity must be verified
                return isset($claims['agentId']) && $claims['agentId'] !== '' ? 'ALLOW' : 'BLOCK';

            // R007.cross-merchant-abuse-signal — NO SOPORTADA aquí
            // (decisión 2026-07-30).
            //
            // Lo que había: un `trustScore < 0.3` con un comentario encima que
            // decía "High-risk country check" — o sea que ni hacía lo que el
            // comentario afirmaba ni lo que el nombre canónico de la regla dice.
            // Era la TERCERA lectura distinta del mismo código: el catálogo
            // mira la señal de abuso cross-merchant, la Shopify Function hacía
            // un control de países (semántica legacy) y esto miraba confianza.
            //
            // La señal canónica es estado cross-merchant que vive en la base de
            // datos del backend; este evaluador es el camino OFFLINE, sin acceso
            // a ella. Devolver ALLOW aquí no es fail-open sobre una señal
            // disponible: es que la señal no existe en este contexto. El
            // veredicto autoritativo de R007 lo da la capa 2 (REST).
            //
            // Si lo que se quería era el umbral de confianza, la regla es R006
            // (`provider-confidence-tier`); si era el país, R014/R019.
            case 'R007':
                return 'ALLOW';

            default:
                // Unknown rules default to ALLOW (fail-open for unimplemented)
                return 'ALLOW';
        }
    }

    /**
     * Spec-048 4.9 — señales de carrito que ESTA instalación sabe proyectar.
     *
     * Es la mitad "qué aporto" del contrato cuya otra mitad es
     * `RULE_SIGNALS_READ` ("qué lee cada regla") en el servidor. Cruzarlas
     * convierte el silencio de `NO_SIGNAL` —una regla activada en ENFORCE que
     * nunca dispara porque su señal no llega— en un aviso que el comerciante
     * ve al activarla.
     *
     * La lista NO se mantiene a ojo: el gate
     * `signals-provided-plugin-declarations.test.ts` (en `packages/shared`)
     * lee el cuerpo de `buildCartContext()` y exige que coincida exactamente
     * con las claves que escribe.
     *
     * @return string[]
     */
    public static function signalsProvided(): array
    {
        return [
            '_agent_key_age_hours',
            '_autorenew',
            '_b2b_order',
            '_lowest_stock',
            '_price_delta_bps',
            '_product_categories',
            '_product_platform',
            '_purchase_order_hash',
            '_requested_scopes',
            '_return_policy_mismatch',
            '_shipping_po_box',
            '_subscription',
        ];
    }

    /**
     * Build enriched cart context from PrestaShop Cart for Layer-2 evaluation.
     * All fields are best-effort; missing data is omitted (fail-open for context).
     *
     * SIGNALS_PROVIDED_BUILDER_START — ancla del gate de 4.9: todo lo que este
     * cuerpo escriba en `$cartAttributes` tiene que estar en
     * `signalsProvided()`.
     */
    private function buildCartContext(\Cart $cart, array $agentResult = [], array $snapshot = []): array
    {
        $ctx = [];

        try {
            $cartAttributes    = [];
            $lineItems         = [];
            $productCategories = [];
            $lowestStock       = PHP_INT_MAX;
            $hasSubscription   = false;

            // R022: el nombre del módulo (pista del override, lo que el servidor
            // conoce) manda; el POST `payment` sólo si no hay pista. Los overrides
            // instalados se actualizan al reinstalar/resetear el módulo.
            $paymentGateway = $this->paymentHint;
            if ($paymentGateway === '') {
                $paymentGateway = \Tools::getValue('payment', '');
            }
            if (!is_string($paymentGateway)) {
                $paymentGateway = '';
            }
            if ($paymentGateway !== '') {
                // Strip anything outside [a-z0-9_-] — gateway IDs are always slug-like.
                $ctx['paymentMethod'] = strtolower(preg_replace('/[^a-zA-Z0-9_\-]/', '', $paymentGateway));
            }

            // R015: Price snapshot stored in cookie at cart-add time.
            // B4: HMAC-verified envelope only — raw client cookies are rejected.
            // The merchant HMAC key arrives via R015.params.priceSnapHmacKeyHex
            // inside the signed snapshot (server-controlled, not agent-writable).
            $priceSnapshotKey = 'trusteed_price_snap_' . (int) $cart->id;
            $priceSnapshotRaw = isset($_COOKIE[$priceSnapshotKey]) ? (string) $_COOKIE[$priceSnapshotKey] : '';
            $hmacKeyHex       = $this->resolveR015HmacKey($snapshot);
            $priceSnapshot    = PriceSnapVerifier::verify($priceSnapshotRaw, $hmacKeyHex);
            $maxPriceDeltaBps = 0;

            foreach ($cart->getProducts() as $p) {
                $productId  = (int) ($p['id_product'] ?? 0);
                $qty        = (int) ($p['cart_quantity'] ?? 1);
                $priceCents = (int) round((float) ($p['price_wt'] ?? $p['price'] ?? 0) * 100);

                $lineItems[] = [
                    'id'         => (string) $productId,
                    'qty'        => $qty,
                    'priceCents' => $priceCents,
                ];

                // R015: Compare current price to snapshot price if available.
                $pid = (string) $productId;
                if (isset($priceSnapshot[$pid]) && (int) $priceSnapshot[$pid] > 0) {
                    $origCents = (int) $priceSnapshot[$pid];
                    $deltaBps  = (int) round(abs($priceCents - $origCents) / $origCents * 10000);
                    if ($deltaBps > $maxPriceDeltaBps) {
                        $maxPriceDeltaBps = $deltaBps;
                    }
                }

                $stock = \StockAvailable::getQuantityAvailableByProduct($productId, 0);
                if ($stock < $lowestStock) {
                    $lowestStock = $stock;
                }

                // R026: subscription detection via product features (best-effort).
                // PS has no native subscription type — modules typically add a Feature.
                if (!$hasSubscription && $productId > 0) {
                    try {
                        $features = \Product::getFeaturesStatic($productId);
                        foreach ($features as $feat) {
                            $featName = strtolower((string) ($feat['name'] ?? ''));
                            if (strpos($featName, 'subscription') !== false
                                || strpos($featName, 'recurring') !== false
                                || strpos($featName, 'abonnement') !== false
                                || strpos($featName, 'suscripcion') !== false
                            ) {
                                $hasSubscription = true;
                                break;
                            }
                        }
                    } catch (\Throwable $ignored) {
                        // Best-effort — never block on feature extraction failure
                    }
                }

                $catId = (int) ($p['id_category_default'] ?? 0);
                if ($catId > 0) {
                    $cat = new \Category($catId, \Context::getContext()->language->id);
                    if (\Validate::isLoadedObject($cat)) {
                        $productCategories[] = $cat->link_rewrite;
                    }
                }
            }

            // R034 compara el SKU del comerciante con `lineItems[].id`: además del id
            // numérico viaja la referencia como línea alias (qty 0, precio 0). Van
            // aparte para que el bucle R013 de abajo siga viendo sólo líneas reales.
            $aliasLines = LineItemAliases::forProducts($cart->getProducts(), $lineItems);
            $ctx['lineItems'] = array_merge($lineItems, $aliasLines);

            // Shipping / billing country from delivery address
            $addressId = (int) $cart->id_address_delivery;
            if ($addressId > 0) {
                $addr = new \Address($addressId);
                if (\Validate::isLoadedObject($addr)) {
                    $country = \Country::getIsoById($addr->id_country);
                    if ($country) {
                        $ctx['shippingCountry'] = strtoupper((string) $country);
                        $ctx['billingCountry']  = strtoupper((string) $country);

                        $addrLine = trim((string) ($addr->address1 ?? ''));
                        // Audit docs/analysis/rules.md L228 — multi-language
                        // PO-box coverage (en/es/fr/de/it/pt/nl/ru/zh/ja).
                        if ($addrLine !== '' && self::detectPoBox($addrLine)) {
                            $cartAttributes['_shipping_po_box'] = 'true';
                        }
                    }
                }
            }

            if (!empty($productCategories)) {
                $cartAttributes['_product_categories'] = implode(',', array_unique($productCategories));
                $cartAttributes['_product_platform']   = 'prestashop';
            }
            if ($lowestStock !== PHP_INT_MAX) {
                $cartAttributes['_lowest_stock'] = (string) $lowestStock;
            }
            if ($hasSubscription) {
                $cartAttributes['_subscription'] = 'true';
                $cartAttributes['_autorenew']    = 'true';
            }

            // Applied cart rule codes
            $coupons = \CartRule::getCustomerCartRules(
                \Context::getContext()->language->id,
                (int) $cart->id_customer,
                true,
                true,
                true,
                $cart,
                false,
                false
            );
            if (!empty($coupons)) {
                $codes = array_column($coupons, 'code');
                if (!empty($codes)) {
                    $ctx['discountCodes'] = array_values($codes);
                }
            }

            // R004: Track key first-seen across requests.
            // B5: persistent FileCache so plain PS installs (no APCu) also see
            // real key age instead of "0h" on every request.
            $kid = (string) ($agentResult['kid'] ?? '');
            if ($kid !== '') {
                $kidKey      = 'trusteed_kid_fs_' . hash('sha256', $kid);
                $fc          = self::r004Cache();
                $firstSeenTs = null;
                if ($fc !== null) {
                    $stored = $fc->getInt($kidKey);
                    if ($stored > 0) {
                        $firstSeenTs = $stored;
                    } else {
                        $firstSeenTs = time();
                        $fc->addIfAbsent($kidKey, $firstSeenTs, 365 * 24 * 3600);
                    }
                } elseif (function_exists('apcu_fetch')) {
                    $apcuVal = apcu_fetch($kidKey);
                    if ($apcuVal === false) {
                        $firstSeenTs = time();
                        if (function_exists('apcu_add')) {
                            apcu_add($kidKey, $firstSeenTs, 365 * 24 * 3600);
                        }
                    } else {
                        $firstSeenTs = (int) $apcuVal;
                    }
                } else {
                    $firstSeenTs = time();
                }
                $ageHours = (time() - (int) $firstSeenTs) / 3600;
                $cartAttributes['_agent_key_age_hours'] = (string) round($ageHours, 2);
            }

            // R008: Declared scopes from agent token.
            $scope = (string) ($agentResult['scope'] ?? '');
            if ($scope !== '') {
                $cartAttributes['_requested_scopes'] = $scope;
            }

            // R013: Return-policy mismatch.
            $hasFinalSale      = false;
            $agentReturnPolicy = strtolower((string) ($agentResult['returnPolicyAccepted'] ?? ''));
            // Check if any line item is a virtual (non-returnable) product.
            foreach ($lineItems as $li) {
                $product = new \Product((int) ($li['id'] ?? 0), false, \Context::getContext()->language->id ?? 0);
                if ($product->is_virtual ?? false) {
                    $hasFinalSale = true;
                    break;
                }
            }
            if ($hasFinalSale && $agentReturnPolicy !== 'final_sale') {
                $cartAttributes['_return_policy_mismatch'] = 'true';
            }

            // R015: Inject max price delta.
            if ($maxPriceDeltaBps > 0) {
                $cartAttributes['_price_delta_bps'] = (string) $maxPriceDeltaBps;
            }

            // R028: B2B purchase-order guard.
            // Billing address company field is the most reliable PS B2B signal.
            $billAddrId = (int) $cart->id_address_invoice;
            $billAddr   = new \Address($billAddrId);
            $isB2b      = \Validate::isLoadedObject($billAddr)
                && trim((string) ($billAddr->company ?? '')) !== '';
            if (!$isB2b) {
                $customer = new \Customer((int) $cart->id_customer);
                $isB2b    = \Validate::isLoadedObject($customer)
                    && trim((string) ($customer->company ?? '')) !== '';
            }
            if ($isB2b) {
                $cartAttributes['_b2b_order'] = 'true';
                $poHash = trim((string) ($agentResult['purchaseOrderHash'] ?? ''));
                if ($poHash !== '') {
                    $cartAttributes['_purchase_order_hash'] = $poHash;
                }
            }

            if (!empty($cartAttributes)) {
                $ctx['cartAttributes'] = $cartAttributes;
            }
        } catch (\Throwable $e) {
            // Best-effort — never block on extraction failure
        }

        return $ctx;
    }

    /**
     * Audit `docs/analysis/rules.md` L228 — multi-language PO-box detection.
     * Mirrors Magento `CartSignals::detectPoBox` + WC `trusteed_cel_detect_po_box`
     * + Shopify Function `detect_po_box`. Covered locales: en, es (ES/MX/AR/UY/
     * CL/PY/CO), fr (FR/CH-FR/Africa), de, it (incl. abbr CP, Vaticano), pt
     * (BR/PT), nl, ru (а/я), ja (私書箱), zh (邮政信箱).
     */
    public static function detectPoBox(string $street): bool
    {
        static $patterns = [
            '/\b(p\.?\s*o\.?\s*box|post\s+office\s+box|postbox|po\s*-?\s*box)\b/iu',
            '/\b(apartado(\s+postal|\s+de\s+correos|\s+a[eé]reo)?|apdo\.?\s*(postal)?)\b/iu',
            '/\bcasilla(\s+(de\s+)?correo)?(\s+postal)?\b/iu',
            '/\b(bo[iî]te\s+postale|case\s+postale|b\.?p\.?)\b/iu',
            '/\b(postfach|postlagernd)\b/iu',
            '/\b(casella\s+postale|c\.p\.?)\b/iu',
            '/\bcaixa[\s-]?postal\b/iu',
            '/\bpostbus\b/iu',
            '/(а\/я|абонентский\s+ящик)/iu',
            '/私書箱/u',
            '/(邮政信箱|郵政信箱)/u',
        ];
        foreach ($patterns as $regex) {
            if (preg_match($regex, $street) === 1) {
                return true;
            }
        }
        return false;
    }

    private static function r004Cache(): ?FileCache
    {
        static $instance = null;
        if ($instance !== null) {
            return $instance;
        }
        if (!defined('_PS_CACHE_DIR_')) {
            return null;
        }
        $instance = new FileCache(rtrim((string) constant('_PS_CACHE_DIR_'), '/') . '/trusteed_kid_seen');
        return $instance;
    }

    /**
     * H5(b) — FileCache scoped to R043 HITL pending records. Separate directory
     * from the R004 first-seen cache so their TTL/lifecycle never collide.
     */
    private static function hitlCache(): ?FileCache
    {
        static $instance = null;
        if ($instance !== null) {
            return $instance;
        }
        if (!defined('_PS_CACHE_DIR_')) {
            return null;
        }
        $instance = new FileCache(rtrim((string) constant('_PS_CACHE_DIR_'), '/') . '/trusteed_hitl');
        return $instance;
    }

    /**
     * H5(b) — Apply the R043 HITL freeze to the cart before the caller aborts
     * order validation.
     *
     * PrestaShop's enforcement seam runs inside the PaymentModule::validateOrder()
     * override — BEFORE any order row is committed — exactly like Magento's
     * sales_model_service_quote_submit_before observer. In both cases the safe
     * primitive is to NOT create the order (the caller's PrestaShopException
     * aborts it). PS's \Cart has no `is_active` column nor free-form meta, so the
     * faithful mirror of Magento's local quote freeze (setIsActive(false) +
     * {@see R043HitlGate::META_HITL_PENDING}) is a durable best-effort per-cart
     * pending record, persisted here so a merchant-side reader can recognise the
     * frozen cart. The AUTHORITATIVE cross-system HITL resolution for both
     * platforms remains the backend evaluationId path (already logged above).
     *
     * Best-effort: a persistence failure never masks the reviewable-block
     * message thrown by the caller.
     *
     * @param array{rule_code:string,reason:string,evaluation_id:string,freeze:bool} $freeze
     */
    private function applyHitlFreeze(\Cart $cart, array $freeze): void
    {
        try {
            $cartId = (int) $cart->id;
            if ($cartId <= 0) {
                return;
            }
            $cache = self::hitlCache();
            if ($cache === null) {
                return;
            }
            $cache->set(
                'trusteed_hitl_pending_' . $cartId,
                [
                    R043HitlGate::META_HITL_PENDING  => 1,
                    R043HitlGate::META_RULE_CODE     => (string) ($freeze['rule_code'] ?? ''),
                    R043HitlGate::META_REASON        => (string) ($freeze['reason'] ?? ''),
                    R043HitlGate::META_EVALUATION_ID => (string) ($freeze['evaluation_id'] ?? ''),
                ],
                7 * 24 * 3600
            );
        } catch (\Throwable $e) {
            \PrestaShopLogger::addLog(
                '[trusteed.r043_hitl_freeze] bookkeeping error: ' . $e->getMessage(),
                \PrestaShopLogger::LOG_SEVERITY_WARNING,
                null,
                'Cart',
                (int) $cart->id,
                true
            );
        }
    }

    /**
     * B4: extract per-merchant HMAC key for R015 from the signed snapshot.
     * Returns '' when R015 is absent or the key field is missing → verifier
     * rejects every cookie, degrading R015 to PASS (safer than trusting raw).
     */
    /**
     * Spec-048 P2.8 — consume the jti against backend /v1/agent-events/nonce-consume.
     *
     * Returns an array of cartAttributes to merge into psCartCtx. May throw on
     * strict-fail-closed paths (REPLAY in strict, INDETERMINATE in strict).
     *
     * @param SnapshotClient $client     Snapshot/HMAC client (provides consumeNonce()).
     * @param int            $shopId     Multishop scope.
     * @param array          $claims     Verified token claims (must include jti+exp+agentId).
     * @return array<string,string>
     * @throws \PrestaShopException on strict-mode REPLAY or INDETERMINATE.
     */
    private function consumeAgentNonce(SnapshotClient $client, int $shopId, array $claims): array
    {
        $jti      = (string) ($claims['jti'] ?? '');
        $agentDid = (string) ($claims['agentId'] ?? '');
        $exp      = (int)    ($claims['exp'] ?? 0);

        if ($jti === '' || $agentDid === '') {
            // verify() guarantees both are present; defensive return — no attrs.
            return [];
        }

        $result   = $client->consumeNonce($agentDid, $jti, $exp);
        $fallback = MerchantResolver::getFallbackMode($shopId);
        $outcome  = (string) ($result['outcome'] ?? NonceOutcome::INDETERMINATE);

        if ($outcome === NonceOutcome::ACCEPTED) {
            return [];
        }

        if ($outcome === NonceOutcome::REPLAY) {
            // Token already seen — must reject. Strict fallback throws hard;
            // balanced/permissive surface attribute so tier-2 R002/R005 can decide.
            \PrestaShopLogger::addLog(
                '[trusteed.enforcement_replay] platform=prestashop merchant='
                    . MerchantResolver::getMerchantId($shopId)
                    . ' fallback=' . $fallback,
                \PrestaShopLogger::LOG_SEVERITY_WARNING,
                null,
                'Cart',
                0,
                true
            );
            if ($fallback === 'strict') {
                throw new CelVerdictException(
                    'trusteed:R002 — Agent token replay detected. requires_escalation: true'
                );
            }
            return [
                '_agent_token_signature_invalid' => 'true',
                '_agent_token_replay'            => 'true',
            ];
        }

        // INDETERMINATE — honor failure_mode.
        \PrestaShopLogger::addLog(
            '[trusteed.enforcement_indeterminate] platform=prestashop merchant='
                . MerchantResolver::getMerchantId($shopId)
                . ' mode=' . $fallback
                . ' reason=' . (string) ($result['reason'] ?? 'unknown'),
            \PrestaShopLogger::LOG_SEVERITY_WARNING,
            null,
            'Cart',
            0,
            true
        );
        if ($fallback === 'strict') {
            throw new CelVerdictException(
                'trusteed:CEL-NONCE-UNAVAILABLE — Replay protection service unavailable. requires_escalation: true'
            );
        }
        return [
            '_agent_token_nonce_unavailable' => 'true',
        ];
    }

    private function resolveR015HmacKey(array $snapshot): string
    {
        $rules = $snapshot['rules'] ?? [];
        if (!is_array($rules)) {
            return '';
        }
        foreach ($rules as $rule) {
            if (!is_array($rule)) {
                continue;
            }
            $code = (string) ($rule['ruleCode'] ?? '');
            if ($code !== 'R015' && strpos($code, 'R015.') !== 0) {
                continue;
            }
            $params = $rule['params'] ?? [];
            if (is_array($params) && isset($params['priceSnapHmacKeyHex'])) {
                $key = (string) $params['priceSnapHmacKeyHex'];
                if ($key !== '') {
                    return $key;
                }
            }
        }
        return '';
    }

    /**
     * P2-3 §1 — no se pudo leer la política. Decide y deja rastro.
     *
     * Snapshot no disponible ⇒ `CEL-TIMEOUT` (mismo código que la capa 2
     * caída); snapshot manipulado ⇒ `CEL-SNAPSHOT-INVALID`. Ninguno nombra una
     * regla del comerciante.
     *
     * @throws \PrestaShopException cuando el veredicto es BLOCK.
     */
    private function onSnapshotUnavailable(int $shopId, string $reason, bool $isAgentic, bool $tokenPresent): void
    {
        $local = MerchantResolver::getFallbackMode($shopId);
        $kind  = $reason === 'snapshot_verify_failed'
            ? FailurePolicy::KIND_INVALID_SIGNATURE
            : FailurePolicy::KIND_MISSING_SNAPSHOT;

        // Plan 04 Task 22: decide la causa (FailurePolicy). Un agente con
        // snapshot manipulado, o sin snapshot y con token (sin snapshot no hay
        // resolver con el que verificarlo), se retiene en TODOS los modos. En
        // PrestaShop la única señal agéntica es el token, así que eso es todo
        // agente. Un humano nunca se bloquea aquí (D1). Sustituye a
        // `TRUSTEED_CEL_FAIL_CLOSED_ON_UNAVAILABLE`, que sólo cerraba con la
        // bandera encendida y el modo `strict`.
        $decision = FailurePolicy::decideOnDegradedEnforcement($kind, $isAgentic, $tokenPresent, $local, false);

        \PrestaShopLogger::addLog(
            sprintf(
                '[trusteed.snapshot.unavailable] {"merchantId":"%s","reason":"%s","kind":"%s",'
                    . '"fallbackMode":"%s","isAgentic":%s,"decision":"%s"}',
                (string) MerchantResolver::getMerchantId($shopId),
                $reason,
                $kind,
                $local,
                $isAgentic ? 'true' : 'false',
                $decision
            ),
            \PrestaShopLogger::LOG_SEVERITY_WARNING,
            null,
            'Cart',
            0,
            true
        );

        if ($decision === 'BLOCK') {
            // Avería o manipulación, nunca «una regla te bloqueó».
            // La causa ($reason) ya está en el log de arriba; al agente, solo la categoría.
            throw new CelVerdictException(
                $kind === FailurePolicy::KIND_INVALID_SIGNATURE
                    ? 'trusteed:CEL-SNAPSHOT-INVALID — Agent checks could not be completed (checks_unavailable). requires_escalation: true'
                    : 'trusteed:CEL-TIMEOUT — Agent checks could not be completed (checks_unavailable). requires_escalation: true'
            );
        }
    }

    /**
     * B3 (revisión 2026-10-10): JSON de log bien escapado (barras invertidas,
     * saltos de línea, UTF-8 inválido) en vez de componerlo a mano.
     *
     * @param array<string,mixed> $data
     */
    private static function jsonLog(array $data): string
    {
        $json = json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        );

        return is_string($json) ? $json : '{}';
    }
}
