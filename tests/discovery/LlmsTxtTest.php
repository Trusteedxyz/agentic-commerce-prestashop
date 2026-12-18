<?php

declare(strict_types=1);

namespace Trusteed\Tests\Discovery;

use PHPUnit\Framework\TestCase;
use Trusteed\Discovery\LlmsTxt;

/** Referencia de la salida de `LlmsTxt::build`. Idéntica a la de Woo (`Trusteed_Agent_Discovery`). */
final class LlmsTxtTest extends TestCase
{
    private const REFERENCE = <<<'TXT'
# Xurés

> Store connected to Trusteed. AI agents should buy through the MCP checkout tools, not by pressing the buttons of this website.

## Buy as an agent

- Discovery MCP endpoint: https://api.trusteed.xyz/xures/mcp/discovery
- Checkout MCP endpoint: https://api.trusteed.xyz/xures/mcp/checkout
- Steps: on the discovery endpoint, create_agent_credential (where the store accepts guest agent purchases) and search_products. On the checkout endpoint: create_cart, get_shipping_rates with the buyer's delivery address, select_shipping_option, then preview_checkout. Where guest purchases are not accepted, checkout needs an OAuth 2.1 client-credentials token registered in advance for the agent operator.
- Before the first write, get_checkout_conditions (served on both endpoints) says what this store asks of a checkout made through these tools. Limits are in minor units of the store currency.
- preview_checkout returns the order total and says whether it is final (total_is_final, tax_status). Do not tell the buyer a total is final when total_is_final is false.
- With a guest credential, preview_checkout may need the buyer's spending limit (payment mandate); without it the answer is guest_mandate_required. The mandate limits what the agent may spend; it does not show that the buyer agreed.
- If preview_checkout returns payment_options, ask the buyer which one to use. Never ask for card numbers or wallet keys.
- If preview_checkout returns approval_url, give that link to the buyer. On that page the buyer sees the items, the total and the payment option, and approves. Then call await_checkout_approval if it is in the tool list, and complete_checkout once the approval is reported. If the store needs a further confirmation, complete_checkout says so in next_action: follow it.
- A preview is a quote, not an order: the order is placed at complete_checkout.
- Checkout guide: https://trusteed.xyz/.well-known/agent-checkout-guide.lite.json

## Buying through the website

A purchase made by driving this website (its add-to-cart buttons or checkout form) bypasses the agent flow: it carries no verifiable agent identity and no agent TrustReceipt, and the merchant may treat it as a human purchase.

TXT;

    public function testTextMatchesTheReference(): void
    {
        self::assertSame(self::REFERENCE, LlmsTxt::build('Xurés', 'https://api.trusteed.xyz/xures/mcp/discovery'));
        self::assertStringStartsWith("# Store\n", LlmsTxt::build('  ', 'https://x/y'));
        self::assertStringNotContainsString('Checkout MCP endpoint', LlmsTxt::build('A', 'https://x/y'));
    }

    public function testEndpointResolution(): void
    {
        $base = 'https://api.trusteed.xyz';
        self::assertSame($base . '/xures/mcp/discovery', LlmsTxt::resolveEndpoint('xures', '', $base . '/'));
        self::assertSame($base . '/xures/mcp/discovery', LlmsTxt::resolveEndpoint('xures', $base . '/xures/mcp', $base));
        self::assertSame($base . '/xures/mcp/discovery', LlmsTxt::resolveEndpoint('xures', '/xures/mcp/', $base));
        self::assertSame('', LlmsTxt::resolveEndpoint('', $base . '/xures/mcp', $base));
        self::assertSame('', LlmsTxt::resolveEndpoint('xures', '', ''));
    }
}
