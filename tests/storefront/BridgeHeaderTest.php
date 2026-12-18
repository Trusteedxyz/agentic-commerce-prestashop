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
            'https://trusteed.xyz/cdn/webmcp-bridge-prestashop@0.3.5/webmcp-bridge-prestashop.iife.min.js',
            $attrs['src']
        );
        self::assertSame('sha384-/zTVb/4hJGz2fBNTnSGwJW+FcQtImF3JezWnRXZXZy2pDEQiut1HmruU+If6J1Na', $attrs['integrity']);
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
}
