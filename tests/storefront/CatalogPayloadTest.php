<?php

declare(strict_types=1);

namespace Trusteed\Tests\Storefront;

use PHPUnit\Framework\TestCase;
use Trusteed\Storefront\CatalogPayload;

/** Lista blanca de lo que sale a un agente: nada más que estos campos. */
final class CatalogPayloadTest extends TestCase
{
    private const EVERYTHING = [
        'id' => '7', 'name' => 'Taza', 'url' => 'https://s/7-taza.html', 'price' => 12.5, 'currency' => 'EUR',
        'available' => 1, 'image_url' => 'https://s/img.jpg',
        'description' => '<script>x</script>', 'description_short' => 'd', 'wholesale_price' => 3, 'quantity' => 41,
        'variants' => [['id' => '9', 'name' => 'Color: Rojo', 'price' => 13, 'available' => 0, 'quantity' => 41, 'wholesale_price' => 3]],
    ];

    private const PUBLIC_FIELDS = [
        'id' => 7, 'name' => 'Taza', 'url' => 'https://s/7-taza.html', 'price' => 12.5, 'currency' => 'EUR',
        'available' => true, 'image_url' => 'https://s/img.jpg',
    ];

    public function testSearchResultHasNoDescriptionCostStockNorVariants(): void
    {
        self::assertSame(self::PUBLIC_FIELDS, CatalogPayload::product(self::EVERYTHING));
    }

    public function testDetailAddsWhitelistedVariants(): void
    {
        self::assertSame(
            self::PUBLIC_FIELDS + ['variants' => [['id' => 9, 'name' => 'Color: Rojo', 'price' => 13.0, 'available' => false]]],
            CatalogPayload::product(self::EVERYTHING, true)
        );
    }

    public function testHiddenPriceAndMissingImageStayNull(): void
    {
        $out = CatalogPayload::product(['price' => null, 'image_url' => null] + self::EVERYTHING);
        self::assertNull($out['price']);
        self::assertNull($out['image_url']);
    }
}
