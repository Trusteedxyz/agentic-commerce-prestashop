<?php

declare(strict_types=1);

namespace Trusteed\Discovery;

use Trusteed\Storage\FileCache;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Rutas bonitas, `<link>` y banderas del descubrimiento en el dominio de la tienda.
 *
 * `TRUSTEED_AGENT_DISCOVERY_ENABLED` abre los cuatro documentos y el `<link>`;
 * la bandera antigua `TRUSTEED_UCP_WELLKNOWN_ENABLED` sólo `/.well-known/ucp`.
 * Sin slug válido no hay nada.
 */
final class AgentDiscoveryRoutes
{
    public const OPTION_ENABLED = 'TRUSTEED_AGENT_DISCOVERY_ENABLED';
    public const OPTION_SLUG    = 'TRUSTEED_STORE_SLUG';

    /** `doc` del front controller => ruta en la tienda (lista cerrada). */
    private const DOCS = [
        'ucp'              => '/.well-known/ucp',
        'ucp-capabilities' => '/.well-known/ucp-capabilities.json',
        'agent-card'       => '/.well-known/agent-card.json',
        'llms'             => '/llms.txt',
    ];

    /** @return list<string> requisitos sin cumplir para publicar: `slug`, `api_base`, `friendly_urls` */
    public static function missing(int $shopId = 0): array
    {
        $api = trim(self::config('TRUSTEED_API_BASE', $shopId));

        return array_keys(array_filter([
            'slug'          => !WellKnownMirror::isSlug(self::config(self::OPTION_SLUG, $shopId)),
            'api_base'      => $api === '' || WellKnownMirror::apiBase($api) === '',
            'friendly_urls' => self::config('PS_REWRITING_SETTINGS', $shopId) !== '1',
        ]));
    }

    /** Interruptor encendido Y con todo lo necesario: rutas, `<link>` y documentos pasan por aquí. */
    public static function isOn(int $shopId = 0): bool
    {
        return self::config(self::OPTION_ENABLED, $shopId) === '1' && self::missing($shopId) === [];
    }

    /** ¿Sirve HOY `/.well-known/ucp` por el ajuste antiguo? Ese camino no exige URL de API (usa la de defecto). */
    public static function legacyUcpServing(int $shopId = 0): bool
    {
        return UcpWellknownResolver::isEnabled($shopId)
            && UcpWellknownResolver::targetUrl($shopId) !== ''
            && self::config('PS_REWRITING_SETTINGS', $shopId) === '1';
    }

    private static function config(string $key, int $shopId): string
    {
        return (string) \Configuration::get($key, null, null, $shopId > 0 ? $shopId : null);
    }

    /** @return array<string,array<string,mixed>> para `hookModuleRoutes` */
    public static function routes(bool $discoveryOn, bool $ucpOn, string $slug): array
    {
        $routes = [];
        foreach (self::DOCS as $doc => $path) {
            if (!self::allowed($doc, $discoveryOn, $ucpOn) || !WellKnownMirror::isSlug($slug)) {
                continue;
            }
            $routes['module-trusteed-agentdiscovery-' . $doc] = [
                'controller' => 'agentdiscovery',
                'rule'       => ltrim($path, '/'),
                'keywords'   => [],
                'params'     => ['fc' => 'module', 'module' => 'trusteed', 'doc' => $doc],
            ];
        }

        return $routes;
    }

    public static function headLink(bool $discoveryOn, string $slug, string $apiBase, string $shopUrl): string
    {
        if (!$discoveryOn || !WellKnownMirror::isSlug($slug) || WellKnownMirror::apiBase($apiBase) === '') {
            return '';
        }

        return '<link rel="alternate" type="text/plain" title="llms.txt" href="'
            . htmlspecialchars(rtrim($shopUrl, '/') . '/llms.txt', ENT_QUOTES, 'UTF-8') . '">';
    }

    /**
     * @param callable|null $http ver {@see WellKnownMirror::respond()}
     * @return array{0:int, 1:array<string,string>, 2:string}
     */
    public static function respond(
        string $doc,
        string $method,
        bool $discoveryOn,
        bool $ucpOn,
        string $apiBase,
        string $slug,
        string $siteName,
        FileCache $cache,
        ?callable $http = null,
        bool $webmcpOn = false
    ): array {
        if (!isset(self::DOCS[$doc]) || !self::allowed($doc, $discoveryOn, $ucpOn)) {
            return WellKnownMirror::notFound();
        }
        if ($doc !== 'llms') {
            return WellKnownMirror::respond($method, self::DOCS[$doc], $apiBase, $slug, $cache, $http);
        }

        $base = WellKnownMirror::apiBase($apiBase);
        if ($base === '' || !WellKnownMirror::isSlug($slug)) {
            return WellKnownMirror::notFound();
        }
        if ($method !== 'GET' && $method !== 'HEAD') {
            return [405, ['Allow' => 'GET, HEAD', 'Cache-Control' => 'no-store'], ''];
        }

        return [200, [
            'Content-Type'           => 'text/plain; charset=utf-8',
            'X-Robots-Tag'           => 'noindex',
            'X-Content-Type-Options' => 'nosniff',
        ], LlmsTxt::build($siteName, LlmsTxt::resolveEndpoint($slug, '', $base), $webmcpOn)];
    }

    private static function allowed(string $doc, bool $discoveryOn, bool $ucpOn): bool
    {
        return $discoveryOn || ($ucpOn && $doc === 'ucp');
    }
}
