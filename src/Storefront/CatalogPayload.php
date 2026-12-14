<?php

declare(strict_types=1);

namespace Trusteed\Storefront;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Lista blanca de un producto para las tools de lectura: sin descripciones (no se
 * repite HTML del comerciante), sin coste y sin stock exacto.
 */
final class CatalogPayload
{
    /**
     * @param array<string,mixed> $raw
     * @return array<string,mixed>
     */
    public static function product(array $raw, bool $withVariants = false): array
    {
        $out = [
            'id'        => (int) ($raw['id'] ?? 0),
            'name'      => (string) ($raw['name'] ?? ''),
            'url'       => (string) ($raw['url'] ?? ''),
            'price'     => self::price($raw),
            'currency'  => (string) ($raw['currency'] ?? ''),
            'available' => (bool) ($raw['available'] ?? false),
            'image_url' => isset($raw['image_url']) ? (string) $raw['image_url'] : null,
        ];
        if ($withVariants) {
            $out['variants'] = array_map(static fn (array $v): array => [
                'id'        => (int) ($v['id'] ?? 0),
                'name'      => (string) ($v['name'] ?? ''),
                'price'     => self::price($v),
                'available' => (bool) ($v['available'] ?? false),
            ], array_values($raw['variants'] ?? []));
        }

        return $out;
    }

    /** null = la tienda no enseña precios. */
    private static function price(array $raw): ?float
    {
        return isset($raw['price']) ? (float) $raw['price'] : null;
    }
}
