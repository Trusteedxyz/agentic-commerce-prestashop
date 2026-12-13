<?php

declare(strict_types=1);

/**
 * Firma de navegador verificada arrastrada por sesión y carrito (tabla propia del servidor):
 * el pedido conserva la atribución aunque la petición final de envío no vaya firmada.
 */

namespace Trusteed\Tests\Enforcement;

require_once __DIR__ . '/ValidateOrderHookFlowHarness.php';
require_once __DIR__ . '/../../upgrade/upgrade-2.3.14.php';

use TestPsState;
use Trusteed\AgenticTools\BackendApiClientInterface;
use Trusteed\Enforcement\BrowserAgentSignature;
use Trusteed\Enforcement\BrowserSignatureSession;
use Trusteed\Enforcement\BrowserSignatureStore;
use Trusteed\Enforcement\DbBrowserSignatureStore;
use Trusteed\Enforcement\ValidateOrderHook;

final class MemoryBrowserSignatureStore implements BrowserSignatureStore
{
    /** @var array<string,array<string,mixed>> */
    public array $rows = [];

    public function find(int $cartId, int $shopId): ?array
    {
        return $this->rows[$cartId . ':' . $shopId] ?? null;
    }

    public function save(array $row): void
    {
        $this->rows[$row['cart'] . ':' . $row['shop']] = $row;
    }

    public function purge(int $now, int $windowSeconds, int $usedRetentionSeconds): void
    {
        foreach ($this->rows as $k => $r) {
            if (($r['expiresAt'] === null || $r['expiresAt'] < $now) && $r['windowStart'] < $now - $windowSeconds
                && ($r['usedAt'] === null || $r['usedAt'] < $now - $usedRetentionSeconds)) {
                unset($this->rows[$k]);
            }
        }
    }
}

/** Un almacén que falla como si la clase o la BD no estuvieran (\Error, no \Exception). */
final class BrokenBrowserSignatureStore implements BrowserSignatureStore
{
    public function find(int $cartId, int $shopId): ?array { throw new \Error('Class not found'); }
    public function save(array $row): void { throw new \Error('Class not found'); }
    public function purge(int $now, int $windowSeconds, int $usedRetentionSeconds): void { throw new \Error('Class not found'); }
}

final class SessionApi implements BackendApiClientInterface
{
    public int $calls = 0;
    public string $status = 'verified';
    public string $key = 'key-1';
    public bool $throws = false;

    public function call(string $endpoint, array $payload, ?string $idempotencyKey = null): array
    {
        throw new \LogicException('no debe usarse');
    }

    public function callWithS2S(string $endpoint, array $payload, string $merchantId, ?string $idempotencyKey = null): array
    {
        $this->calls++;
        if ($this->throws) {
            throw new \Trusteed\AgenticTools\McpToolException(\Trusteed\AgenticTools\McpToolException::CODE_UNREACHABLE, 'timeout', null);
        }
        return ['verified' => $this->status === 'verified', 'verificationStatus' => $this->status, 'provider' => 'openai', 'keyId' => $this->key];
    }
}

final class SessionCart extends \Cart
{
    public $id_guest = 7;

    public static function of(int $id, int $guest, int $customer = 0): self
    {
        $c = new self();
        $c->id = $id;
        $c->id_guest = $guest;
        $c->id_customer = $customer;
        return $c;
    }
}

final class BrowserSignatureSessionTest extends ValidateOrderHookFlowTestCase
{
    private const INPUT = 'sig1=("@method" "@authority");created=1;keyid="k1";tag="web-bot-auth"';

    private MemoryBrowserSignatureStore $store;
    private SessionApi $api;
    private int $now = 1_000_000;
    /** @var array<string,mixed> */
    private array $serverBackup = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->serverBackup = [$_SERVER, $_COOKIE, $_POST, $_GET];
        $this->store = new MemoryBrowserSignatureStore();
        $this->api   = new SessionApi();
        TestPsState::$config['PS_SHOP_DOMAIN_SSL'] = 'shop.example.com';
        TestPsState::$config['PS_SSL_ENABLED']     = '1';
        TestPsState::$config['TRUSTEED_BROWSER_SIGNATURE_MODE'] = 'enforce';
    }

    protected function tearDown(): void
    {
        [$_SERVER, $_COOKIE, $_POST, $_GET] = $this->serverBackup;
        parent::tearDown();
    }

    private function session(): BrowserSignatureSession
    {
        return new BrowserSignatureSession($this->store, fn (): int => $this->now);
    }

    private function sig(): BrowserAgentSignature
    {
        return new BrowserAgentSignature(fn (): ?BackendApiClientInterface => $this->api);
    }

    /** @return array<string,string> */
    private static function signedServer(): array
    {
        return [
            'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/cart',
            'HTTP_SIGNATURE_INPUT' => self::INPUT, 'HTTP_SIGNATURE' => 'sig1=:YWJj:', 'HTTP_SIGNATURE_AGENT' => '"https://agent.example"',
        ];
    }

    private function verifiedEarlier(?\Cart $cart = null, string $key = 'key-1'): \Cart
    {
        $cart ??= SessionCart::of(42, 7);
        $this->api->key = $key;
        $this->session()->observe(self::signedServer(), $cart, 0, $this->sig());
        return $cart;
    }

    private function verifiedResult(string $key = 'key-1'): array
    {
        return ['status' => 'verified', 'provider' => 'openai', 'keyId' => $key, 'identity' => 'wba:https://agent.example#' . $key];
    }

    // ── guardar y reutilizar ─────────────────────────────────────────────

    public function testStoresOnVerifiedAndReusesWithoutSignatureWithSource(): void
    {
        $cart = $this->verifiedEarlier();
        self::assertSame(1, $this->api->calls);
        $this->now += 60;
        $r = $this->session()->recall($cart, 0);
        self::assertSame('wba:https://agent.example#key-1', $r['identity']);
        self::assertSame('earlier_request_in_session', $r['source']);
        self::assertSame('1970-01-12T13:46:40Z', $r['verifiedAt']);
    }

    // ── (a) TTL ──────────────────────────────────────────────────────────

    public function testTtlTwentyNineMinutesYesThirtyOneNoAndRowCleared(): void
    {
        $cart = $this->verifiedEarlier();
        $this->now += 29 * 60;
        self::assertNotNull($this->session()->recall($cart, 0));
        $this->now += 2 * 60;
        self::assertNull($this->session()->recall($cart, 0));
        self::assertNull($this->store->find(42, 0)['result']);
    }

    // ── (b) misma sesión y carrito ───────────────────────────────────────

    public function testAnotherCartDoesNotInherit(): void
    {
        $this->verifiedEarlier();
        self::assertNull($this->session()->recall(SessionCart::of(43, 7), 0));
    }

    public function testKnowingTheCartIdWithAnotherHolderDoesNotInherit(): void
    {
        $this->verifiedEarlier();
        self::assertNull($this->session()->recall(SessionCart::of(42, 8, 0), 0), 'otro guest');
        self::assertNull($this->session()->recall(SessionCart::of(42, 0, 0), 0), 'sin titular: 0 no es un titular');
        self::assertNull($this->session()->recall(SessionCart::of(42, 8, 9), 0), 'otro guest y otro cliente');
    }

    public function testGuestBecomingCustomerKeepsTheSignature(): void
    {
        $this->verifiedEarlier();
        self::assertNotNull($this->session()->recall(SessionCart::of(42, 7, 99), 0));
    }

    public function testAnotherShopDoesNotInherit(): void
    {
        $cart = $this->verifiedEarlier();
        self::assertNull($this->session()->recall($cart, 2));
    }

    // ── (d) solo verified; spoofed borra; otro agente sustituye ──────────

    public function testSpoofedErasesAndNeverPromotes(): void
    {
        $cart = $this->verifiedEarlier();
        $this->session()->apply(['status' => 'spoofed', 'provider' => '', 'keyId' => '', 'identity' => ''], $cart, 0);
        self::assertNull($this->session()->recall($cart, 0));
        $fresh = SessionCart::of(50, 7);
        $this->session()->apply(['status' => 'spoofed', 'provider' => '', 'keyId' => '', 'identity' => ''], $fresh, 0);
        self::assertNull($this->session()->recall($fresh, 0));
    }

    public function testUnverifiedSkippedAndErrorNeitherPromoteNorErase(): void
    {
        $cart = $this->verifiedEarlier();
        foreach (['unverified', 'skipped', 'error'] as $status) {
            $this->session()->apply(['status' => $status, 'provider' => '', 'keyId' => 'x', 'identity' => ''], $cart, 0);
            self::assertSame('wba:https://agent.example#key-1', $this->session()->recall($cart, 0)['identity'], $status);
        }
        $other = SessionCart::of(60, 7);
        foreach (['unverified', 'skipped', 'error'] as $status) {
            $this->session()->apply(['status' => $status, 'provider' => '', 'keyId' => 'x', 'identity' => 'wba:https://agent.example#x'], $other, 0);
        }
        self::assertNull($this->session()->recall($other, 0), 'ni con identity rellena');
    }

    public function testOtherAgentReplaces(): void
    {
        $cart = $this->verifiedEarlier();
        $this->session()->apply($this->verifiedResult('key-2'), $cart, 0);
        self::assertSame('wba:https://agent.example#key-2', $this->session()->recall($cart, 0)['identity']);
    }

    public function testApiNotVerifiedStoresNothingOnObserve(): void
    {
        $this->api->status = 'unverified';
        $this->session()->observe(self::signedServer(), SessionCart::of(42, 7), 0, $this->sig());
        self::assertNull($this->session()->recall(SessionCart::of(42, 7), 0));
        self::assertNull($this->store->find(42, 0)['result']);
    }

    // ── (e) límite y coste ───────────────────────────────────────────────

    public function testNoApiCallWithoutSignatureHeadersOrWhenOff(): void
    {
        $cart = SessionCart::of(42, 7);
        $this->session()->observe(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/'], $cart, 0, $this->sig());
        $partial = self::signedServer();
        unset($partial['HTTP_SIGNATURE_AGENT']);
        $this->session()->observe($partial, $cart, 0, $this->sig());
        TestPsState::$config['TRUSTEED_BROWSER_SIGNATURE_MODE'] = 'off';
        $this->session()->observe(self::signedServer(), $cart, 0, $this->sig());
        self::assertSame(0, $this->api->calls);
        self::assertSame([], $this->store->rows, 'ni una fila para peticiones sin firma');
    }

    public function testVerificationLimitPerCartAndWindow(): void
    {
        $cart = SessionCart::of(42, 7);
        for ($i = 0; $i < BrowserSignatureSession::MAX_VERIFICATIONS + 3; $i++) {
            $this->session()->observe(self::signedServer(), $cart, 0, $this->sig());
        }
        self::assertSame(BrowserSignatureSession::MAX_VERIFICATIONS, $this->api->calls);
        $this->session()->observe(self::signedServer(), SessionCart::of(43, 8), 0, $this->sig());
        self::assertSame(BrowserSignatureSession::MAX_VERIFICATIONS + 1, $this->api->calls, 'otro carrito tiene su cupo');
        $this->now += BrowserSignatureSession::WINDOW_SECONDS;
        $this->session()->observe(self::signedServer(), $cart, 0, $this->sig());
        self::assertSame(BrowserSignatureSession::MAX_VERIFICATIONS + 2, $this->api->calls, 'la ventana se renueva');
    }

    public function testExpiredRowsArePurged(): void
    {
        $this->verifiedEarlier();
        $this->now += 3600;
        $this->session()->allowVerification(SessionCart::of(99, 0), 0);
        self::assertNull($this->store->find(42, 0));
    }

    // ── (f) nada del cliente fabrica la atribución ───────────────────────

    public function testClientControlledInputsNeverFabricateAnAttribution(): void
    {
        $name = 'trusteed_browser_signature';
        $_COOKIE[$name] = json_encode($this->verifiedResult());
        $_COOKIE['trusteed_browser_agent_signature'] = 'verified';
        $_POST[$name] = $_GET[$name] = json_encode($this->verifiedResult());
        $_SERVER['HTTP_X_TRUSTEED_BROWSER_SIGNATURE'] = 'verified';
        $_SERVER['HTTP_X_TRUSTEED_AGENT_ID'] = 'wba:https://agent.example#key-1';
        self::assertNull($this->session()->recall(SessionCart::of(42, 7), 0));

        $this->withRules([['ruleCode' => 'R035.max-order-value', 'enabled' => true]]);
        $hook = new ValidateOrderHook(fn (int $shopId) => $this->client, $this->sig(), $this->session());
        $hook->evaluateCart(SessionCart::of(42, 7));
        $b = $this->client->evaluateBodies()[0];
        self::assertNull($b['agentId']);
        self::assertArrayNotHasKey('agentIdentityLevel', $b);
        self::assertSame(0, $this->api->calls);
        self::assertSame([], $this->store->rows);
    }

    // ── el pedido ────────────────────────────────────────────────────────

    private function orderBody(string $mode, ?\Cart $cart = null, bool $signedOrder = false): array
    {
        TestPsState::$config['TRUSTEED_BROWSER_SIGNATURE_MODE'] = $mode;
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['REQUEST_URI']    = '/order';
        foreach ($signedOrder ? self::signedServer() : [] as $k => $v) {
            $_SERVER[$k] = $v;
        }
        $this->client->posts = [];
        $this->withRules([['ruleCode' => 'R035.max-order-value', 'enabled' => true]]);
        $hook = new ValidateOrderHook(fn (int $shopId) => $this->client, $this->sig(), $this->session());
        $hook->evaluateCart($cart ?? SessionCart::of(42, 7));
        return $this->client->evaluateBodies()[0];
    }

    public function testOrderWithoutSignatureUsesTheEarlierOneInEnforce(): void
    {
        $this->verifiedEarlier();
        $b = $this->orderBody('enforce');
        self::assertSame('wba:https://agent.example#key-1', $b['agentId']);
        self::assertSame('verified_signature', $b['agentIdentityLevel']);
        self::assertSame(1, $this->logsContaining('[trusteed.browser_signature.carried] mode=enforce source=earlier_request_in_session'));
        self::assertSame(1, $this->api->calls, 'el pedido sin firma no vuelve a llamar a la API');
    }

    public function testOrderObserveAndOffDoNotReclassify(): void
    {
        $this->verifiedEarlier();
        self::assertNull($this->orderBody('observe')['agentId']);
        self::assertNull($this->orderBody('off')['agentId']);
    }

    public function testOrderWithOtherCartOrHolderIgnoresTheStoredOne(): void
    {
        $this->verifiedEarlier();
        self::assertNull($this->orderBody('enforce', SessionCart::of(43, 7))['agentId']);
        self::assertNull($this->orderBody('enforce', SessionCart::of(42, 8))['agentId']);
    }

    public function testSignedOrderReportsOrderRequestSourceAndSpoofedErasesStored(): void
    {
        $this->verifiedEarlier();
        $m = new \ReflectionMethod(ValidateOrderHook::class, 'resolveBrowserSignature');
        $hook = new ValidateOrderHook(fn (int $shopId) => $this->client, $this->sig(), $this->session());
        foreach (self::signedServer() as $k => $v) {
            $_SERVER[$k] = $v;
        }
        $r = $m->invoke($hook, 0, SessionCart::of(42, 7));
        self::assertSame('order_request', $r['source']);
        self::assertNull($r['verifiedAt']);

        $this->api->status = 'spoofed';
        $_SERVER['HTTP_SIGNATURE'] = 'sig1=:ZGVm:';
        $hook = new ValidateOrderHook(fn (int $shopId) => $this->client, $this->sig(), $this->session());
        $m->invoke($hook, 0, SessionCart::of(42, 7));
        self::assertNull($this->session()->recall(SessionCart::of(42, 7), 0));
    }

    public function testEarlierSourceCarriesVerifiedAtFromTheStore(): void
    {
        $this->verifiedEarlier();
        $m = new \ReflectionMethod(ValidateOrderHook::class, 'resolveBrowserSignature');
        $hook = new ValidateOrderHook(fn (int $shopId) => $this->client, $this->sig(), $this->session());
        $r = $m->invoke($hook, 0, SessionCart::of(42, 7));
        self::assertSame('earlier_request_in_session', $r['source']);
        self::assertSame('1970-01-12T13:46:40Z', $r['verifiedAt']);
    }

    // ── migración y almacén ──────────────────────────────────────────────

    public function testUpgradeMigratesTheTableAndRegistersHooksButLeavesTheOverrideTo2317(): void
    {
        \Db::$executed = [];
        \Db::$rowToReturn = null;
        $module = new class () {
            /** @var list<string> */
            public array $hooks = [];
            public int $overrides = 0;
            public function registerHook($h): bool { $this->hooks[] = $h; return true; }
            public function installOverrides(): bool { $this->overrides++; return true; }
        };
        self::assertTrue(upgrade_module_2_3_14($module));
        self::assertStringContainsString('CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'trusteed_browser_signature`', \Db::$executed[0]);
        self::assertStringContainsString('PRIMARY KEY (`id_cart`, `id_shop`)', \Db::$executed[0]);
        self::assertSame(['actionFrontControllerInitAfter', 'actionValidateOrder'], $module->hooks);
        self::assertSame(0, $module->overrides);
    }

    public function testMigrateAddsMissingColumnsAndIndexOnlyWhenAbsent(): void
    {
        \Db::$executed = [];
        \Db::$rowToReturn = null;
        DbBrowserSignatureStore::migrate();
        $alters = array_values(array_filter(\Db::$executed, static fn ($q) => str_starts_with($q, 'ALTER TABLE')));
        self::assertCount(4, $alters);
        foreach (['`id_order`', '`used_source`', '`used_at`', 'KEY `idx_window_start`'] as $needle) {
            self::assertNotEmpty(array_filter($alters, static fn ($q) => str_contains($q, $needle)), $needle);
        }
        \Db::$executed = [];
        \Db::$rowToReturn = ['Field' => 'present'];
        DbBrowserSignatureStore::migrate();
        self::assertSame([], array_filter(\Db::$executed, static fn ($q) => str_starts_with($q, 'ALTER TABLE')), 'idempotente');
        \Db::$rowToReturn = null;
    }

    public function testTableDefinitionHasTheTraceColumnsAndIndex(): void
    {
        $sql = DbBrowserSignatureStore::createTableSql();
        foreach (['`id_order` INT UNSIGNED NULL', '`used_source` VARCHAR(32) NULL', '`used_at` INT UNSIGNED NULL', 'KEY `idx_window_start`'] as $needle) {
            self::assertStringContainsString($needle, $sql);
        }
    }

    public function testInstallAndVersionAreWired(): void
    {
        $src = (string) file_get_contents(__DIR__ . '/../../trusteed.php');
        self::assertSame(1, preg_match("/\\\$this->version\\s*=\\s*'([0-9.]+)'/", $src, $m));
        self::assertTrue(version_compare($m[1], '2.3.14', '>='), $m[1]);
        self::assertStringContainsString('DbBrowserSignatureStore::migrate()', $src);
        self::assertStringContainsString('function hookActionFrontControllerInitAfter', $src);
        self::assertStringContainsString('BrowserSignatureSession', (string) file_get_contents(__DIR__ . '/../../override/classes/PaymentModule.php'));
    }

    public function testDbStoreWritesIntegersAndEscapesTheResult(): void
    {
        \Db::$executed = [];
        (new DbBrowserSignatureStore())->save([
            'cart' => 42, 'shop' => 1, 'guest' => 7, 'customer' => 0, 'result' => $this->verifiedResult("k'ey"),
            'verifiedAt' => 5, 'expiresAt' => 6, 'attempts' => 2, 'windowStart' => 4,
        ]);
        self::assertStringContainsString('INSERT INTO `' . _DB_PREFIX_ . 'trusteed_browser_signature`', \Db::$executed[0]);
        self::assertStringContainsString("k\\'ey", \Db::$executed[0]);
        self::assertStringContainsString('ON DUPLICATE KEY UPDATE', \Db::$executed[0]);
        // pSQL() sin htmlOK aplica strip_tags (el stub de test no lo hace): el JSON guardado lo pide explícito.
        self::assertMatchesRegularExpression('/pSQL\(\(string\) json_encode\(\$row\[\'result\'\]\), true\)/', (string) file_get_contents(__DIR__ . '/../../src/Enforcement/DbBrowserSignatureStore.php'));
    }

    // ── rastro: observe anota, enforce reclasifica, el pedido se enlaza ──

    public function testObserveAnnotatesWithoutReclassifyingAndLeavesATrace(): void
    {
        $this->verifiedEarlier();
        self::assertNull($this->orderBody('observe')['agentId']);
        $row = $this->store->find(42, 0);
        self::assertSame('earlier_request_in_session', $row['usedSource']);
        self::assertSame($this->now, $row['usedAt']);
        self::assertSame(1, $this->logsContaining('[trusteed.browser_signature.carried] mode=observe'));
    }

    public function testOffLeavesNoTrace(): void
    {
        $this->verifiedEarlier();
        $this->orderBody('off');
        self::assertNull($this->store->find(42, 0)['usedSource']);
    }

    public function testEnforceMarksTheSourceAndSignedOrderMarksOrderRequest(): void
    {
        $this->verifiedEarlier();
        $this->orderBody('enforce');
        self::assertSame('earlier_request_in_session', $this->store->find(42, 0)['usedSource']);
        $this->orderBody('enforce', SessionCart::of(77, 9), true);
        self::assertSame('order_request', $this->store->find(77, 0)['usedSource']);
    }

    public function testNoTraceWhenNothingWasUsed(): void
    {
        $this->verifiedEarlier();
        $this->orderBody('enforce', SessionCart::of(43, 8));
        self::assertNull($this->store->find(42, 0)['usedSource']);
    }

    public function testActionValidateOrderLinksTheOrderOnlyWhenTheSignatureWasUsed(): void
    {
        $cart = $this->verifiedEarlier();
        $order = new class () { public $id = 900; public $id_shop = 0; };
        $this->session()->linkOrderFromHook(['cart' => $cart, 'order' => $order]);
        self::assertNull($this->store->find(42, 0)['orderId'], 'no se usó: sin enlace');

        $this->orderBody('enforce');
        $this->session()->linkOrderFromHook(['cart' => SessionCart::of(42, 8), 'order' => $order]);
        self::assertNull($this->store->find(42, 0)['orderId'], 'otro titular');
        $this->session()->linkOrderFromHook(['cart' => $cart, 'order' => $order]);
        self::assertSame(900, $this->store->find(42, 0)['orderId']);
        $this->session()->linkOrderFromHook([]);
    }

    public function testUsedRowsSurviveThePurgeForThirtyDaysThenGo(): void
    {
        $this->verifiedEarlier();
        $this->orderBody('observe');
        $this->now += 29 * 86400;
        $this->session()->allowVerification(SessionCart::of(99, 1), 0);
        self::assertNotNull($this->store->find(42, 0), 'usada: se conserva');
        $this->now += 2 * 86400;
        $this->session()->allowVerification(SessionCart::of(99, 1), 0);
        self::assertNull($this->store->find(42, 0));
    }

    // ── W2 y la avería propia ────────────────────────────────────────────

    public function testSessionClassOrStoreUnavailableStillUsesTheOrdersOwnSignature(): void
    {
        foreach (self::signedServer() as $k => $v) {
            $_SERVER[$k] = $v;
        }
        TestPsState::$config['TRUSTEED_BROWSER_SIGNATURE_MODE'] = 'enforce';
        $this->withRules([['ruleCode' => 'R035.max-order-value', 'enabled' => true]]);
        $broken = new BrowserSignatureSession(new BrokenBrowserSignatureStore());
        $hook = new ValidateOrderHook(fn (int $shopId) => $this->client, $this->sig(), $broken);
        $hook->evaluateCart(SessionCart::of(42, 7));
        $b = $this->client->evaluateBodies()[0];
        self::assertSame('wba:https://agent.example#key-1', $b['agentId']);
    }

    public function testOwnErrorFallsBackToTheStoredOneButUnverifiedDoesNot(): void
    {
        $this->verifiedEarlier();
        $this->api->throws = true;
        $_SERVER += ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/order'];
        foreach (self::signedServer() as $k => $v) {
            $_SERVER[$k] = $v;
        }
        TestPsState::$config['TRUSTEED_BROWSER_SIGNATURE_MODE'] = 'enforce';
        $m = new \ReflectionMethod(ValidateOrderHook::class, 'resolveBrowserSignature');
        $hook = new ValidateOrderHook(fn (int $shopId) => $this->client, $this->sig(), $this->session());
        $r = $m->invoke($hook, 0, SessionCart::of(42, 7));
        self::assertSame('earlier_request_in_session', $r['source'], 'una avería nuestra no pierde la atribución válida');
        self::assertSame('wba:https://agent.example#key-1', $r['identity']);

        $this->api->throws = false;
        $this->api->status = 'unverified';
        $_SERVER['HTTP_SIGNATURE'] = 'sig1=:ZGVm:';
        $hook = new ValidateOrderHook(fn (int $shopId) => $this->client, $this->sig(), $this->session());
        self::assertNull($m->invoke($hook, 0, SessionCart::of(42, 7))['identity'], 'unverified no promociona ni hereda');
        self::assertNotNull($this->session()->recall(SessionCart::of(42, 7), 0), 'y no borra lo guardado');
    }

}
