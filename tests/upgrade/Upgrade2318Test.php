<?php

declare(strict_types=1);

namespace Trusteed\Tests\Upgrade;

require_once __DIR__ . '/../enforcement/ValidateOrderHookFlowHarness.php';
require_once __DIR__ . '/../../upgrade/upgrade-2.3.18.php';

use PHPUnit\Framework\TestCase;
use Trusteed\Service\AgentSurfaceFlags;

/** 2.3.18 — los ajustes nuevos llegan apagados a las tiendas instaladas y no pisan valores existentes. */
final class Upgrade2318Test extends TestCase
{
    private function module(): object
    {
        return new class () {
            /** @var list<string> */
            public array $hooks = [];
            public function registerHook($h): bool { $this->hooks[] = $h; return true; }
        };
    }

    protected function setUp(): void
    {
        foreach (array_keys(AgentSurfaceFlags::DEFAULTS) as $key) {
            \Configuration::deleteByName($key);
        }
    }

    protected function tearDown(): void
    {
        $this->setUp();
    }

    public function testSeedsEveryFlagOffAndRegistersTheHooks(): void
    {
        $module = $this->module();

        self::assertTrue(upgrade_module_2_3_18($module));
        foreach (array_keys(AgentSurfaceFlags::DEFAULTS) as $key) {
            self::assertSame('0', \Configuration::get($key), $key);
        }
        self::assertSame(['moduleRoutes', 'displayHeader'], $module->hooks);
    }

    public function testDropsTheOrphanUcpCache(): void
    {
        \Configuration::updateValue('TRUSTEED_UCP_WELLKNOWN_CACHE', '{}');

        upgrade_module_2_3_18($this->module());

        self::assertFalse(\Configuration::get('TRUSTEED_UCP_WELLKNOWN_CACHE'));
    }

    public function testKeepsAValueThatAlreadyExists(): void
    {
        \Configuration::updateValue('TRUSTEED_AGENT_DISCOVERY_ENABLED', '1');

        upgrade_module_2_3_18($this->module());

        self::assertSame('1', \Configuration::get('TRUSTEED_AGENT_DISCOVERY_ENABLED'));
        self::assertSame('0', \Configuration::get('TRUSTEED_AGENT_QUOTE_ENABLED'));
    }

    /**
     * Ejecuta el SQL del upgrade contra SQLite para ver qué filas deja, no sólo qué texto lleva.
     *
     * @param list<array{0:int,1:string}> $accounts
     * @return list<string> "id recurso método"
     */
    private function permissionsAfterUpgrades(array $accounts, int $times): array
    {
        $db = new \PDO('sqlite::memory:');
        $db->exec('CREATE TABLE ps_webservice_account (id_webservice_account INTEGER, description TEXT)');
        $db->exec('CREATE TABLE ps_webservice_permission (resource TEXT, method TEXT, id_webservice_account INTEGER)');
        foreach ($accounts as [$id, $description]) {
            $db->exec("INSERT INTO ps_webservice_account VALUES ($id, '$description')");
            $db->exec("INSERT INTO ps_webservice_permission VALUES ('products', 'GET', $id)");
        }
        for ($i = 0; $i < $times; $i++) {
            \Db::$executed = [];
            upgrade_module_2_3_18($this->module());
            foreach (\Db::$executed as $sql) {
                $db->exec($sql);
            }
        }

        return $db->query("SELECT id_webservice_account || ' ' || resource || ' ' || method FROM ps_webservice_permission ORDER BY 1")
            ->fetchAll(\PDO::FETCH_COLUMN);
    }

    public function testGrantsOnlyLanguagesReadToOurKeyOnce(): void
    {
        self::assertSame(
            ['7 languages GET', '7 products GET', '8 products GET'],
            $this->permissionsAfterUpgrades([[7, 'Trusteed read-only'], [8, 'ERP']], 2)
        );
    }

    public function testASuccessfulUpgradeLogsNothing(): void
    {
        \PrestaShopLogger::$messages = [];
        upgrade_module_2_3_18($this->module());

        self::assertSame([], \PrestaShopLogger::$messages);
    }

    public function testWithoutOurKeyNothingIsGranted(): void
    {
        self::assertSame(['8 products GET'], $this->permissionsAfterUpgrades([[8, 'ERP']], 1));
        self::assertSame([], $this->permissionsAfterUpgrades([], 1));
    }

    public function testAFailedGrantDoesNotAbortTheUpgrade(): void
    {
        \Db::$executeFails = true;
        \PrestaShopLogger::$messages = [];
        try {
            self::assertTrue(upgrade_module_2_3_18($this->module()));
            self::assertCount(1, \PrestaShopLogger::$messages);
            self::assertStringContainsString('languages', \PrestaShopLogger::$messages[0]);
        } finally {
            \Db::$executeFails = false;
        }
    }

    public function testUninstallRemovesTheFlagsAndTheSlug(): void
    {
        AgentSurfaceFlags::installDefaults();
        \Configuration::updateValue('TRUSTEED_STORE_SLUG', 'xures');

        AgentSurfaceFlags::delete();

        foreach ([...array_keys(AgentSurfaceFlags::DEFAULTS), 'TRUSTEED_STORE_SLUG'] as $key) {
            self::assertFalse(\Configuration::get($key), $key);
        }
    }

    public function testModuleIsWiredAndAtLeastTheUpgradeVersion(): void
    {
        $src = (string) file_get_contents(__DIR__ . '/../../trusteed.php');
        self::assertSame(1, preg_match("/\\\$this->version\\s*=\\s*'([0-9.]+)'/", $src, $m));
        self::assertTrue(version_compare($m[1], '2.3.18', '>='), $m[1]);
        foreach (['AgentSurfaceFlags::installDefaults(', 'AgentSurfaceFlags::delete(', 'AgentDiscoveryRoutes::routes(', 'AgentDiscoveryRoutes::headLink(', 'ReadToolsHeader::headerHtml('] as $call) {
            self::assertStringContainsString($call, $src);
        }
    }
}
