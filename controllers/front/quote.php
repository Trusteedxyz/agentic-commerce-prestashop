<?php

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

use Trusteed\AgentQuote\PsCartQuoter;
use Trusteed\AgentQuote\QuoteEndpoint;
use Trusteed\Storage\FileCache;

/**
 * POST index.php?fc=module&module=trusteed&controller=quote — presupuesto firmado
 * por Trusteed. Apagado (404) salvo TRUSTEED_AGENT_QUOTE_ENABLED = '1'.
 */
class TrusteedQuoteModuleFrontController extends ModuleFrontController
{
    public $ssl = true;

    public $ajax = true;

    public function init(): void
    {
        parent::init();

        $endpoint = new QuoteEndpoint(
            new PsCartQuoter($this->context),
            new FileCache(rtrim((string) _PS_CACHE_DIR_, '/') . '/trusteed_agent_sig'),
            static function (string $message): void {
                PrestaShopLogger::addLog($message, 3);
            }
        );
        [$status, $body] = $endpoint->handle(
            Configuration::get('TRUSTEED_AGENT_QUOTE_ENABLED') === '1',
            (string) ($_SERVER['REQUEST_METHOD'] ?? ''),
            (string) ($_SERVER['HTTP_X_TRUSTEED_SIGNATURE'] ?? ''),
            // Un byte de más basta para saber que se pasa del tope, sin leer el resto.
            (string) file_get_contents('php://input', false, null, 0, QuoteEndpoint::MAX_BODY_BYTES + 1),
            (string) Configuration::get('TRUSTEED_CEL_HMAC_SECRET'),
            time()
        );

        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');
        echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }
}
