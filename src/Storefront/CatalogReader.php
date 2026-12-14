<?php

declare(strict_types=1);

namespace Trusteed\Storefront;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Lee de PrestaShop con la misma visibilidad que el front: activo, `visibility`,
 * asociado a la tienda, acceso por grupo y sin precios cuando la tienda los oculta.
 */
final class CatalogReader
{
    private const MAX_VARIANTS = 100;

    /**
     * @param object $context      `\Context` de la petición.
     * @param bool   $pricesHidden `Configuration::isCatalogMode()` (modo catálogo o grupo sin precios).
     */
    public function __construct(
        private readonly object $context,
        private readonly bool $pricesHidden,
    ) {
    }

    /** @return list<array<string,mixed>> */
    public function search(string $query, int $limit): array
    {
        $found = \Search::find((int) $this->context->language->id, $query, 1, $limit, 'position', 'desc', false, true, $this->context);
        $rows  = is_array($found) && is_array($found['result'] ?? null) ? $found['result'] : [];

        $out = [];
        foreach ($rows as $row) {
            $id      = (int) ($row['id_product'] ?? 0);
            $product = $this->load($id, ['both', 'search']);
            if ($product !== null) {
                $out[] = $this->raw($id, $product, 0);
            }
        }

        return $out;
    }

    /** @return array<string,mixed>|null null = no visible, o la combinación no es de este producto. */
    public function product(int $id, int $ipa): ?array
    {
        $product = $this->load($id, ['both', 'catalog', 'search']);
        if ($product === null) {
            return null;
        }
        $names = [];
        foreach ($product->getAttributeCombinations((int) $this->context->language->id) as $row) {
            $names[(int) $row['id_product_attribute']][] = $row['group_name'] . ': ' . $row['attribute_name'];
        }
        if ($ipa > 0 && !isset($names[$ipa])) {
            return null;
        }

        $variants = [];
        // shortcut: tope de 100 combinaciones (un precio y un stock por cada una); paginar si hace falta.
        foreach (array_slice($names, 0, self::MAX_VARIANTS, true) as $variantId => $parts) {
            $variants[] = [
                'id'        => $variantId,
                'name'      => implode(', ', $parts),
                'price'     => $this->price($id, $product, $variantId),
                'available' => $this->available($id, $product, $variantId),
            ];
        }

        return $this->raw($id, $product, $ipa) + ['variants' => $variants];
    }

    /** @param list<string> $visibility */
    private function load(int $id, array $visibility): ?object
    {
        $shopId  = (int) $this->context->shop->id;
        $product = new \Product($id, false, (int) $this->context->language->id, $shopId);
        if (
            !\Validate::isLoadedObject($product)
            || !$product->active
            || !in_array($product->visibility, $visibility, true)
            || !$product->isAssociatedToShop($shopId)
            || !\Product::checkAccessStatic($id, (int) ($this->context->customer->id ?? 0))
        ) {
            return null;
        }

        return $product;
    }

    /** @return array<string,mixed> */
    private function raw(int $id, object $product, int $ipa): array
    {
        $cover = \Product::getCover($id, $this->context);

        return [
            'id'        => $id,
            'name'      => (string) $product->name,
            'url'       => (string) $this->context->link->getProductLink($product),
            'price'     => $this->price($id, $product, $ipa),
            'currency'  => (string) $this->context->currency->iso_code,
            'available' => $this->available($id, $product, $ipa),
            'image_url' => empty($cover['id_image']) ? null : (string) $this->context->link->getImageLink(
                $product->link_rewrite,
                (int) $cover['id_image'],
                \ImageType::getFormattedName('home')
            ),
        ];
    }

    /** Con impuestos, en la moneda del contexto. `ipa` 0 = combinación por defecto. */
    private function price(int $id, object $product, int $ipa): ?float
    {
        if ($this->pricesHidden || !$product->show_price) {
            return null;
        }

        return round((float) \Product::getPriceStatic($id, true, $ipa > 0 ? $ipa : null, 6), (int) ($this->context->currency->precision ?? 2));
    }

    private function available(int $id, object $product, int $ipa): bool
    {
        if ($this->pricesHidden || !$product->available_for_order) {
            return false;
        }

        return \Product::getQuantity($id, $ipa > 0 ? $ipa : null) > 0
            || (bool) \Product::isAvailableWhenOutOfStock(\StockAvailable::outOfStock($id, (int) $this->context->shop->id));
    }
}
