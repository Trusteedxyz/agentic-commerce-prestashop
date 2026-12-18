<?php

declare(strict_types=1);

namespace Trusteed\Tests\Storefront;

use PHPUnit\Framework\TestCase;
use Trusteed\Storefront\BridgeHeader;

/** Loader del puente WebMCP de la CDN en `displayHeader`: bandera, slug, SRI y versión fijada. */
final class BridgeHeaderTest extends TestCase
{
    public function testNothingWhenFlagOffOrNotExactlyOne(): void
    {
        self::assertSame('', BridgeHeader::headerHtml(false, true, 'demo-store'));
        self::assertFalse(BridgeHeader::isOn(false));
        self::assertFalse(BridgeHeader::isOn(''));
        self::assertFalse(BridgeHeader::isOn('0'));
        self::assertFalse(BridgeHeader::isOn('true'));
        self::assertFalse(BridgeHeader::isOn(' 1'));
        self::assertTrue(BridgeHeader::isOn('1'));
    }

    public function testNothingWithoutValidSlug(): void
    {
        foreach (['', 'Bad Slug', 'x"><script>alert(1)</script>', '-lead', str_repeat('a', 200)] as $slug) {
            self::assertSame('', BridgeHeader::headerHtml(true, true, $slug), $slug);
        }
    }

    public function testNothingOutsideTheStorefront(): void
    {
        self::assertSame('', BridgeHeader::headerHtml(true, false, 'demo-store'));
    }

    public function testScriptCarriesSriCrossoriginPinnedVersionAndStore(): void
    {
        $html = BridgeHeader::headerHtml(true, true, 'demo-store');
        self::assertSame(1, preg_match('#^<script ([^>]*)></script>$#', $html, $m), $html);
        preg_match_all('#([a-z-]+)="([^"]*)"#', $m[1], $pairs, PREG_SET_ORDER);
        $attrs = array_column($pairs, 2, 1);

        self::assertSame(
            'https://trusteed.xyz/cdn/webmcp-bridge-prestashop@0.3.6/webmcp-bridge-prestashop.iife.min.js',
            $attrs['src']
        );
        self::assertSame('sha384-nTiOA82juFeoExdF0/DDnSFiaIE9h3c0zN3Uef+yGGQ2Mg3hU2gzHHI+ibzLGPiF', $attrs['integrity']);
        self::assertSame('anonymous', $attrs['crossorigin']);
        self::assertSame('demo-store', $attrs['data-store']);
        self::assertSame('prestashop', $attrs['data-platform']);
        self::assertStringContainsString(' defer', $html);
    }

    public function testPinnedHashIsTheOneInIntegrityJsonForThePinnedPath(): void
    {
        $manifest = dirname(__DIR__, 4) . '/packages/webmcp-bridge/integrity.json';
        if (!is_file($manifest)) {
            self::markTestSkipped('Módulo fuera del monorepo: no hay integrity.json con el que comparar.');
        }
        // La versión fijada puede ir por detrás de BRIDGE_VERSION: solo importa que su hash sea el de SU ruta.
        $bundles = json_decode((string) file_get_contents($manifest), true, 8, JSON_THROW_ON_ERROR)['bundles'];
        $key = 'webmcp-bridge-prestashop@' . BridgeHeader::VERSION . '/webmcp-bridge-prestashop.iife.min.js';
        self::assertSame($bundles[$key] ?? null, BridgeHeader::INTEGRITY, 'integrity.json no tiene este hash para ' . $key);
    }

    public function testFlagIsOffByDefaultAndWiredIntoDisplayHeader(): void
    {
        self::assertSame('0', \Trusteed\Service\AgentSurfaceFlags::DEFAULTS[BridgeHeader::CONFIG]);
        self::assertSame('TRUSTEED_WEBMCP_BRIDGE_ENABLED', BridgeHeader::CONFIG);

        $module = (string) file_get_contents(dirname(__DIR__, 2) . '/trusteed.php');
        foreach (['BridgeHeader::headerHtml(', 'Configuration::get(\\Trusteed\\Storefront\\BridgeHeader::CONFIG)', 'instanceof \\FrontController'] as $piece) {
            self::assertStringContainsString($piece, $module, $piece);
        }
    }

    public function testNetworkToolsAttributeIsAbsentByDefault(): void
    {
        $html = BridgeHeader::headerHtml(true, true, 'demo-store');
        self::assertStringNotContainsString('data-network-tools', $html);
        self::assertSame($html, BridgeHeader::headerHtml(true, true, 'demo-store', false));
    }

    public function testNetworkToolsAttributeIsExactlyTrueAndOnlyOnceAndDoesNotTouchTheRest(): void
    {
        $off = BridgeHeader::headerHtml(true, true, 'demo-store');
        $on  = BridgeHeader::headerHtml(true, true, 'demo-store', true);

        self::assertSame(1, substr_count($on, 'data-network-tools'));
        self::assertSame(1, substr_count($on, ' data-network-tools="true"'));
        // El atributo es lo único que cambia: src, integrity (SRI), crossorigin, store y platform quedan igual.
        self::assertSame($off, str_replace(' data-network-tools="true"', '', $on));
        self::assertStringContainsString('integrity="' . BridgeHeader::INTEGRITY . '"', $on);
    }

    public function testNetworkToolsNeverEmitsWithoutTheBridge(): void
    {
        self::assertSame('', BridgeHeader::headerHtml(false, true, 'demo-store', true));
        self::assertSame('', BridgeHeader::headerHtml(true, false, 'demo-store', true));
        self::assertSame('', BridgeHeader::headerHtml(true, true, 'Bad Slug', true));
    }

    public function testNetworkToolsConfigIsOnlyTheStrictStringOne(): void
    {
        self::assertSame('TRUSTEED_WEBMCP_NETWORK_TOOLS', BridgeHeader::NETWORK_CONFIG);
        self::assertTrue(BridgeHeader::isOn('1'));
        foreach ([false, null, '', '0', 'true', 'on', '2', '1 ', ' 1', 1, true] as $value) {
            self::assertFalse(BridgeHeader::isOn($value), var_export($value, true));
        }
    }

    public function testNetworkToolsIsOffByDefaultSavedStrictlyAndDeletedOnUninstall(): void
    {
        $key = BridgeHeader::NETWORK_CONFIG;
        self::assertSame('0', \Trusteed\Service\AgentSurfaceFlags::DEFAULTS[$key]);

        foreach (['1' => '1', 'true' => '0', '2' => '0', '' => '0', '1 ' => '0', ' 1' => '0', 'on' => '0'] as $posted => $stored) {
            \Trusteed\Service\AgentSurfaceFlags::saveNetworkTools((string) $posted);
            self::assertSame($stored, \Configuration::get($key), var_export($posted, true));
        }
        foreach ([null, false, ['1'], 1] as $posted) {
            \Configuration::updateValue($key, '1');
            \Trusteed\Service\AgentSurfaceFlags::saveNetworkTools($posted);
            self::assertSame('0', \Configuration::get($key), var_export($posted, true));
        }

        \Trusteed\Service\AgentSurfaceFlags::delete();
        self::assertFalse(\Configuration::get($key));
    }

    public function testNetworkToolsIsWiredIntoDisplayHeaderAndTheSettingsForm(): void
    {
        $module = (string) file_get_contents(dirname(__DIR__, 2) . '/trusteed.php');
        foreach ([
            'BridgeHeader::isOn(Configuration::get(\\Trusteed\\Storefront\\BridgeHeader::NETWORK_CONFIG))',
            'submitTrusteedNetworkTools',
            'AgentSurfaceFlags::saveNetworkTools(Tools::getValue(',
            "'name'    => 'TRUSTEED_WEBMCP_NETWORK_TOOLS'",
            'Catalog and score for browser agents',
        ] as $piece) {
            self::assertStringContainsString($piece, $module, $piece);
        }
        // El formulario va con el token del back office (HelperForm), igual que el de descubrimiento.
        self::assertGreaterThanOrEqual(1, substr_count($module, "\$helper->token           = Tools::getAdminTokenLite('AdminModules');"));
    }

    public function testBridgeSwitchIsOffByDefaultSavedStrictlyAndNeverWrittenByUpgrades(): void
    {
        $key = BridgeHeader::CONFIG;
        self::assertSame('0', \Trusteed\Service\AgentSurfaceFlags::DEFAULTS[$key]);
        self::assertSame('', BridgeHeader::headerHtml(BridgeHeader::isOn(false), true, 'demo-store'));
        self::assertStringContainsString('<script', BridgeHeader::headerHtml(BridgeHeader::isOn('1'), true, 'demo-store'));

        foreach (['1' => '1', '0' => '0', 'true' => '0', '2' => '0', '' => '0', '1 ' => '0', 'on' => '0'] as $posted => $stored) {
            \Trusteed\Service\AgentSurfaceFlags::saveBridge((string) $posted);
            self::assertSame($stored, \Configuration::get($key), var_export($posted, true));
        }
        foreach ([null, false, ['1'], 1, true] as $posted) {
            \Configuration::updateValue($key, '1');
            \Trusteed\Service\AgentSurfaceFlags::saveBridge($posted);
            self::assertSame('0', \Configuration::get($key), var_export($posted, true));
        }

        // Ningún script de upgrade ni otra ruta escribe '1' en esa clave.
        $root = dirname(__DIR__, 2);
        foreach (glob($root . '/upgrade/*.php') ?: [] as $file) {
            self::assertStringNotContainsString($key, (string) file_get_contents($file), basename($file));
        }
        \Trusteed\Service\AgentSurfaceFlags::delete();
        self::assertFalse(\Configuration::get($key));
    }

    public function testBridgeSwitchIsWiredIntoTheSettingsFormAboveTheNetworkSetting(): void
    {
        $module = (string) file_get_contents(dirname(__DIR__, 2) . '/trusteed.php');
        foreach ([
            'submitTrusteedBridge',
            'AgentSurfaceFlags::saveBridge(Tools::getValue(\'TRUSTEED_WEBMCP_BRIDGE_ENABLED\'), (string) $this->version)',
            "'name'    => 'TRUSTEED_WEBMCP_BRIDGE_ENABLED'",
            'Loads the Trusteed WebMCP bridge on your storefront so AI agents that browse your shop can use its tools. Off by default.',
            'Only has an effect while the WebMCP bridge (setting above) is on.',
            "Requires the WebMCP bridge to be enabled and Trusteed service support for your store; until then agents\' requests to Trusteed will fail.",
        ] as $piece) {
            self::assertStringContainsString($piece, $module, $piece);
        }
        self::assertLessThan(strpos($module, '$networkTools = ['), strpos($module, '$bridge = ['));
        self::assertStringContainsString('[$fieldsForm, $discovery, $bridge, $networkTools]', $module);
    }
}
