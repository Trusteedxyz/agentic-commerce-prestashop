<?php

/** Stubs mínimos de PS para CatalogReader. Sólo se cargan en procesos aislados. */

declare(strict_types=1);

final class Product
{
    /** @var array<int,array<string,mixed>> */
    public static array $rows = [];
    /** @var list<int> */
    public static array $denied = [];
    public static int $quantity = 5;
    public static bool $outOfStockAllowed = false;

    public ?int $id = null;
    public bool $active = false;
    public string $visibility = 'none';
    public bool $associated = true;
    public string $name = '';
    public string $link_rewrite = 'x';
    public bool $show_price = true;
    public bool $available_for_order = true;
    /** @var list<array<string,mixed>> */
    public array $combinations = [];

    public function __construct(int $id, bool $full = false, ?int $idLang = null, ?int $idShop = null)
    {
        if (!isset(self::$rows[$id])) {
            return;
        }
        $this->id = $id;
        foreach (self::$rows[$id] as $key => $value) {
            $this->$key = $value;
        }
    }

    public function isAssociatedToShop(int $idShop): bool
    {
        return $this->associated;
    }

    /** @return list<array<string,mixed>> */
    public function getAttributeCombinations(int $idLang): array
    {
        return $this->combinations;
    }

    public static function checkAccessStatic(int $id, int $idCustomer): bool
    {
        return !in_array($id, self::$denied, true);
    }

    public static function getPriceStatic(int $id, bool $tax, ?int $ipa, int $decimals): float
    {
        return $ipa === null ? 10.004 : 10.0 + $ipa;
    }

    public static function getQuantity(int $id, ?int $ipa): int
    {
        return self::$quantity;
    }

    public static function isAvailableWhenOutOfStock(int $outOfStock): bool
    {
        return self::$outOfStockAllowed;
    }

    /** @return array<string,int> */
    public static function getCover(int $id, object $context): array
    {
        return ['id_image' => 4];
    }
}

final class Search
{
    /** @var list<int> */
    public static array $ids = [];
    /** @var array<int,mixed> */
    public static array $lastArgs = [];

    /** @return array<string,mixed> */
    public static function find(...$args): array
    {
        self::$lastArgs = $args;

        return ['total' => count(self::$ids), 'result' => self::$ids === [] ? false : array_map(static fn (int $i): array => ['id_product' => $i], self::$ids)];
    }
}

final class Validate
{
    public static function isLoadedObject(object $object): bool
    {
        return $object->id !== null;
    }
}

final class StockAvailable
{
    public static function outOfStock(int $id, int $idShop): int
    {
        return 0;
    }
}

final class ImageType
{
    public static function getFormattedName(string $name): string
    {
        return $name . '_default';
    }
}
