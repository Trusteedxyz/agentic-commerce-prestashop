<?php

declare(strict_types=1);

namespace Trusteed\Discovery;

use Trusteed\Enforcement\BoundedHttpGet;
use Trusteed\Service\ApiBaseAllowlist;
use Trusteed\Storage\FileCache;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Copia, en el dominio de la tienda, de los documentos de descubrimiento que la
 * API de Trusteed genera PARA ESA TIENDA. Se sirven sin redirección. Puerto de
 * `Trusteed_Well_Known_Mirror` (WooCommerce).
 *
 * El origen sale de la configuración (base de la API en la lista blanca + slug),
 * nunca de la petición.
 */
final class WellKnownMirror
{
    /** Ruta en la tienda => ruta en la API (`%s` = slug). */
    public const DOCUMENTS = [
        '/.well-known/ucp'                   => '/.well-known/ucp?store=%s',
        '/.well-known/ucp-capabilities.json' => '/.well-known/ucp-capabilities.json?store=%s',
        '/.well-known/agent-card.json'       => '/%s/.well-known/agent-card.json',
    ];

    public const DEFAULT_API_BASE = 'https://api.trusteed.xyz';
    public const SLUG_PATTERN     = '/^[a-z0-9][a-z0-9_-]{0,99}$/D';

    public const TTL_OK    = 300;
    public const TTL_ERROR = 60;
    public const MAX_BYTES = 262144;

    /** Firma del cuerpo que la API manda en cabeceras; el cuerpo se copia byte a byte. */
    public const SIGNATURE_HEADERS = ['X-JWS-Signature', 'X-JWS-Kid', 'X-JWS-Signed-At', 'X-Manifest-Hash'];

    /** Base de la API sin barra final, o '' si no es un destino admitido. */
    public static function apiBase(string $configured): string
    {
        $base  = rtrim(trim($configured), '/');
        $base  = $base === '' ? self::DEFAULT_API_BASE : $base;
        $parts = parse_url($base);
        // userinfo, query y fragmento fuera: parse_url y cURL no siempre leen el mismo host.
        if (!is_array($parts) || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
            return '';
        }

        // Sólo HTTPS: lo copiado se publica en el dominio de la tienda.
        return ApiBaseAllowlist::isAllowedForSecrets($base) ? $base : '';
    }

    public static function isSlug(string $slug): bool
    {
        return preg_match(self::SLUG_PATTERN, $slug) === 1;
    }

    /** URL de origen del documento, o '' si la ruta no es nuestra, o faltan slug o base admitida. */
    public static function sourceUrl(string $path, string $apiBase, string $slug): string
    {
        $base = self::apiBase($apiBase);
        if (!isset(self::DOCUMENTS[$path]) || $base === '' || !self::isSlug($slug)) {
            return '';
        }

        return $base . sprintf(self::DOCUMENTS[$path], $slug);
    }

    /**
     * Respuesta completa para una ruta de la tienda, sin `header()` ni `exit`.
     *
     * @param callable|null $http fn(string $url): array{code:int, body:string, headers?:array<string,string>}
     * @return array{0:int, 1:array<string,string>, 2:string} estado, cabeceras, cuerpo
     */
    public static function respond(string $method, string $path, string $apiBase, string $slug, FileCache $cache, ?callable $http = null): array
    {
        $url = self::sourceUrl($path, $apiBase, $slug);
        if ($url === '') {
            return self::notFound();
        }
        if ($method === 'OPTIONS') {
            return [204, [
                'Cache-Control'                => 'public, max-age=' . self::TTL_OK,
                'Access-Control-Allow-Origin'  => '*',
                'Access-Control-Allow-Methods' => 'GET, OPTIONS',
                'Access-Control-Allow-Headers' => '*',
            ], ''];
        }
        if ($method !== 'GET' && $method !== 'HEAD') {
            return [405, ['Allow' => 'GET, HEAD, OPTIONS', 'Cache-Control' => 'no-store'], ''];
        }

        $document = self::document($url, $cache, $http);
        $headers  = [
            'Content-Type'                  => 'application/json; charset=utf-8',
            'Cache-Control'                 => 'public, max-age=' . ($document['status'] === 200 ? self::TTL_OK : self::TTL_ERROR),
            'Access-Control-Allow-Origin'   => '*',
            'Access-Control-Expose-Headers' => implode(', ', self::SIGNATURE_HEADERS),
            'X-Content-Type-Options'        => 'nosniff',
        ];

        return [$document['status'], $headers + $document['headers'], $document['body']];
    }

    /** @return array{0:int, 1:array<string,string>, 2:string} */
    public static function notFound(): array
    {
        return [404, ['Content-Type' => 'application/json; charset=utf-8', 'Cache-Control' => 'no-store', 'X-Content-Type-Options' => 'nosniff'], '{"error":"not_found"}'];
    }

    /** @return array{status:int, body:string, headers:array<string,string>} */
    /** @return array{code:int, body:string, headers?:array<string,string>} */
    public static function fetch(string $url): array
    {
        return BoundedHttpGet::fetch($url, ['Accept' => 'application/json'], 5, self::MAX_BYTES, self::SIGNATURE_HEADERS);
    }

    private static function document(string $url, FileCache $cache, ?callable $http): array
    {
        $key    = md5($url);
        $cached = $cache->get($key);
        if (is_array($cached) && isset($cached['status'], $cached['body'], $cached['headers'])) {
            return $cached;
        }

        $response = $http !== null ? $http($url) : self::fetch($url);
        $code = (int) ($response['code'] ?? 0);
        $body = (string) ($response['body'] ?? '');

        if ($code === 200 && is_array(json_decode($body, true))) {
            $headers = [];
            foreach (self::SIGNATURE_HEADERS as $name) {
                $value = (string) ($response['headers'][$name] ?? '');
                if ($value !== '') {
                    $headers[$name] = str_replace(["\r", "\n"], '', $value);
                }
            }
            $document = ['status' => 200, 'body' => $body, 'headers' => $headers];
        } else {
            // Nada del error de origen llega al visitante: 404 si no existe, 503 en lo demás.
            $document = [
                'status'  => $code === 404 ? 404 : 503,
                'body'    => $code === 404 ? '{"error":"not_found"}' : '{"error":"unavailable"}',
                'headers' => [],
            ];
        }

        $cache->set($key, $document, $document['status'] === 200 ? self::TTL_OK : self::TTL_ERROR);

        return $document;
    }
}
