<?php

declare(strict_types=1);

namespace Trusteed\Storefront;

use Trusteed\Discovery\WellKnownMirror;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Loader del puente WebMCP de la CDN (polyfill de `modelContext`) en `displayHeader`.
 * Sólo con `TRUSTEED_WEBMCP_BRIDGE_ENABLED` = '1' exacto, slug válido y en el escaparate.
 *
 * Versión y SRI fijados a mano: viven en `packages/webmcp-bridge/integrity.json` y
 * `apps/dashboard/src/lib/webmcp-bridge-release.ts`; `BridgeHeaderTest` falla si derivan.
 * Subir el puente = cambiar las dos constantes y publicar un módulo nuevo.
 */
final class BridgeHeader
{
    public const CONFIG    = 'TRUSTEED_WEBMCP_BRIDGE_ENABLED';
    /** Ajuste aparte, apagado por defecto: añade `data-network-tools="true"` al `<script>` (no cambia el JS ni su SRI). */
    public const NETWORK_CONFIG = 'TRUSTEED_WEBMCP_NETWORK_TOOLS';
    public const VERSION   = '0.3.5';
    public const INTEGRITY = 'sha384-/zTVb/4hJGz2fBNTnSGwJW+FcQtImF3JezWnRXZXZy2pDEQiut1HmruU+If6J1Na';

    private const URL = 'https://trusteed.xyz/cdn/webmcp-bridge-prestashop@%1$s/webmcp-bridge-prestashop.iife.min.js';

    /** @param mixed $value valor de Configuration::get() (false si no existe) */
    public static function isOn($value): bool
    {
        return $value === '1';
    }

    public static function headerHtml(bool $on, bool $isFront, string $slug, bool $network = false): string
    {
        if (!$on || !$isFront || !WellKnownMirror::isSlug($slug)) {
            return '';
        }

        return '<script src="' . htmlspecialchars(sprintf(self::URL, self::VERSION), ENT_QUOTES, 'UTF-8') . '"'
            . ' integrity="' . self::INTEGRITY . '" crossorigin="anonymous"'
            . ' data-store="' . htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') . '"'
            . ' data-platform="prestashop"' . ($network ? ' data-network-tools="true"' : '') . ' defer></script>';
    }
}
