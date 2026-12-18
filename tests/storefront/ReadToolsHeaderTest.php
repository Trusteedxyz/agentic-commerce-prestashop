<?php

declare(strict_types=1);

namespace Trusteed\Tests\Storefront;

use PHPUnit\Framework\TestCase;
use Trusteed\Storefront\ReadToolsHeader;

/** Configuración y script de las tools de lectura en `displayHeader`. */
final class ReadToolsHeaderTest extends TestCase
{
    private const ENDPOINT = 'https://s/index.php?fc=module&module=trusteed&controller=webmcpcatalog';

    /** @return array<string,mixed> */
    private static function config(string $html): array
    {
        self::assertSame(1, preg_match('#<script>window\.__trusteedStorefrontTools=(.*?);</script>#s', $html, $m));

        return json_decode($m[1], true, 8, JSON_THROW_ON_ERROR);
    }

    public function testNothingWhenOffOrOnOtherPages(): void
    {
        self::assertSame('', ReadToolsHeader::headerHtml(false, 'index', 0, self::ENDPOINT, '/x.js'));
        foreach (['order', 'cms', ''] as $page) {
            self::assertSame('', ReadToolsHeader::headerHtml(true, $page, 3, self::ENDPOINT, '/x.js'), $page);
        }
    }

    public function testCategoryPageGetsTheToolsWithoutProductId(): void
    {
        $html = ReadToolsHeader::headerHtml(true, 'category', 3, self::ENDPOINT, '/x.js');
        self::assertSame(['endpoint' => self::ENDPOINT, 'platform' => 'prestashop'], self::config($html));
    }

    public function testWaitForBridgeOnlyWhenAsked(): void
    {
        self::assertArrayNotHasKey('waitForBridge', self::config(ReadToolsHeader::headerHtml(true, 'index', 0, self::ENDPOINT, '/x.js')));
        self::assertTrue(self::config(ReadToolsHeader::headerHtml(true, 'index', 0, self::ENDPOINT, '/x.js', true))['waitForBridge']);
    }

    public function testProductIdOnlyOnTheProductPage(): void
    {
        $product = ReadToolsHeader::headerHtml(true, 'product', 3, self::ENDPOINT, '/x.js?a="');
        self::assertSame(['endpoint' => self::ENDPOINT, 'platform' => 'prestashop', 'productId' => 3], self::config($product));
        self::assertStringEndsWith('<script src="/x.js?a=&quot;" defer></script>', $product);
        self::assertArrayNotHasKey('productId', self::config(ReadToolsHeader::headerHtml(true, 'index', 3, self::ENDPOINT, '/x.js')));
        self::assertArrayNotHasKey('productId', self::config(ReadToolsHeader::headerHtml(true, 'product', 0, self::ENDPOINT, '/x.js')));
    }

    public function testAnEndpointCannotCloseTheScript(): void
    {
        $html = ReadToolsHeader::headerHtml(true, 'index', 0, 'https://s/</script><img src=x>', '/x.js');
        self::assertStringContainsString('</script>', $html);
        self::assertSame(2, substr_count($html, '</script>'));
    }
}
