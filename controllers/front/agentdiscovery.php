<?php

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

use Trusteed\Discovery\AgentDiscoveryRoutes;
use Trusteed\Discovery\UcpWellknownResolver;
use Trusteed\Enforcement\WebmcpCheckout;
use Trusteed\Storefront\BridgeHeader;
use Trusteed\Storage\FileCache;

/**
 * Trusteed — documentos de descubrimiento en el dominio de la tienda
 * (`/.well-known/ucp`, `ucp-capabilities.json`, `agent-card.json`, `/llms.txt`).
 * index.php?fc=module&module=trusteed&controller=agentdiscovery&doc=…
 *
 * Toda la decisión vive en {@see AgentDiscoveryRoutes::respond()} (con tests).
 */
class TrusteedAgentdiscoveryModuleFrontController extends ModuleFrontController
{
    /** @var bool */
    public $ssl = true;

    /** @var bool */
    public $ajax = true;

    protected function doc(): string
    {
        $doc = Tools::getValue('doc');

        return is_string($doc) ? $doc : '';
    }

    public function init(): void
    {
        parent::init();

        $shopId = isset($this->context->shop) ? (int) $this->context->shop->id : 0;
        $config = static fn (string $key): string => (string) Configuration::get($key, null, null, $shopId > 0 ? $shopId : null);

        [$status, $headers, $body] = AgentDiscoveryRoutes::respond(
            $this->doc(),
            (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            AgentDiscoveryRoutes::isOn($shopId),
            UcpWellknownResolver::isEnabled($shopId),
            $config(UcpWellknownResolver::OPTION_API_BASE),
            $config(AgentDiscoveryRoutes::OPTION_SLUG),
            $config('PS_SHOP_NAME'),
            new FileCache(_PS_CACHE_DIR_ . 'trusteed_wellknown'),
            null,
            WebmcpCheckout::isOn($config(WebmcpCheckout::CONFIG))
                || $config('TRUSTEED_WEBMCP_STOREFRONT_TOOLS') === '1'
                || BridgeHeader::isOn($config(BridgeHeader::CONFIG))
        );

        http_response_code($status);
        foreach ($headers as $name => $value) {
            header($name . ': ' . $value);
        }
        echo $body;
        exit;
    }
}
