<?php

declare(strict_types=1);

namespace Trusteed\Tests\Discovery;

require_once __DIR__ . '/../enforcement/ValidateOrderHookFlowHarness.php';

use PHPUnit\Framework\TestCase;
use Trusteed\Discovery\AgentDiscoveryRoutes;
use Trusteed\Service\AgentSurfaceFlags;

/** Interruptor de descubrimiento del back office: defecto, guardado y requisitos. */
final class DiscoverySwitchTest extends TestCase
{
    private const KEY = 'TRUSTEED_AGENT_DISCOVERY_ENABLED';

    private const READY = [
        self::KEY                 => '1',
        'TRUSTEED_STORE_SLUG'     => 'xures',
        'TRUSTEED_API_BASE'       => 'https://api.trusteed.xyz',
        'PS_REWRITING_SETTINGS'   => '1',
    ];

    protected function setUp(): void
    {
        foreach ([...array_keys(self::READY), 'TRUSTEED_UCP_WELLKNOWN_ENABLED'] as $key) {
            \Configuration::deleteByName($key);
        }
    }

    protected function tearDown(): void
    {
        $this->setUp();
    }

    public function testOffByDefault(): void
    {
        AgentSurfaceFlags::installDefaults();

        self::assertSame('0', \Configuration::get(self::KEY));
        self::assertFalse(AgentDiscoveryRoutes::isOn());
    }

    public function testSaveOnlyStoresABoolean(): void
    {
        foreach (['1' => '1', '0' => '0', 'on' => '0', '' => '0', '<b>' => '0'] as $posted => $stored) {
            AgentSurfaceFlags::saveDiscovery((string) $posted);
            self::assertSame($stored, \Configuration::get(self::KEY), (string) $posted);
        }
        AgentSurfaceFlags::saveDiscovery(false);
        self::assertSame('0', \Configuration::get(self::KEY));
        AgentSurfaceFlags::saveDiscovery(['1']);
        self::assertSame('0', \Configuration::get(self::KEY));
    }

    /** @return iterable<string,array{0:string,1:string,2:string}> */
    public static function missingRequirements(): iterable
    {
        yield 'sin slug' => ['TRUSTEED_STORE_SLUG', '', 'slug'];
        yield 'sin URL de API' => ['TRUSTEED_API_BASE', '', 'api_base'];
        yield 'URL de API no admitida' => ['TRUSTEED_API_BASE', 'https://evil.example', 'api_base'];
        yield 'sin URL amigables' => ['PS_REWRITING_SETTINGS', '0', 'friendly_urls'];
    }

    /** @dataProvider missingRequirements */
    public function testAMissingRequirementTurnsEverythingOff(string $key, string $value, string $reason): void
    {
        foreach ([$key => $value] + self::READY as $name => $stored) {
            \Configuration::updateValue($name, $stored);
        }

        self::assertSame([$reason], AgentDiscoveryRoutes::missing());
        self::assertFalse(AgentDiscoveryRoutes::isOn());
        self::assertSame([], AgentDiscoveryRoutes::routes(AgentDiscoveryRoutes::isOn(), false, 'xures'));
        self::assertSame('', AgentDiscoveryRoutes::headLink(AgentDiscoveryRoutes::isOn(), 'xures', 'https://api.trusteed.xyz', 'https://s/'));
    }

    public function testOnWhenEverythingIsThere(): void
    {
        foreach (self::READY as $name => $stored) {
            \Configuration::updateValue($name, $stored);
        }

        self::assertSame([], AgentDiscoveryRoutes::missing());
        self::assertTrue(AgentDiscoveryRoutes::isOn());
    }

    /** @return iterable<string,array{0:array<string,string>,1:bool}> */
    public static function legacyUcp(): iterable
    {
        yield 'ajuste antiguo apagado' => [['TRUSTEED_UCP_WELLKNOWN_ENABLED' => '0'], false];
        yield 'encendido y con todo' => [[], true];
        yield 'con el interruptor nuevo apagado' => [[self::KEY => '0'], true];
        yield 'sin URL de API: usa la de defecto' => [['TRUSTEED_API_BASE' => ''], true];
        yield 'sin slug' => [['TRUSTEED_STORE_SLUG' => ''], false];
        yield 'URL de API no admitida' => [['TRUSTEED_API_BASE' => 'https://evil.example'], false];
        yield 'sin URL amigables' => [['PS_REWRITING_SETTINGS' => '0'], false];
    }

    /**
     * @dataProvider legacyUcp
     * @param array<string,string> $change
     */
    public function testTheScreenKnowsWhetherTheOldSettingReallyServesUcp(array $change, bool $serving): void
    {
        foreach ($change + ['TRUSTEED_UCP_WELLKNOWN_ENABLED' => '1'] + self::READY as $name => $stored) {
            \Configuration::updateValue($name, $stored);
        }

        self::assertSame($serving, AgentDiscoveryRoutes::legacyUcpServing());
    }

    /** Las tres salidas (rutas, `<link>`, front controller) pasan por la misma puerta. */
    public function testModuleIsWired(): void
    {
        $root = dirname(__DIR__, 2);
        $module = (string) file_get_contents($root . '/trusteed.php');
        self::assertSame(2, substr_count($module, 'AgentDiscoveryRoutes::isOn()'));
        self::assertStringContainsString('AgentDiscoveryRoutes::isOn($shopId)', (string) file_get_contents($root . '/controllers/front/agentdiscovery.php'));
        foreach (['submitTrusteedDiscovery', 'AgentSurfaceFlags::saveDiscovery(Tools::getValue(', 'AgentDiscoveryRoutes::missing()', 'displayWarning(', 'AgentDiscoveryRoutes::legacyUcpServing()'] as $piece) {
            self::assertStringContainsString($piece, $module);
        }
    }
}
