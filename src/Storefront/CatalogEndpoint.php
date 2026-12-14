<?php

declare(strict_types=1);

namespace Trusteed\Storefront;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Decisión de `webmcpcatalog`: bandera, método, límite por IP y validación de la
 * entrada. Sólo lectura. Sin `header()` ni `exit`.
 */
final class CatalogEndpoint
{
    private const DEFAULT_LIMIT = 10;

    /**
     * @param array<mixed> $query
     * @param \Closure(string,int):list<array<string,mixed>> $search
     * @param \Closure(int,int):?array<string,mixed> $product
     * @return array{0:int, 1:array<string,string>, 2:array<string,mixed>}
     */
    public static function handle(
        bool $enabled,
        string $method,
        string $ip,
        array $query,
        RateLimit $limit,
        \Closure $search,
        \Closure $product,
        int $now
    ): array {
        if (!$enabled) {
            return self::reply(404, ['error' => 'not_found']);
        }
        if ($method !== 'GET') {
            return self::reply(405, ['error' => 'method_not_allowed'], ['Allow' => 'GET']);
        }
        if (!$limit->allow($ip, $now)) {
            return self::reply(429, ['error' => 'rate_limited'], ['Retry-After' => (string) (60 - $now % 60)]);
        }

        $action = $query['action'] ?? null;
        if ($action === 'search') {
            $q    = is_string($query['q'] ?? null) ? trim($query['q']) : '';
            $size = self::int($query['limit'] ?? self::DEFAULT_LIMIT, 1, 20);
            // preg_match devuelve false con UTF-8 inválido: también se rechaza.
            if ($q === '' || preg_match('/^[^\x00-\x1F\x7F]{1,100}$/Du', $q) !== 1 || $size === null) {
                return self::reply(400, ['error' => 'invalid_request']);
            }

            return self::reply(200, ['products' => array_map(
                static fn (array $raw): array => CatalogPayload::product($raw),
                $search($q, $size)
            )]);
        }
        if ($action === 'product') {
            $id  = self::int($query['id'] ?? null, 1, 4294967295);
            $ipa = self::int($query['ipa'] ?? 0, 0, 4294967295);
            if ($id === null || $ipa === null) {
                return self::reply(400, ['error' => 'invalid_request']);
            }
            $raw = $product($id, $ipa);

            return $raw === null
                ? self::reply(404, ['error' => 'not_found'])
                : self::reply(200, ['product' => CatalogPayload::product($raw, true)]);
        }

        return self::reply(400, ['error' => 'invalid_request']);
    }

    private static function int(mixed $value, int $min, int $max): ?int
    {
        $int = is_string($value) || is_int($value)
            ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]])
            : false;

        return $int === false ? null : $int;
    }

    /**
     * @param array<string,mixed> $body
     * @param array<string,string> $extra
     * @return array{0:int, 1:array<string,string>, 2:array<string,mixed>}
     */
    public static function reply(int $status, array $body, array $extra = []): array
    {
        return [$status, [
            'Content-Type'           => 'application/json; charset=utf-8',
            'Cache-Control'          => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ] + $extra, $body];
    }
}
