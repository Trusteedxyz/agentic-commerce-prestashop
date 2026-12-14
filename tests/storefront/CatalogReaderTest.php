<?php

declare(strict_types=1);

namespace Trusteed\Tests\Storefront;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use Trusteed\Storefront\CatalogReader;

/** Qué productos puede ver un agente y con qué precio. */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class CatalogReaderTest extends TestCase
{
    protected function setUp(): void
    {
        require_once __DIR__ . '/psStubs.php';
        $visible = ['active' => true, 'visibility' => 'both', 'name' => 'Taza'];
        \Product::$rows = [
            1 => $visible,
            2 => ['active' => false] + $visible,
            3 => ['visibility' => 'none'] + $visible,
            4 => ['visibility' => 'catalog'] + $visible,
            5 => ['associated' => false] + $visible,
            6 => $visible, // sin acceso por grupo
            7 => ['visibility' => 'search'] + $visible,
            8 => ['show_price' => false] + $visible,
            9 => $visible + ['combinations' => [
                ['id_product_attribute' => 21, 'group_name' => 'Talla', 'attribute_name' => 'M'],
                ['id_product_attribute' => 21, 'group_name' => 'Color', 'attribute_name' => 'Rojo'],
                ['id_product_attribute' => 22, 'group_name' => 'Talla', 'attribute_name' => 'L'],
            ]],
        ];
        \Product::$denied = [6];
    }

    private function reader(bool $pricesHidden = false): CatalogReader
    {
        $link = new class {
            public function getProductLink(object $product): string
            {
                return 'https://s/' . $product->id;
            }

            public function getImageLink(string $rewrite, int $idImage, string $type): string
            {
                return "https://s/$idImage-$type/$rewrite.jpg";
            }
        };

        return new CatalogReader((object) [
            'language' => (object) ['id' => 1],
            'shop'     => (object) ['id' => 1],
            'customer' => null,
            'currency' => (object) ['iso_code' => 'EUR', 'precision' => 2],
            'link'     => $link,
        ], $pricesHidden);
    }

    public function testDetailOnlyForVisibleProducts(): void
    {
        foreach ([1, 4, 7] as $id) {
            self::assertNotNull($this->reader()->product($id, 0), "producto $id");
        }
        foreach ([2, 3, 5, 6, 999] as $id) {
            self::assertNull($this->reader()->product($id, 0), "producto $id");
        }
    }

    public function testSearchDropsWhatTheStorefrontSearchWouldNotShow(): void
    {
        \Search::$ids = [1, 2, 3, 4, 5, 6, 7];
        self::assertSame([1, 7], array_column($this->reader()->search('taza', 7), 'id'));
        self::assertSame([1, 'taza', 1, 7, 'position', 'desc', false, true], array_slice(\Search::$lastArgs, 0, 8));
        \Search::$ids = [];
        self::assertSame([], $this->reader()->search('nada', 7));
    }

    public function testPriceImageUrlAndAvailability(): void
    {
        $p = $this->reader()->product(1, 0);
        self::assertSame(
            ['id' => 1, 'name' => 'Taza', 'url' => 'https://s/1', 'price' => 10.0, 'currency' => 'EUR', 'available' => true, 'image_url' => 'https://s/4-home_default/x.jpg', 'variants' => []],
            $p
        );
        \Product::$quantity = 0;
        self::assertFalse($this->reader()->product(1, 0)['available']);
        \Product::$outOfStockAllowed = true;
        self::assertTrue($this->reader()->product(1, 0)['available']);
    }

    public function testHiddenPricesAreNeverSent(): void
    {
        self::assertNull($this->reader()->product(8, 0)['price']);
        $hidden = $this->reader(true)->product(9, 0);
        self::assertNull($hidden['price']);
        self::assertFalse($hidden['available']);
        self::assertSame([null, null], array_column($hidden['variants'], 'price'));
    }

    public function testVariantsAreGroupedAndAForeignOneIsNotFound(): void
    {
        $p = $this->reader()->product(9, 22);
        self::assertSame(32.0, $p['price']);
        self::assertSame(
            [
                ['id' => 21, 'name' => 'Talla: M, Color: Rojo', 'price' => 31.0, 'available' => true],
                ['id' => 22, 'name' => 'Talla: L', 'price' => 32.0, 'available' => true],
            ],
            $p['variants']
        );
        self::assertNull($this->reader()->product(9, 23));
        self::assertNull($this->reader()->product(1, 21));
    }
}
