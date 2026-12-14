<?php

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

use Trusteed\Storage\FileCache;
use Trusteed\Storefront\CatalogEndpoint;
use Trusteed\Storefront\CatalogReader;
use Trusteed\Storefront\RateLimit;

/**
 * Trusteed — catálogo de SOLO LECTURA para las tools WebMCP de portada y ficha.
 * GET index.php?fc=module&module=trusteed&controller=webmcpcatalog&action=search|product
 *
 * Misma origen (sin CORS). Ajuste `TRUSTEED_WEBMCP_STOREFRONT_TOOLS` apagado (defecto) = 404.
 */
class TrusteedWebmcpcatalogModuleFrontController extends ModuleFrontController
{
    /** @var bool */
    public $ssl = true;

    /** @var bool */
    public $ajax = true;

    public function init(): void
    {
        parent::init();

        $shopId  = isset($this->context->shop) ? (int) $this->context->shop->id : 0;
        $enabled = Configuration::get('TRUSTEED_WEBMCP_STOREFRONT_TOOLS', null, null, $shopId > 0 ? $shopId : null) === '1';

        try {
            $reader = new CatalogReader($this->context, (bool) Configuration::isCatalogMode());

            [$status, $headers, $body] = CatalogEndpoint::handle(
                $enabled,
                (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
                (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
                $_GET,
                new RateLimit(new FileCache(_PS_CACHE_DIR_ . 'trusteed_webmcp_rl')),
                static fn (string $q, int $limit): array => $reader->search($q, $limit),
                static fn (int $id, int $ipa): ?array => $reader->product($id, $ipa),
                time()
            );
        } catch (\Throwable $e) {
            PrestaShopLogger::addLog('[trusteed.webmcp.catalog_failed] ' . get_class($e), 2);
            [$status, $headers, $body] = CatalogEndpoint::reply(500, ['error' => 'internal_error']);
        }

        http_response_code($status);
        foreach ($headers as $name => $value) {
            header($name . ': ' . $value);
        }
        echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
}
