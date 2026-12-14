<?php

declare(strict_types=1);

namespace Trusteed\Discovery;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Trusteed — gate y URL central del relevo `/.well-known/ucp` (ADR-077).
 *
 * La tienda nunca construye ni edita el manifiesto: relaya el cuerpo que genera
 * la API, desde su propio origen. La copia la hace {@see WellKnownMirror}; la
 * API identifica la tienda por SLUG (no por el id de comerciante).
 */
class UcpWellknownResolver
{
    public const OPTION_ENABLED  = 'TRUSTEED_UCP_WELLKNOWN_ENABLED';
    public const OPTION_API_BASE = 'TRUSTEED_API_BASE';

    /**
     * Opt-in, apagado por defecto: sólo '1' o 'true' lo encienden.
     */
    public static function isEnabled(int $shopId = 0): bool
    {
        $v = self::getConfig(self::OPTION_ENABLED, $shopId);

        return $v === '1' || $v === 'true';
    }

    /** URL central por tienda, o '' (→ 404) sin slug o con una base de API no admitida. */
    public static function targetUrl(int $shopId = 0): string
    {
        return WellKnownMirror::sourceUrl(
            '/.well-known/ucp',
            self::getConfig(self::OPTION_API_BASE, $shopId),
            self::getConfig(AgentDiscoveryRoutes::OPTION_SLUG, $shopId)
        );
    }

    private static function getConfig(string $key, int $shopId): string
    {
        return (string) \Configuration::get($key, null, null, $shopId > 0 ? $shopId : null);
    }
}
