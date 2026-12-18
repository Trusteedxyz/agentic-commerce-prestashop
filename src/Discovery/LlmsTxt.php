<?php

declare(strict_types=1);

namespace Trusteed\Discovery;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * `/llms.txt` de la tienda: puerto literal de `Trusteed_Agent_Discovery`
 * (WooCommerce). El texto tiene que seguir siendo idéntico al de Woo.
 */
final class LlmsTxt
{
    public const CHECKOUT_GUIDE = 'https://trusteed.xyz/.well-known/agent-checkout-guide.lite.json';

    /** Endpoint MCP absoluto a partir de lo guardado; '' sin slug (tienda no conectada). */
    public static function resolveEndpoint(string $slug, string $endpoint, string $apiBase): string
    {
        if ($slug === '') {
            return '';
        }
        $base     = rtrim(trim($apiBase), '/');
        $endpoint = trim($endpoint);
        if (preg_match('#^https?://#i', $endpoint)) {
            return self::normalizeEndpoint($endpoint);
        }
        if ($base !== '' && $endpoint !== '' && $endpoint[0] === '/' && strpos($endpoint, '//') !== 0) {
            return self::normalizeEndpoint($base . $endpoint);
        }

        return $base === '' ? '' : $base . '/' . rawurlencode($slug) . '/mcp/discovery';
    }

    /** El `/mcp` unificado está retirado (410): se publica su sucesor, el bucket de descubrimiento. */
    public static function normalizeEndpoint(string $endpoint): string
    {
        return preg_match('#/mcp/?$#', $endpoint) ? rtrim($endpoint, '/') . '/discovery' : $endpoint;
    }

    /** Endpoint del bucket de checkout, hermano del de descubrimiento; '' si no se puede derivar. */
    public static function checkoutEndpoint(string $mcpEndpoint): string
    {
        return preg_match('#/mcp/discovery/?$#', $mcpEndpoint) ? (string) preg_replace('#/mcp/discovery/?$#', '/mcp/checkout', $mcpEndpoint) : '';
    }

    public static function build(string $siteName, string $mcpEndpoint): string
    {
        $name     = trim($siteName) !== '' ? trim($siteName) : 'Store';
        $checkout = self::checkoutEndpoint($mcpEndpoint);
        $lines    = [
            "# {$name}",
            '',
            '> Store connected to Trusteed. AI agents should buy through the MCP checkout tools, not by pressing the buttons of this website.',
            '',
            '## Buy as an agent',
            '',
            "- Discovery MCP endpoint: {$mcpEndpoint}",
        ];
        if ($checkout !== '') {
            $lines[] = "- Checkout MCP endpoint: {$checkout}";
        }
        $lines[] = '- Steps: on the discovery endpoint, create_agent_credential (where the store accepts guest agent purchases) and search_products. On the checkout endpoint: create_cart, get_shipping_rates with the buyer\'s delivery address, select_shipping_option, then preview_checkout. Where guest purchases are not accepted, checkout needs an OAuth 2.1 client-credentials token registered in advance for the agent operator.';
        $lines[] = '- Before the first write, get_checkout_conditions (served on both endpoints) says what this store asks of a checkout made through these tools. Limits are in minor units of the store currency.';
        $lines[] = '- preview_checkout returns the order total and says whether it is final (total_is_final, tax_status). Do not tell the buyer a total is final when total_is_final is false.';
        $lines[] = '- With a guest credential, preview_checkout may need the buyer\'s spending limit (payment mandate); without it the answer is guest_mandate_required. The mandate limits what the agent may spend; it does not show that the buyer agreed.';
        $lines[] = '- If preview_checkout returns payment_options, ask the buyer which one to use. Never ask for card numbers or wallet keys.';
        $lines[] = '- If preview_checkout returns approval_url, give that link to the buyer. On that page the buyer sees the items, the total and the payment option, and approves. Then call await_checkout_approval if it is in the tool list, and complete_checkout once the approval is reported. If the store needs a further confirmation, complete_checkout says so in next_action: follow it.';
        $lines[] = '- A preview is a quote, not an order: the order is placed at complete_checkout.';
        $lines[] = '- Checkout guide: ' . self::CHECKOUT_GUIDE;

        return implode("\n", array_merge($lines, [
            '',
            '## Buying through the website',
            '',
            'A purchase made by driving this website (its add-to-cart buttons or checkout form) bypasses the agent flow: it carries no verifiable agent identity and no agent TrustReceipt, and the merchant may treat it as a human purchase.',
            '',
        ]));
    }
}
