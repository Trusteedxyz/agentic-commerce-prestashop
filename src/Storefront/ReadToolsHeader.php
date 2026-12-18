<?php

declare(strict_types=1);

namespace Trusteed\Storefront;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * HTML de `displayHeader` para las tools WebMCP de lectura: sólo en portada, categoría
 * y ficha de producto, y sólo con `TRUSTEED_WEBMCP_STOREFRONT_TOOLS` encendido.
 */
final class ReadToolsHeader
{
    public static function headerHtml(bool $on, string $phpSelf, int $productId, string $endpoint, string $scriptUrl, bool $waitForBridge = false): string
    {
        if (!$on || !in_array($phpSelf, ['index', 'category', 'product'], true)) {
            return '';
        }
        $config = ['endpoint' => $endpoint, 'platform' => 'prestashop'];
        if ($waitForBridge) {
            // El puente de la CDN carga aparte: el script espera (acotado) a su polyfill.
            $config['waitForBridge'] = true;
        }
        if ($phpSelf === 'product' && $productId > 0) {
            $config['productId'] = $productId;
        }
        $json = json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return '<script>window.__trusteedStorefrontTools=' . $json . ';</script>'
            . '<script src="' . htmlspecialchars($scriptUrl, ENT_QUOTES) . '" defer></script>';
    }
}
