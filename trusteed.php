<?php

declare(strict_types=1);

/**
 * Trusteed — Trusteed Agentic MCP Stores PrestaShop module.
 *
 * This module extends the Trusteed Trust Center with AgenticTools support:
 * when the PrestaShop MCP Server add-on (marketplace ID 96617) is installed,
 * five canonical MCP tools are automatically registered, allowing agents
 * (Claude Desktop, etc.) to sign trust receipts and dispatch payments
 * directly from the PrestaShop back office.
 *
 * Compatible: PrestaShop 8.0.0 – 9.99.99
 * PHP:        8.1+
 *
 * @author  Trusteed
 * @license MIT
 *
 * Architecture notes:
 *  - PSR-4 autoload via composer: "Trusteed\\" → "src/"
 *  - No hard dependency on php-mcp/server (comes transitively from add-on 96617)
 *  - Graceful degradation: tools are silently skipped when add-on is absent
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

// Composer autoloader — present when vendor/ is generated inside the package.
$autoloader = __DIR__ . '/vendor/autoload.php';
if (file_exists($autoloader)) {
    require_once $autoloader;
} else {
    // Gap 6 fix: PSR-4 fallback autoloader for the Trusteed\ namespace when
    // vendor/ is absent (ZIP install without composer). Covers all subdirs:
    // Admin, AgenticTools, Enforcement, Hmac, Hooks, Service, Storage.
    spl_autoload_register(static function (string $class): void {
        $prefix = 'Trusteed\\';
        if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
            return;
        }
        $relative = substr($class, strlen($prefix));
        $path = __DIR__ . '/src/' . str_replace('\\', '/', $relative) . '.php';
        if (is_file($path)) {
            require_once $path;
        }
    });
}

class Trusteed extends Module
{
    public function __construct()
    {
        $this->name             = 'trusteed';
        $this->tab              = 'administration';
        $this->version          = '2.3.22';
        $this->author           = 'Trusteed';
        $this->need_instance    = 0;
        $this->ps_versions_compliancy = ['min' => '8.0.0', 'max' => '9.99.99'];
        $this->bootstrap        = true;

        parent::__construct();

        $this->displayName = $this->l('Trusteed AgenticTools');
        $this->description = $this->l(
            'Registers Trusteed AgenticTools with the PrestaShop MCP Server '
            . '(add-on 96617) for agent-native trust receipts and payments.'
        );
    }

    // ─── MCP compliance marker ─────────────────────────────────────────────────

    /**
     * Signals to the MCP Server add-on (96617) that this module participates
     * in the AgenticTools protocol.  The add-on queries `isMcpCompliant()`
     * during tool discovery to decide whether to scan the module's classes.
     */
    public function isMcpCompliant(): bool
    {
        return true;
    }

    // ─── Lifecycle ─────────────────────────────────────────────────────────────

    public function install(): bool
    {
        if (!parent::install()) {
            return false;
        }

        Configuration::updateValue('TRUSTEED_API_BASE', 'https://api.trusteed.xyz');
        // Gap 2: canonical S2S secret key (legacy TRUSTEED_BOOTSTRAP_TOKEN kept for upgrade compat).
        Configuration::updateValue('TRUSTEED_EMBED_S2S_SECRET', '');

        \Trusteed\Service\AgentSurfaceFlags::installDefaults();

        // FR-018b: persist per-tool toggle defaults (sign+verify ON, ACP/x402/AP2 OFF).
        if (class_exists('Trusteed\\AgenticTools\\ToolToggleSettings')) {
            \Trusteed\AgenticTools\ToolToggleSettings::installDefaults();
        }

        // Registrar Tab de administración (menú back office)
        $this->installAdminTab();

        // CEL enforcement defaults
        Configuration::updateValue('TRUSTEED_CEL_ENABLED', '0');
        Configuration::updateValue('TRUSTEED_CEL_FALLBACK_MODE', 'balanced');
        Configuration::updateValue('TRUSTEED_CEL_MERCHANT_ID', '');
        Configuration::updateValue('TRUSTEED_CEL_INSTALLATION_ID', '');
        Configuration::updateValue('TRUSTEED_CEL_HMAC_SECRET', '');

        // ADR-077: UCP `.well-known` discovery redirect is OPT-IN, default OFF.
        Configuration::updateValue('TRUSTEED_UCP_WELLKNOWN_ENABLED', '0');

        // Rutas bonitas de descubrimiento; el hook se autogatea, registrarlo es inerte.
        $this->registerHook('moduleRoutes');

        // Hook badge en el back office header
        $this->registerHook('displayBackOfficeTop');
        // Tools WebMCP del checkout: sólo emiten algo en la página `order` con el ajuste activo.
        $this->registerHook('displayHeader');

        // CEL hook registration (PS 9+ forward compat + telemetry)
        if (class_exists('Trusteed\\Enforcement\\ValidateOrderHook')) {
            \Trusteed\Enforcement\ValidateOrderHook::register($this);
        } else {
            $this->registerHook('actionValidateOrderBefore');
            $this->registerHook('actionCartSave');
        }

        // Webservice gap detection
        if (class_exists('Trusteed\\Enforcement\\WebserviceGapMiddleware')) {
            \Trusteed\Enforcement\WebserviceGapMiddleware::register($this);
        } else {
            $this->registerHook('actionWebserviceCallBefore');
        }

        // Spec-048 W1.1 — PS MCP No-Auth mode detection (observe-by-default).
        if (class_exists('Trusteed\\Enforcement\\McpNoAuthDetector')) {
            \Trusteed\Enforcement\McpNoAuthDetector::register($this);
        }

        // Spec 042 T042-082..084 — order events (fulfillment + refund proxy).
        if (class_exists('Trusteed\\Hooks\\OrderEventsEmitter')) {
            \Trusteed\Hooks\OrderEventsEmitter::register($this);
        }

        // Spec-048 P0b — payment failure emitter (actionPaymentCCAdd + displayPaymentReturn).
        if (class_exists('Trusteed\\Enforcement\\PaymentFailureEmitter')) {
            \Trusteed\Enforcement\PaymentFailureEmitter::register($this);
        }

        // Spec-048 G1 — coupon-attempt-failed emitter (actionValidateOrder).
        if (class_exists('Trusteed\\Enforcement\\CouponFailureEmitter')) {
            \Trusteed\Enforcement\CouponFailureEmitter::register($this);
        }

        // R023: transient cart→agentDid store for agentIdHash propagation.
        if (class_exists('Trusteed\\Storage\\CartAgentStorage')) {
            \Trusteed\Storage\CartAgentStorage::createTable();
        }

        // Firma de navegador verificada, arrastrada por sesión y carrito (tabla propia, no cookie).
        if (class_exists('Trusteed\\Enforcement\\DbBrowserSignatureStore')) {
            \Trusteed\Enforcement\DbBrowserSignatureStore::migrate();
        }
        $this->registerHook('actionFrontControllerInitAfter');

        $this->invalidateMcpCache();

        return true;
    }

    public function uninstall(): bool
    {
        $this->uninstallAdminTab();

        // La clave de lectura es un artefacto de este módulo: se borra de la
        // tienda y se pide a Trusteed que la olvide ANTES de dar de baja, que
        // es cuando aún existen la install_key y el API base. Nunca lanza.
        if (class_exists('Trusteed\\Admin\\ReadKeyPanel')) {
            \Trusteed\Admin\ReadKeyPanel::revokeOnUninstall();
        }
        Configuration::deleteByName('TRUSTEED_WS_READ_KEY_ID');
        Configuration::deleteByName('TRUSTEED_WS_ENABLED_BY_MODULE');

        // Avisar a Trusteed ANTES de borrar nada — 2026-09-05.
        //
        // PrestaShop no tiene equivalente al `app/uninstalled` de Shopify.
        // Hasta hoy este método borraba las claves de abajo y no avisaba a
        // nadie: el comercio desaparecía de su back-office y seguía publicado
        // en `/.well-known/merchant-index.json`, en el directorio y con su
        // endpoint MCP anunciado.
        //
        // Va primero porque necesita `TRUSTEED_API_BASE` y
        // `TRUSTEED_INSTALL_KEY`, que las cuatro líneas siguientes borran.
        // `deregister()` no lanza nunca: una desinstalación no puede quedarse
        // a medias porque el backend no conteste.
        $this->notifyTrusteedOfUninstall();

        Configuration::deleteByName('TRUSTEED_API_BASE');
        Configuration::deleteByName('TRUSTEED_EMBED_S2S_SECRET');
        Configuration::deleteByName('TRUSTEED_BOOTSTRAP_TOKEN');
        Configuration::deleteByName('TRUSTEED_INSTALL_KEY');

        \Trusteed\Service\AgentSurfaceFlags::delete();

        // FR-018b: remove per-tool toggle config keys.
        if (class_exists('Trusteed\\AgenticTools\\ToolToggleSettings')) {
            \Trusteed\AgenticTools\ToolToggleSettings::uninstallDefaults();
        }

        // CEL configuration cleanup
        Configuration::deleteByName('TRUSTEED_CEL_ENABLED');
        Configuration::deleteByName('TRUSTEED_CEL_FALLBACK_MODE');
        Configuration::deleteByName('TRUSTEED_BROWSER_SIGNATURE_MODE');
        Configuration::deleteByName('TRUSTEED_WEBMCP_CHECKOUT_TOOLS');
        Configuration::deleteByName('TRUSTEED_CEL_MERCHANT_ID');
        Configuration::deleteByName('TRUSTEED_CEL_INSTALLATION_ID');
        Configuration::deleteByName('TRUSTEED_CEL_HMAC_SECRET');
        Configuration::deleteByName('TRUSTEED_CEL_CAPS_REPORTED_VERSION');
        Configuration::deleteByName('TRUSTEED_CEL_CAPS_REPORTED_AT');
        Configuration::deleteByName('TRUSTEED_CEL_CAPS_ATTEMPT_AT');

        // ADR-077: UCP `.well-known` discovery flag cleanup.
        Configuration::deleteByName('TRUSTEED_UCP_WELLKNOWN_ENABLED');

        // Sincronización de PayPal (plan 2026-10-12 F4.1): sólo las claves
        // PROPIAS. Las del módulo `paypal` (PAYPAL_*) son ajenas y no se tocan.
        Configuration::deleteByName('TRUSTEED_PAYPAL_SYNC_ENABLED');
        Configuration::deleteByName('TRUSTEED_PAYPAL_SYNC_HASH');
        Configuration::deleteByName('TRUSTEED_PAYPAL_SYNC_RETRY_AT');

        // Policy pages sent to Trusteed: only our own keys (PS_CONDITIONS_CMS_ID is PrestaShop's).
        foreach (\Trusteed\Service\PolicyPages\PolicyPagesSyncService::OWN_CONFIG_KEYS as $policyKey) {
            Configuration::deleteByName($policyKey);
        }

        // Unregister CEL hooks
        if (class_exists('Trusteed\\Enforcement\\ValidateOrderHook')) {
            \Trusteed\Enforcement\ValidateOrderHook::unregister($this);
        }
        if (class_exists('Trusteed\\Enforcement\\WebserviceGapMiddleware')) {
            \Trusteed\Enforcement\WebserviceGapMiddleware::unregister($this);
        }
        if (class_exists('Trusteed\\Enforcement\\McpNoAuthDetector')) {
            \Trusteed\Enforcement\McpNoAuthDetector::unregister($this);
        }
        if (class_exists('Trusteed\\Hooks\\OrderEventsEmitter')) {
            \Trusteed\Hooks\OrderEventsEmitter::unregister($this);
        }
        if (class_exists('Trusteed\\Enforcement\\PaymentFailureEmitter')) {
            \Trusteed\Enforcement\PaymentFailureEmitter::unregister($this);
        }
        if (class_exists('Trusteed\\Enforcement\\CouponFailureEmitter')) {
            \Trusteed\Enforcement\CouponFailureEmitter::unregister($this);
        }
        if (class_exists('Trusteed\\Storage\\CartAgentStorage')) {
            \Trusteed\Storage\CartAgentStorage::dropTable();
        }
        if (class_exists('Trusteed\\Enforcement\\DbBrowserSignatureStore')) {
            \Trusteed\Enforcement\DbBrowserSignatureStore::dropTable();
        }
        $this->unregisterHook('actionFrontControllerInitAfter');

        // Symmetry with install(): unregister the directly-registered hooks.
        $this->unregisterHook('moduleRoutes');
        $this->unregisterHook('displayBackOfficeTop');
        $this->unregisterHook('displayHeader');

        return parent::uninstall();
    }

    /**
     * Da de baja la tienda en Trusteed antes de que `uninstall()` borre las
     * credenciales. Best-effort y silencioso: cualquier fallo aquí no puede
     * impedir que el comerciante desinstale su módulo.
     */
    private function notifyTrusteedOfUninstall(): void
    {
        if (!class_exists('Trusteed\\Service\\AutoRegister')) {
            return;
        }

        $installKey = (string) Configuration::get('TRUSTEED_INSTALL_KEY');
        if ($installKey === '') {
            return;
        }

        $apiBase = (string) Configuration::get(
            'TRUSTEED_API_BASE',
            null,
            null,
            null,
            'https://api.trusteed.xyz'
        );

        try {
            $service = new \Trusteed\Service\AutoRegister($apiBase);
            $service->deregister((string) Tools::getShopDomainSsl(true), $installKey);
        } catch (\Throwable $e) {
            // El constructor valida el apiBase y puede lanzar; una URL mal
            // configurada no debe romper la desinstalación.
        }
    }

    // ─── AgenticTools bootstrap ────────────────────────────────────────────────

    /**
     * Instantiates and returns all AgenticTool objects for the current
     * back-office employee session.
     *
     * Called by the MCP Server add-on after confirming `isMcpCompliant()`.
     * Returns an empty array when the add-on SDK is not present (graceful
     * degradation), when credentials are not configured, or when the employee
     * context is unavailable.
     *
     * @return list<object>
     */
    public function getAgenticTools(): array
    {
        // Guard: require the php-mcp/server attribute classes to be loadable.
        if (!\Trusteed\AgenticTools\McpToolGuard::isAvailable()) {
            return [];
        }

        $apiBase = (string) Configuration::get('TRUSTEED_API_BASE');
        // Gap 2: prefer canonical key, fall back to legacy for backward compat.
        $token = (string) Configuration::get('TRUSTEED_EMBED_S2S_SECRET');
        if ($token === '') {
            $token = (string) Configuration::get('TRUSTEED_BOOTSTRAP_TOKEN');
        }

        if ($apiBase === '' || $token === '') {
            return [];
        }

        $employeeId = (int) ($this->context->employee->id ?? 0);

        if ($employeeId <= 0) {
            return [];
        }

        $apiClient      = new \Trusteed\AgenticTools\BackendApiClient($apiBase, $token);
        $permissionGuard = new \Trusteed\AgenticTools\PermissionGuard();

        // FR-018a + FR-018b: compute the effective enabled set.
        //  - FR-018a: read the bundled catalog (agentic-tools-catalog.json) to get
        //    each tool's honest backendStatus. The remote catalog endpoint is the
        //    SSOT, but on first bootstrap / when unreachable the bundle is the
        //    fallback (the module never blocks activation on a remote fetch).
        //  - FR-018b: combine with the per-tool merchant toggles. Disabled or
        //    not-module-fulfillable or backendStatus:"planned" tools are OMITTED.
        $enabledMap = $this->resolveEnabledToolMap();

        $candidates = [
            'sign-trust-receipt'     => static fn () => new \Trusteed\AgenticTools\Tools\SignTrustReceiptTool($apiClient, $permissionGuard, $employeeId),
            'verify-agent-signature' => static fn () => new \Trusteed\AgenticTools\Tools\VerifyAgentSignatureTool($apiClient, $permissionGuard, $employeeId),
            'dispatch-payment-acp'   => static fn () => new \Trusteed\AgenticTools\Tools\DispatchPaymentAcpTool($apiClient, $permissionGuard, $employeeId),
            'dispatch-payment-x402'  => static fn () => new \Trusteed\AgenticTools\Tools\DispatchPaymentX402Tool($apiClient, $permissionGuard, $employeeId),
            'dispatch-payment-ap2'   => static fn () => new \Trusteed\AgenticTools\Tools\DispatchPaymentAp2Tool($apiClient, $permissionGuard, $employeeId),
        ];

        $tools = [];
        foreach ($candidates as $toolKey => $factory) {
            if ($enabledMap[$toolKey] ?? false) {
                $tools[] = $factory();
            }
        }

        return $tools;
    }

    /**
     * Resolves the effective per-tool enabled map (FR-018a + FR-018b).
     *
     * Reads the bundled catalog for backendStatus and the persisted merchant
     * toggles, then combines them via ToolToggleSettings. If the bundle cannot be
     * read (packaging error), every tool with an unknown status defaults to
     * "planned" (disabled) — fail-closed, never crash plugin activation.
     *
     * @return array<string,bool>
     */
    private function resolveEnabledToolMap(): array
    {
        $toggleClass = 'Trusteed\\AgenticTools\\ToolToggleSettings';
        if (!class_exists($toggleClass)) {
            return [];
        }

        $merchantToggles = \Trusteed\AgenticTools\ToolToggleSettings::merchantToggles();

        try {
            $catalog = \Trusteed\AgenticTools\ToolToggleSettings::bundledCatalog();
            $statusMap = \Trusteed\AgenticTools\ToolToggleSettings::backendStatusMap($catalog);
        } catch (\Throwable $e) {
            // Bundle missing/corrupt — fail closed (everything "planned" → disabled),
            // log, but never block module activation (FR-018a non-blocking rule).
            if (class_exists('\\PrestaShopLogger')) {
                \PrestaShopLogger::addLog('Trusteed: bundled catalog unreadable: ' . $e->getMessage(), 2);
            }
            $statusMap = [];
        }

        return \Trusteed\AgenticTools\ToolToggleSettings::effectiveEnabledMap($merchantToggles, $statusMap);
    }

    // ─── Admin Tab ────────────────────────────────────────────────────────────

    /**
     * Registra el Tab de administración en el menú del back office.
     * Se muestra bajo "Módulos" (CONFIGURE) como entrada independiente.
     */
    /**
     * Tabs del módulo: padre `AdminTrusteed` + hijos. El ORDEN de este array es el
     * orden del menú (diseño de navegación unificada 2026-10-03 §4: siete entradas,
     * mismo orden y vocabulario que Shopify, WooCommerce y Magento).
     *
     * `visible => false` deja el tab registrado con `active = 0`: no sale en el
     * menú, pero el controlador sigue existiendo y resolviendo por URL (y por los
     * enlaces internos de la SPA). Nunca se cambia `class_name`: es la clave de
     * permisos de PrestaShop y el destino de esos enlaces.
     *
     * El formato `'class_name' => …, 'label' => …, 'label_en' => …` en una línea lo
     * lee tests/enforcement/FallbackModeDefaultTest.php para comprobar los README.
     *
     * @var array<int, array{class_name: string, label: string, label_en: string, visible: bool}>
     */
    private const ADMIN_TABS = [
        ['class_name' => 'AdminTrusteedInicio',         'label' => 'Inicio',              'label_en' => 'Home',            'visible' => true],
        ['class_name' => 'AdminTrusteedVentas',         'label' => 'Mis ventas',          'label_en' => 'My sales',        'visible' => true],
        ['class_name' => 'AdminTrusteedAgentes',        'label' => 'Agentes',             'label_en' => 'Agents',          'visible' => true],
        ['class_name' => 'AdminTrusteedReglas',         'label' => 'Mis reglas',          'label_en' => 'My rules',        'visible' => true],
        // Entrada propia desde 2.3.3 (antes sólo existía como pestaña de Merchant Center).
        ['class_name' => 'AdminTrusteedPaymentMethods', 'label' => 'Métodos de pago',     'label_en' => 'Payment methods', 'visible' => true],
        ['class_name' => 'AdminTrusteedTrustCenter',    'label' => 'Confianza',           'label_en' => 'Trust',           'visible' => true],
        ['class_name' => 'AdminTrusteedConfig',         'label' => 'Ajustes',             'label_en' => 'Settings',        'visible' => true],
        // Fuera del menú, siguen alcanzables por URL.
        ['class_name' => 'AdminTrusteedMerchantCenter', 'label' => 'Centro de comercio',  'label_en' => 'Merchant Center', 'visible' => false],
        ['class_name' => 'AdminTrusteedSeguridad',      'label' => 'Seguridad',           'label_en' => 'Security',        'visible' => false],
        // Spec 065 F1 — Dashboard Agent-Friendly (columna Observada).
        ['class_name' => 'AdminTrusteedAgentReadiness', 'label' => '¿Pueden comprar los agentes?', 'label_en' => 'Agent Readiness', 'visible' => false],
    ];

    private function installAdminTab(): void
    {
        // Evitar duplicados si install() se llama dos veces
        if (Tab::getIdFromClassName('AdminTrusteed') !== false) {
            return;
        }

        $configureId = (int) Tab::getIdFromClassName('CONFIGURE');
        if ($configureId === 0) {
            $configureId = (int) Tab::getIdFromClassName('AdminParentModulesSf');
        }

        // Tab padre (collapsible en sidebar)
        $parent               = new Tab();
        $parent->active       = 1;
        $parent->class_name   = 'AdminTrusteed';
        $parent->module       = $this->name;
        $parent->id_parent    = $configureId;
        $parent->icon         = 'security';
        foreach (Language::getLanguages() as $lang) {
            $parent->name[(int) $lang['id_lang']] = 'Trusteed';
        }
        $parent->add();

        $this->syncAdminTabs();
    }

    /**
     * Deja los tabs hijos como los declara ADMIN_TABS: crea los que faltan y, en los
     * que ya existen, renombra por idioma, fija `active` y reordena. Idempotente, y
     * es lo que usa tanto install() como upgrade/upgrade-2.3.3.php, para que una tienda
     * actualizada y una instalada de cero acaben con el mismo menú. No toca
     * `class_name` ni el padre.
     *
     * Público porque el script de upgrade lo invoca sobre la instancia del módulo.
     */
    public function syncAdminTabs(): bool
    {
        $parentId = (int) Tab::getIdFromClassName('AdminTrusteed');
        if ($parentId === 0) {
            return false;
        }

        $languages = Language::getLanguages();
        $position  = 0;

        foreach (self::ADMIN_TABS as $def) {
            $id  = (int) Tab::getIdFromClassName($def['class_name']);
            $tab = $id > 0 ? new Tab($id) : new Tab();

            $tab->active     = $def['visible'] ? 1 : 0;
            $tab->class_name = $def['class_name'];
            $tab->module     = $this->name;
            $tab->id_parent  = $parentId;
            foreach ($languages as $lang) {
                $iso = strtolower((string) ($lang['iso_code'] ?? ''));
                $tab->name[(int) $lang['id_lang']] = ($iso === 'en' && isset($def['label_en']))
                    ? $def['label_en']
                    : $def['label'];
            }

            if ($id > 0) {
                $tab->update();
            } else {
                $tab->add();
            }

            // `position` lo fija add() al final de la lista: para que el orden del
            // array valga también en tiendas ya instaladas se escribe explícito.
            if ((int) $tab->id > 0) {
                \Db::getInstance()->update(
                    'tab',
                    ['position' => $position],
                    'id_tab = ' . (int) $tab->id
                );
            }
            ++$position;
        }

        return true;
    }

    /**
     * Elimina el Tab padre y todos los hijos al desinstalar el módulo.
     */
    private function uninstallAdminTab(): void
    {
        foreach (self::ADMIN_TABS as $def) {
            $id = (int) Tab::getIdFromClassName($def['class_name']);
            if ($id > 0) {
                (new Tab($id))->delete();
            }
        }

        $tabId = (int) Tab::getIdFromClassName('AdminTrusteed');
        if ($tabId > 0) {
            (new Tab($tabId))->delete();
        }
    }

    // ─── Hook: badge en el header del back office ──────────────────────────────

    /**
     * Muestra un badge "Trusteed" en la barra superior del back office, en uno
     * de tres estados.
     *
     * 2026-09-09 (auditoría de onboarding, huecos A4 y A2) — esto arrancaba con
     * `if ($merchantId === '') return '';`, o sea que el único indicador visual
     * del módulo aparecía SÓLO una vez configurado. Justo al revés de lo que
     * hace falta: quien instalaba y no terminaba no recibía ninguna señal, y
     * como nada le contradecía daba por hecho que había acabado. Y quien sí
     * terminaba veía el mismo verde tanto si el enforcement evaluaba reglas
     * como si estaba mudo por falta de credenciales.
     *
     * La decisión de qué estado es cuál vive en `Trusteed\Admin\SetupStatus`,
     * que es lógica pura y sí tiene tests.
     */
    public function hookDisplayBackOfficeTop(array $params): string
    {
        $status = new \Trusteed\Admin\SetupStatus(
            (string) Configuration::get('TRUSTEED_CEL_MERCHANT_ID'),
            (string) Configuration::get('TRUSTEED_CEL_INSTALLATION_ID'),
            (string) Configuration::get('TRUSTEED_CEL_HMAC_SECRET')
        );

        // Plan 2026-10-12 F4.1 — re-sincroniza la cuenta PayPal del módulo
        // `paypal` si el comercio activó la sincronización y cambió sus
        // credenciales. Con el opt-in apagado es una lectura de `Configuration`.
        // Nunca lanza.
        \Trusteed\Service\PayPalSync\PayPalSyncFactory::resyncOnBackOfficePage();

        // Periodic: sends the policy page addresses when they changed. Never throws.
        \Trusteed\Service\PolicyPages\PolicyPagesSyncFactory::syncOnBackOfficePage();

        // Spec-048 4.9 — reporta las capacidades de señales cuando cambia la
        // versión del módulo. Se cuelga de aquí porque es el hook de
        // back-office más barato que ya está registrado: la comprobación
        // habitual es una lectura de `Configuration`, y sólo hay petición HTTP
        // el primer arranque tras una actualización.
        //
        // Sigue condicionado a que haya tienda registrada: sin `merchantId` no
        // hay nada de lo que informar y la llamada no tendría destinatario.
        if (!$status->needsAttention()
            || $status->state() === \Trusteed\Admin\SetupStatus::STATE_ENFORCEMENT_INCOMPLETE
        ) {
            \Trusteed\Enforcement\CapabilitiesReporter::maybeReport((string) $this->version);
        }

        $adminLink = $this->context->link->getAdminLink('AdminTrusteed');
        $label     = $this->l($status->labelKey());
        $tooltip   = $this->l($status->tooltipKey());

        return '<a href="' . htmlspecialchars($adminLink, ENT_QUOTES, 'UTF-8') . '"'
            . ' title="' . htmlspecialchars($tooltip, ENT_QUOTES, 'UTF-8') . '"'
            . ' style="display:inline-flex;align-items:center;gap:6px;'
            . 'background:' . htmlspecialchars($status->badgeColor(), ENT_QUOTES, 'UTF-8') . ';'
            . 'color:#fff;padding:4px 10px;border-radius:4px;'
            . 'font-size:12px;font-weight:600;text-decoration:none;margin-left:8px;">'
            . ($status->needsAttention() ? '⚠ ' : '🛡 ')
            . htmlspecialchars($label, ENT_QUOTES, 'UTF-8')
            . '</a>';
    }

    // ─── Hook: FriendlyURL routes (ADR-077) ────────────────────────────────────

    /**
     * Rutas de descubrimiento (vacías con las banderas apagadas o sin slug) y el reto de dominio.
     *
     * @param array<string,mixed> $params
     * @return array<string,array<string,mixed>>
     */
    public function hookModuleRoutes(array $params): array
    {
        $routes = \Trusteed\Discovery\AgentDiscoveryRoutes::routes(
            \Trusteed\Discovery\AgentDiscoveryRoutes::isOn(),
            \Trusteed\Discovery\UcpWellknownResolver::isEnabled(),
            (string) Configuration::get('TRUSTEED_STORE_SLUG')
        );

        // Reto de propiedad de dominio — auditoría de onboarding 2026-09-09,
        // hueco A3. NO va detrás del gate de UCP: son cosas distintas y ligarlas
        // dejaría sin vía de recuperación a quien tenga UCP apagado, que es el
        // valor por defecto.
        //
        // La ruta se registra siempre; el que se autogatea es el controlador,
        // que responde 404 mientras no haya un reto vigente. Registrarla sólo
        // cuando lo hay obligaría a limpiar la caché de rutas de PrestaShop en
        // mitad del alta, justo cuando el comerciante está esperando.
        $routes['module-trusteed-amcpverify'] = [
            'controller' => 'amcpverify',
            'rule'       => '.well-known/amcp-verify.txt',
            'keywords'   => [],
            'params'     => [
                'fc'     => 'module',
                'module' => 'trusteed',
            ],
        ];

        return $routes;
    }

    /**
     * Tools WebMCP del checkout (`order`) y de lectura (portada, categoría y ficha), más el `<link>` a llms.txt.
     * Cada bloque tiene su bandera, apagada por defecto, y devuelve '' fuera de su página.
     */
    public function hookDisplayHeader(array $params): string
    {
        if (!class_exists('Trusteed\\Enforcement\\WebmcpCheckout')) {
            return '';
        }
        $controller = $this->context->controller ?? null;
        $bridgeOn   = \Trusteed\Storefront\BridgeHeader::isOn(Configuration::get(\Trusteed\Storefront\BridgeHeader::CONFIG));
        $phpSelf    = is_object($controller) && isset($controller->php_self) ? (string) $controller->php_self : '';

        return \Trusteed\Enforcement\WebmcpCheckout::headerHtml(
            \Trusteed\Enforcement\WebmcpCheckout::isOn((string) Configuration::get('TRUSTEED_WEBMCP_CHECKOUT_TOOLS')),
            $phpSelf,
            (string) $this->context->link->getModuleLink($this->name, 'webmcpcheckout', [], true),
            (string) Tools::getToken(false),
            (string) $this->_path . 'views/js/checkout-tools.iife.js?v=' . $this->version
        ) . \Trusteed\Storefront\BridgeHeader::headerHtml(
            $bridgeOn,
            $controller instanceof \FrontController,
            (string) Configuration::get('TRUSTEED_STORE_SLUG'),
            \Trusteed\Storefront\BridgeHeader::isOn(Configuration::get(\Trusteed\Storefront\BridgeHeader::NETWORK_CONFIG))
        ) . \Trusteed\Storefront\ReadToolsHeader::headerHtml(
            Configuration::get('TRUSTEED_WEBMCP_STOREFRONT_TOOLS') === '1',
            $phpSelf,
            (int) Tools::getValue('id_product'),
            (string) $this->context->link->getModuleLink($this->name, 'webmcpcatalog', [], true),
            (string) $this->_path . 'views/js/storefront-read-tools.iife.js?v=' . $this->version,
            $bridgeOn
        ) . \Trusteed\Discovery\AgentDiscoveryRoutes::headLink(
            \Trusteed\Discovery\AgentDiscoveryRoutes::isOn(),
            (string) Configuration::get('TRUSTEED_STORE_SLUG'),
            (string) Configuration::get('TRUSTEED_API_BASE'),
            (string) $this->context->link->getBaseLink()
        );
    }

    /**
     * Corre en cada petición de front, pero solo trabaja si trae Signature, Signature-Input y Signature-Agent
     * (y con tope por carrito): verifica y guarda en el servidor para que el pedido conserve la atribución.
     */
    public function hookActionFrontControllerInitAfter(array $params): void
    {
        if (!class_exists('Trusteed\\Enforcement\\BrowserSignatureSession') || !\Trusteed\Enforcement\BrowserSignatureSession::hasSignatureHeaders($_SERVER)) {
            return;
        }
        try {
            $shopId = isset($this->context->shop) ? (int) $this->context->shop->id : 0;
            (new \Trusteed\Enforcement\BrowserSignatureSession())->observe($_SERVER, $this->context->cart ?? null, $shopId, new \Trusteed\Enforcement\BrowserAgentSignature());
        } catch (\Throwable $e) {
            \PrestaShopLogger::addLog('[trusteed.browser_signature.session_failed] ' . get_class($e), 2);
        }
    }

    // ─── CEL Hook dispatchers ──────────────────────────────────────────────────

    /**
     * PS 9+ forward-compat: fires before validateOrder when the hook exists.
     * No-op in PS 8.2 (hook not registered in core).
     */
    public function hookActionValidateOrderBefore(array $params): void
    {
        if (!class_exists('Trusteed\\Enforcement\\ValidateOrderHook')) {
            return;
        }

        (new \Trusteed\Enforcement\ValidateOrderHook())->hookActionValidateOrderBefore($params);
    }

    /**
     * Spec-048 G1 — coupon-attempt-failed emitter.
     *
     * Fires on actionValidateOrder (note: distinct from the PS 9+
     * actionValidateOrderBefore hook above). Delegates to CouponFailureEmitter,
     * which inspects rejected cart rules and POSTs a fire-and-forget signed event.
     */
    public function hookActionValidateOrder(array $params): void
    {
        // Enlaza carrito→pedido si la firma de navegador de ese carrito se usó (rastro de la atribución).
        try {
            if (class_exists('Trusteed\\Enforcement\\BrowserSignatureSession')) {
                (new \Trusteed\Enforcement\BrowserSignatureSession())->linkOrderFromHook($params);
            }
        } catch (\Throwable $e) {
            \PrestaShopLogger::addLog('[trusteed.browser_signature.link_failed] ' . get_class($e), 2);
        }

        if (!class_exists('Trusteed\\Enforcement\\CouponFailureEmitter')) {
            return;
        }

        (new \Trusteed\Enforcement\CouponFailureEmitter())->hookActionValidateOrder($params);
    }

    /**
     * Non-blocking telemetry: fires when a cart is saved.
     */
    public function hookActionCartSave(array $params): void
    {
        // Spec-048 4.9 — renueva el reporte de capacidades (cada 24 h) aunque
        // nadie abra el back-office; la petición va tras enviar la respuesta.
        if (class_exists('Trusteed\\Enforcement\\CapabilitiesReporter')) {
            \Trusteed\Enforcement\CapabilitiesReporter::maybeReportAfterResponse((string) $this->version);
        }

        if (!class_exists('Trusteed\\Enforcement\\ValidateOrderHook')) {
            return;
        }

        (new \Trusteed\Enforcement\ValidateOrderHook())->hookActionCartSave($params);
    }

    /**
     * Webservice gap detection: fires before each Webservice API call.
     */
    public function hookActionWebserviceCallBefore(array $params): void
    {
        if (!class_exists('Trusteed\\Enforcement\\WebserviceGapMiddleware')) {
            return;
        }

        (new \Trusteed\Enforcement\WebserviceGapMiddleware())->hookActionWebserviceCallBefore($params);
    }

    /**
     * Spec-048 W1.1 — back-office sweep for PS MCP No-Auth mode.
     *
     * Observe-only here: surfaces the admin notice without ever blocking the
     * back office. The fail-closed enforce path (strict + unknown agent) lives
     * on the agentic request path, not on admin page renders — so we never let
     * a thrown PrestaShopException break the merchant's back office.
     */
    public function hookDisplayBackOfficeHeader(array $params): string
    {
        if (class_exists('Trusteed\\Enforcement\\McpNoAuthDetector')) {
            try {
                // Pass unknownAgent=false: the back-office sweep has no agent
                // context, so it must stay observe-only (never fail-closed).
                (new \Trusteed\Enforcement\McpNoAuthDetector())->detect(false);
            } catch (\Throwable $e) {
                // Defensive — admin UI must never break on detection.
            }
        }

        return '';
    }

    /**
     * Spec 042 T042-082 — Order state transitions to FULFILLED/REFUNDED.
     */
    public function hookActionOrderStatusUpdate(array $params): void
    {
        if (!class_exists('Trusteed\\Hooks\\OrderEventsEmitter')) {
            return;
        }

        (new \Trusteed\Hooks\OrderEventsEmitter())->hookActionOrderStatusUpdate($params);
    }

    /**
     * Spec 042 T042-084 — OrderSlip (credit slip) as REFUNDED proxy.
     *
     * R7 (codex P2#2): switched from AddBefore → AddAfter so $slip->id > 0
     * and we don't emit REFUNDED for failed slip creations.
     */
    public function hookActionObjectOrderSlipAddAfter(array $params): void
    {
        if (!class_exists('Trusteed\\Hooks\\OrderEventsEmitter')) {
            return;
        }

        (new \Trusteed\Hooks\OrderEventsEmitter())->hookActionObjectOrderSlipAddAfter($params);
    }

    /**
     * Spec-048 P0b — payment failure emitter (credit-card flows).
     *
     * Fires when a payment record is added; PaymentFailureEmitter inspects
     * the related order state and emits a checkout-failure event when the
     * state is PS_OS_ERROR / PS_OS_CANCELED.
     */
    public function hookActionPaymentCCAdd(array $params): void
    {
        if (!class_exists('Trusteed\\Enforcement\\PaymentFailureEmitter')) {
            return;
        }

        (new \Trusteed\Enforcement\PaymentFailureEmitter())->hookActionPaymentCCAdd($params);
    }

    /**
     * Spec-048 P0b — payment failure emitter (off-site PSP return).
     *
     * Display hooks MUST return a string. PaymentFailureEmitter inspects the
     * returning order state and emits a checkout-failure event when needed.
     */
    public function hookDisplayPaymentReturn(array $params): string
    {
        if (!class_exists('Trusteed\\Enforcement\\PaymentFailureEmitter')) {
            return '';
        }

        return (new \Trusteed\Enforcement\PaymentFailureEmitter())->hookDisplayPaymentReturn($params);
    }

    // ─── Configuration page ────────────────────────────────────────────────────

    public function getContent(): string
    {
        $output = '';

        if (Tools::isSubmit('submitTrusteed')) {
            $apiBase = trim((string) Tools::getValue('TRUSTEED_API_BASE'));
            // Gap 2: accept canonical field name; fall back to legacy field if posted by old form.
            $token = trim((string) Tools::getValue('TRUSTEED_EMBED_S2S_SECRET'));
            if ($token === '') {
                $token = trim((string) Tools::getValue('TRUSTEED_BOOTSTRAP_TOKEN'));
            }
            // A-#4: the panel needs TRUSTEED_CEL_MERCHANT_ID + secret; persist the
            // merchant id from this main form too (kept compatible with the CEL form).
            $merchantId = trim((string) Tools::getValue('TRUSTEED_CEL_MERCHANT_ID'));

            if ($apiBase !== '' && !str_starts_with($apiBase, 'https://')) {
                $output .= $this->displayError(
                    $this->l('The Trusteed server address must start with https://.')
                );
            } elseif ($token !== '' && preg_match('/\A[0-9a-fA-F]{64}\z/', $token) !== 1) {
                $output .= $this->displayError(
                    $this->l('The connection key must have exactly 64 hexadecimal characters.')
                );
            } else {
                if ($apiBase !== '') {
                    Configuration::updateValue('TRUSTEED_API_BASE', $apiBase);
                }
                if ($token !== '') {
                    // Write to canonical key; clear legacy key on successful migration.
                    Configuration::updateValue('TRUSTEED_EMBED_S2S_SECRET', $token);
                    Configuration::updateValue('TRUSTEED_BOOTSTRAP_TOKEN', '');
                }
                if ($merchantId !== '') {
                    Configuration::updateValue('TRUSTEED_CEL_MERCHANT_ID', $merchantId);
                }
                $output .= $this->displayConfirmation($this->l('Settings saved.'));
            }
        }

        // Self-serve auto-registration (additive convenience — the manual paste
        // path above stays fully functional).
        if (Tools::isSubmit('submitTrusteedAutoRegister')) {
            $output .= $this->handleAutoRegister();
        }

        // Clave de lectura del Webservice con consentimiento explícito: sólo
        // se crea o se borra al pulsar su botón.
        $readKeyPanel = class_exists('Trusteed\\Admin\\ReadKeyPanel')
            ? new \Trusteed\Admin\ReadKeyPanel($this)
            : null;
        if ($readKeyPanel !== null) {
            $output .= $readKeyPanel->processSubmit();
        }

        // FR-018b: per-tool toggle submission.
        if (Tools::isSubmit('submitTrusteedToggles')) {
            $output .= $this->saveToolToggles();
        }

        if (Tools::isSubmit('submitTrusteedDiscovery')) {
            \Trusteed\Service\AgentSurfaceFlags::saveDiscovery(Tools::getValue('TRUSTEED_AGENT_DISCOVERY_ENABLED'));
            $output .= $this->displayConfirmation($this->l('Settings saved.'));
        }
        if (Tools::isSubmit('submitTrusteedBridge')) {
            \Trusteed\Service\AgentSurfaceFlags::saveBridge(Tools::getValue('TRUSTEED_WEBMCP_BRIDGE_ENABLED'), (string) $this->version);
            $output .= $this->displayConfirmation($this->l('Settings saved.'));
        }
        if (Tools::isSubmit('submitTrusteedNetworkTools')) {
            \Trusteed\Service\AgentSurfaceFlags::saveNetworkTools(Tools::getValue('TRUSTEED_WEBMCP_NETWORK_TOOLS'), (string) $this->version);
            $output .= $this->displayConfirmation($this->l('Settings saved.'));
        }
        $output .= $this->discoveryWarning();

        // CEL settings section
        if (class_exists('Trusteed\\Enforcement\\AdminSettings')) {
            $celSettings = new \Trusteed\Enforcement\AdminSettings($this);
            $output      .= $celSettings->render();
        }

        return $output
            . $this->renderAutoRegisterForm()
            . ($readKeyPanel !== null ? $readKeyPanel->renderForm() : '')
            . $this->renderForm()
            . $this->renderToolToggleForm();
    }

    /**
     * Self-serve auto-registration: POSTs the store fingerprint to Trusteed and
     * persists the returned merchant id + S2S secret + install key, so the
     * merchant does not have to paste them by hand. Never removes the manual
     * paste path — it just pre-fills the same config keys.
     */
    private function handleAutoRegister(): string
    {
        if (!class_exists('Trusteed\\Service\\AutoRegister')) {
            return $this->displayError($this->l('Auto-registration is unavailable in this build.'));
        }

        $apiBase = (string) Configuration::get('TRUSTEED_API_BASE', null, null, null, 'https://api.trusteed.xyz');
        $storeUrl   = (string) Tools::getShopDomainSsl(true);
        $storeName  = (string) Configuration::get('PS_SHOP_NAME');
        $adminEmail = (string) ($this->context->employee->email ?? '');
        $installKey = (string) Configuration::get('TRUSTEED_INSTALL_KEY');

        try {
            $autoRegister = new \Trusteed\Service\AutoRegister($apiBase);
            $result = $autoRegister->register(
                $storeUrl,
                $storeName,
                $adminEmail,
                (string) _PS_VERSION_,
                (string) $this->version,
                $installKey
            );
        } catch (\Trusteed\Service\DomainVerificationRequired $challenge) {
            // Hueco A3 (2026-09-09) — la URL ya está registrada con otra
            // install_key. Antes esto era el final del camino; ahora se publica
            // el token en `.well-known/amcp-verify.txt`, el backend viene a
            // leerlo desde fuera y, si lo encuentra, entrega la tienda.
            //
            // Se hace en la MISMA petición y sin pedirle nada al comerciante:
            // el módulo ya puede escribir en su propio dominio, así que
            // enseñarle un token para que lo suba a mano sería trabajo suyo
            // para probar algo que el módulo puede probar solo.
            Configuration::updateValue(
                \Trusteed\Service\DomainChallengeStore::CONFIG_TOKEN,
                $challenge->challengeToken()
            );
            Configuration::updateValue(
                \Trusteed\Service\DomainChallengeStore::CONFIG_ISSUED_AT,
                time()
            );

            try {
                $result = $autoRegister->verifyChallenge(
                    $storeUrl,
                    $challenge->challengeToken()
                );
            } catch (\Throwable $e) {
                return $this->displayError(
                    $this->l(
                        'This store URL is already registered with Trusteed under a '
                        . 'different install key, and we could not prove that this site '
                        . 'controls the domain. Check that '
                    )
                    . htmlspecialchars($storeUrl . '/.well-known/amcp-verify.txt', ENT_QUOTES, 'UTF-8')
                    . $this->l(
                        ' is reachable from the internet (no maintenance mode, no '
                        . 'password protection, no CDN rule blocking it) and try again. '
                        . 'Details: '
                    )
                    . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8')
                );
            } finally {
                // El token deja de publicarse en cuanto se usa, salga bien o
                // mal: es de un solo uso y dejarlo expuesto no aporta nada.
                Configuration::updateValue(
                    \Trusteed\Service\DomainChallengeStore::CONFIG_TOKEN,
                    ''
                );
            }
        } catch (\Throwable $e) {
            return $this->displayError(
                $this->l('Auto-registration failed: ') . $e->getMessage()
            );
        }

        Configuration::updateValue('TRUSTEED_CEL_MERCHANT_ID', $result['merchant_id']);
        Configuration::updateValue('TRUSTEED_EMBED_S2S_SECRET', $result['bootstrap_secret']);
        // Clear any legacy token so the canonical key wins.
        Configuration::updateValue('TRUSTEED_BOOTSTRAP_TOKEN', '');
        if ($result['install_key'] !== '') {
            Configuration::updateValue('TRUSTEED_INSTALL_KEY', $result['install_key']);
        }

        // Instalación de enforcement (Installation ID + HMAC): sin ella no se evalúa
        // ni una regla. Sólo se pide si falta alguna de las dos, porque pedirla de
        // nuevo rota el secreto y dejaría sin firma a un módulo que ya funciona.
        $this->provisionEnforcementInstallation($apiBase, (string) $result['merchant_id'], (string) $result['bootstrap_secret']);

        $confirmation = $this->displayConfirmation(
            $result['is_new']
                ? $this->l('Store registered with Trusteed. The connection has been set up automatically.')
                : $this->l('Store registered with Trusteed again. The connection has been refreshed.')
        );

        // 2026-09-09 (auditoría de onboarding, hueco A2) — el mensaje decía
        // «Credentials configured automatically» habiendo escrito DOS de las
        // cinco claves que el módulo usa. `TRUSTEED_CEL_INSTALLATION_ID` y
        // `TRUSTEED_CEL_HMAC_SECRET` no tienen escritor automático en todo el
        // módulo, y sin las dos no se evalúa ni una regla en ningún checkout.
        // El comerciante salía de aquí creyendo lo contrario.
        $status = new \Trusteed\Admin\SetupStatus(
            $result['merchant_id'],
            (string) Configuration::get('TRUSTEED_CEL_INSTALLATION_ID'),
            (string) Configuration::get('TRUSTEED_CEL_HMAC_SECRET')
        );

        if (!$status->enforcementActive()) {
            $confirmation .= $this->displayWarning(
                $this->l(
                    'Checkout protection is not active yet: every checkout goes through '
                    . 'without any of your rules being checked. Trusteed could not issue the '
                    . 'protection credentials for this store automatically. Click '
                    . '"Auto-register this store" again in a few minutes; if it keeps '
                    . 'happening, contact Trusteed support.'
                )
            );
        }

        return $confirmation;
    }

    /**
     * Pide y guarda el Installation ID y el secreto HMAC. No lanza: si la ruta está
     * apagada o falla, el módulo queda como antes y el aviso de `handleAutoRegister`
     * sigue explicando que faltan.
     */
    private function provisionEnforcementInstallation(string $apiBase, string $merchantId, string $s2sSecret): void
    {
        if (!\Trusteed\Enforcement\InstallationProvisioner::needed(
            (string) Configuration::get('TRUSTEED_CEL_INSTALLATION_ID'),
            (string) Configuration::get('TRUSTEED_CEL_HMAC_SECRET')
        )) {
            return;
        }

        $provisioner = new \Trusteed\Enforcement\InstallationProvisioner(
            $apiBase,
            static function (string $url, array $headers, string $body): array {
                $lines = [];
                foreach ($headers as $name => $value) {
                    $lines[] = $name . ': ' . $value;
                }
                $ch = curl_init($url);
                curl_setopt_array($ch, [
                    \CURLOPT_RETURNTRANSFER => true,
                    \CURLOPT_POST           => true,
                    \CURLOPT_POSTFIELDS     => $body,
                    \CURLOPT_HTTPHEADER     => $lines,
                    \CURLOPT_TIMEOUT        => 10,
                    \CURLOPT_CONNECTTIMEOUT => 8,
                    \CURLOPT_SSL_VERIFYPEER => true,
                    \CURLOPT_SSL_VERIFYHOST => 2,
                ]);
                $response = curl_exec($ch);
                $status = (int) curl_getinfo($ch, \CURLINFO_HTTP_CODE);
                curl_close($ch);

                return ['status' => $status, 'body' => is_string($response) ? $response : ''];
            }
        );

        $credentials = $provisioner->provision($merchantId, $s2sSecret);
        if ($credentials === null) {
            return;
        }
        Configuration::updateValue('TRUSTEED_CEL_INSTALLATION_ID', $credentials['installationId']);
        Configuration::updateValue('TRUSTEED_CEL_HMAC_SECRET', $credentials['hmacSecret']);
    }

    /**
     * Renders the one-click auto-registration button. Shown above the manual
     * credential form so the merchant can pick either path.
     */
    private function renderAutoRegisterForm(): string
    {
        $fieldsForm = [
            'form' => [
                'legend' => ['title' => $this->l('Auto-register with Trusteed')],
                'description' => $this->l(
                    'One-click registration: it creates (or refreshes) this store in Trusteed '
                    . 'and fills in the connection for you. No account and no keys to paste. '
                    . 'You can still enter them by hand in the advanced form below.'
                ),
                'input'  => [],
                'submit' => [
                    'title' => $this->l('Auto-register this store'),
                    'name'  => 'submitTrusteedAutoRegister',
                ],
            ],
        ];

        $helper = new HelperForm();
        $helper->module          = $this;
        $helper->name_controller = $this->name;
        $helper->token           = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex    = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->fields_value = [];

        return $helper->generateForm([$fieldsForm]);
    }

    /**
     * FR-018b: persist the 5 per-tool toggles from the toggle form.
     */
    private function saveToolToggles(): string
    {
        if (!class_exists('Trusteed\\AgenticTools\\ToolToggleSettings')) {
            return '';
        }

        foreach (\Trusteed\AgenticTools\ToolToggleSettings::TOGGLE_KEYS as $toolKey => $cfgKey) {
            $posted = Tools::getValue($cfgKey);
            Configuration::updateValue($cfgKey, $posted === '1' ? '1' : '0');
        }

        // Invalidate MCP discovery cache so the new toggle set is re-scanned.
        $this->invalidateMcpCache();

        return $this->displayConfirmation($this->l('Agentic tool settings saved.'));
    }

    /**
     * FR-018b: renders the 5 per-tool on/off toggles with safe defaults and an
     * honest annotation for tools whose backend is planned / not fulfillable.
     */
    private function renderToolToggleForm(): string
    {
        if (!class_exists('Trusteed\\AgenticTools\\ToolToggleSettings')) {
            return '';
        }

        $labels = [
            'sign-trust-receipt'     => $this->l('Sign Trust Receipt'),
            'verify-agent-signature' => $this->l('Verify Agent Signature'),
            'dispatch-payment-acp'   => $this->l('Dispatch Payment (ACP)'),
            'dispatch-payment-x402'  => $this->l('Dispatch Payment (x402)'),
            'dispatch-payment-ap2'   => $this->l('Dispatch Payment (AP2 v0.2)'),
        ];

        $toggles = \Trusteed\AgenticTools\ToolToggleSettings::merchantToggles();

        $inputs = [];
        $values = [];
        foreach (\Trusteed\AgenticTools\ToolToggleSettings::TOGGLE_KEYS as $toolKey => $cfgKey) {
            $fulfillable = \Trusteed\AgenticTools\ToolToggleSettings::moduleFulfillable($toolKey);
            $hint = $fulfillable
                ? $this->l('When it is on, AI agents can use this tool in your store.')
                : $this->l('Not available yet in this version: it stays off even if you switch it on.');

            $inputs[] = [
                'type'    => 'switch',
                'label'   => $labels[$toolKey] ?? $toolKey,
                'name'    => $cfgKey,
                'is_bool' => true,
                'desc'    => $hint,
                'values'  => [
                    ['id' => $cfgKey . '_on',  'value' => 1, 'label' => $this->l('On')],
                    ['id' => $cfgKey . '_off', 'value' => 0, 'label' => $this->l('Off')],
                ],
            ];
            $values[$cfgKey] = ($toggles[$toolKey] ?? false) ? '1' : '0';
        }

        $fieldsForm = [
            'form' => [
                'legend' => ['title' => $this->l('Extra tools for AI agents')],
                'description' => $this->l(
                    'The trust and identity tools are on by default; the three payment tools '
                    . 'stay off until you switch them on. A tool that is off is not offered to agents. '
                ) . $this->mcpAddonNotice(),
                'input'  => $inputs,
                'submit' => [
                    'title' => $this->l('Save tool settings'),
                    'name'  => 'submitTrusteedToggles',
                ],
            ],
        ];

        $helper = new HelperForm();
        $helper->module          = $this;
        $helper->name_controller = $this->name;
        $helper->token           = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex    = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->fields_value = $values;

        return $helper->generateForm([$fieldsForm]);
    }

    /** Aviso del add-on MCP de PrestaShop: sólo afecta a las herramientas extra para agentes. */
    private function mcpAddonNotice(): string
    {
        return class_exists('PhpMcp\\Server\\Attributes\\McpTool')
            ? $this->l('The PrestaShop MCP Server add-on is installed, so these tools are offered to AI agents.')
            : $this->l('The PrestaShop MCP Server add-on is not installed. It is optional: the Trusteed panel and the checkout protection work without it. It is only needed for these extra tools.');
    }

    private function renderForm(): string
    {
        $fieldsForm = [
            'form' => [
                'legend' => ['title' => $this->l('Manual connection (advanced)')],
                'description' => $this->l('Only needed if you do not use "Auto-register this store". Enter the data Trusteed gave you.'),
                'input'  => [
                    [
                        'type'     => 'text',
                        'label'    => $this->l('Trusteed server address'),
                        'name'     => 'TRUSTEED_API_BASE',
                        'desc'     => $this->l('Default: https://api.trusteed.xyz. Do not change it unless Trusteed asks you to.'),
                        'required' => true,
                    ],
                    [
                        'type'     => 'text',
                        'label'    => $this->l('Store ID in Trusteed'),
                        'name'     => 'TRUSTEED_CEL_MERCHANT_ID',
                        'desc'     => $this->l('Identifier of your store in Trusteed. It is required to activate the Trusteed panel.'),
                        'required' => true,
                    ],
                    [
                        'type'     => 'password',
                        'label'    => $this->l('Connection key'),
                        'name'     => 'TRUSTEED_EMBED_S2S_SECRET',
                        'desc'     => $this->l('Key of 64 hexadecimal characters that Trusteed gives you when you connect the store. It is shown only once.'),
                        'required' => true,
                    ],
                ],
                'submit' => [
                    'title' => $this->l('Save'),
                    'name'  => 'submitTrusteed',
                ],
            ],
        ];

        $discovery = [
            'form' => [
                'legend' => ['title' => $this->l('Discovery by AI agents')],
                'description' => $this->l(
                    'When it is on, your store publishes on its own domain /llms.txt (your store name, the Trusteed MCP addresses of your store for searching and buying, and instructions for buying agents) '
                    . 'and the files /.well-known/ucp, /.well-known/ucp-capabilities.json and /.well-known/agent-card.json (copies of what Trusteed generates for your store). Your pages also link to llms.txt. '
                    . 'It needs the store connected to Trusteed, friendly URLs turned on and your web server sending /.well-known/ requests to PrestaShop.'
                ) . (\Trusteed\Discovery\AgentDiscoveryRoutes::legacyUcpServing()
                    ? ' ' . $this->l('Right now /.well-known/ucp is published by an older setting (TRUSTEED_UCP_WELLKNOWN_ENABLED), even if this switch is off.')
                    : ''),
                'input' => [[
                    'type'    => 'switch',
                    'label'   => $this->l('Publish discovery documents'),
                    'name'    => 'TRUSTEED_AGENT_DISCOVERY_ENABLED',
                    'is_bool' => true,
                    'values'  => [
                        ['id' => 'trusteed_discovery_on', 'value' => 1, 'label' => $this->l('On')],
                        ['id' => 'trusteed_discovery_off', 'value' => 0, 'label' => $this->l('Off')],
                    ],
                ]],
                'submit' => ['title' => $this->l('Save discovery setting'), 'name' => 'submitTrusteedDiscovery'],
            ],
        ];

        $bridge = [
            'form' => [
                'legend' => ['title' => $this->l('WebMCP bridge')],
                'description' => $this->l('Loads the Trusteed WebMCP bridge on your storefront so AI agents that browse your shop can use its tools. Off by default.'),
                'input' => [[
                    'type'    => 'switch',
                    'label'   => $this->l('WebMCP bridge'),
                    'name'    => 'TRUSTEED_WEBMCP_BRIDGE_ENABLED',
                    'is_bool' => true,
                    'values'  => [
                        ['id' => 'trusteed_bridge_on', 'value' => 1, 'label' => $this->l('On')],
                        ['id' => 'trusteed_bridge_off', 'value' => 0, 'label' => $this->l('Off')],
                    ],
                ]],
                'submit' => ['title' => $this->l('Save WebMCP bridge setting'), 'name' => 'submitTrusteedBridge'],
            ],
        ];

        $networkTools = [
            'form' => [
                'legend' => ['title' => $this->l('Catalog and score for browser agents')],
                'description' => $this->l(
                    'Off by default. Only has an effect while the WebMCP bridge (setting above) is on. '
                    . 'Requires the WebMCP bridge to be enabled and Trusteed service support for your store; until then agents\' requests to Trusteed will fail. '
                    . 'If you turn it on, AI agents that browse your store will be able to search products, see product pages, categories and stock, and check your trust score. '
                    . 'To answer them, the visitor\'s browser connects directly to Trusteed (trusteed.xyz): Trusteed receives the visitor\'s IP address and browser, your store address and what the agent searches for. '
                    . 'No cookies, cart data or visitor account data are sent. The answers only contain your public catalog and your public score.'
                ),
                'input' => [[
                    'type'    => 'switch',
                    'label'   => $this->l('Catalog and score for browser agents'),
                    'name'    => 'TRUSTEED_WEBMCP_NETWORK_TOOLS',
                    'is_bool' => true,
                    'values'  => [
                        ['id' => 'trusteed_network_tools_on', 'value' => 1, 'label' => $this->l('On')],
                        ['id' => 'trusteed_network_tools_off', 'value' => 0, 'label' => $this->l('Off')],
                    ],
                ]],
                'submit' => ['title' => $this->l('Save browser agents setting'), 'name' => 'submitTrusteedNetworkTools'],
            ],
        ];

        $helper = new HelperForm();
        $helper->module          = $this;
        $helper->name_controller = $this->name;
        $helper->token           = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex    = AdminController::$currentIndex
            . '&configure=' . $this->name;
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->fields_value = [
            'TRUSTEED_API_BASE'           => Configuration::get('TRUSTEED_API_BASE'),
            'TRUSTEED_CEL_MERCHANT_ID'       => Configuration::get('TRUSTEED_CEL_MERCHANT_ID'),
            'TRUSTEED_EMBED_S2S_SECRET'   => '', // never echo the secret back to the browser
            'TRUSTEED_AGENT_DISCOVERY_ENABLED' => Configuration::get('TRUSTEED_AGENT_DISCOVERY_ENABLED') === '1' ? 1 : 0,
            'TRUSTEED_WEBMCP_BRIDGE_ENABLED'   => Configuration::get('TRUSTEED_WEBMCP_BRIDGE_ENABLED') === '1' ? 1 : 0,
            'TRUSTEED_WEBMCP_NETWORK_TOOLS'    => Configuration::get('TRUSTEED_WEBMCP_NETWORK_TOOLS') === '1' ? 1 : 0,
        ];

        return $helper->generateForm([$fieldsForm, $discovery, $bridge, $networkTools]);
    }

    /** Aviso mientras el interruptor está encendido y falta algún requisito. */
    private function discoveryWarning(): string
    {
        $missing = \Trusteed\Discovery\AgentDiscoveryRoutes::missing();
        if ($missing === [] || Configuration::get('TRUSTEED_AGENT_DISCOVERY_ENABLED') !== '1') {
            return '';
        }
        $reasons = [
            'slug'          => $this->l('Trusteed has not sent the short name of your store yet: connect the store with checkout protection active and it arrives on its own.'),
            'api_base'      => $this->l('The Trusteed server address is empty or not allowed.'),
            'friendly_urls' => $this->l('Friendly URLs are off: turn them on under Shop Parameters > Traffic & SEO.'),
        ];

        $headline = \Trusteed\Discovery\AgentDiscoveryRoutes::legacyUcpServing()
            ? $this->l('Discovery is on, but llms.txt and the other new documents are not published yet.')
            : $this->l('Discovery is on, but nothing is published yet.');

        return $this->displayWarning($headline . ' ' . implode(' ', array_intersect_key($reasons, array_flip($missing))));
    }

    // ─── Helpers ───────────────────────────────────────────────────────────────

    /**
     * Deletes the MCP Server add-on discovery cache so newly registered tools
     * are picked up on the next request.
     */
    private function invalidateMcpCache(): void
    {
        $cacheFile = _PS_ROOT_DIR_ . DIRECTORY_SEPARATOR . '.mcp' . DIRECTORY_SEPARATOR . '.cache.json';

        if (file_exists($cacheFile)) {
            @unlink($cacheFile);
        }
    }
}
