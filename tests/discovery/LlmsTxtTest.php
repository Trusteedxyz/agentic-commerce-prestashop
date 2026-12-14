<?php

declare(strict_types=1);

namespace Trusteed\Tests\Discovery;

use PHPUnit\Framework\TestCase;
use Trusteed\Discovery\LlmsTxt;

/** Puerto literal de `Trusteed_Agent_Discovery` (Woo): la referencia es la salida de aquella función. */
final class LlmsTxtTest extends TestCase
{
    private const WOO_REFERENCE = <<<'TXT'
# Xurés

> Store connected to Trusteed. AI agents should buy through the MCP checkout tools, not by pressing the buttons of this website.

## Buy as an agent

- Discovery MCP endpoint: https://api.trusteed.xyz/xures/mcp/discovery
- Checkout MCP endpoint: https://api.trusteed.xyz/xures/mcp/checkout
- Sequence: on the discovery endpoint, create_agent_credential and search_products; on the checkout endpoint, create_cart, get_shipping_rates, select_shipping_option, quote_checkout, preview_checkout, then complete_checkout once the buyer has approved.
- Before the first write, get_checkout_conditions says what this store asks of a checkout. Limits are in minor units of the store currency.
- With a guest credential, preview_checkout needs the buyer budget (payment mandate); without it the answer is guest_mandate_required. A preview is a quote, not an order: the store confirms the purchase at complete_checkout.
- Checkout guide: https://trusteed.xyz/.well-known/agent-checkout-guide.lite.json

## Buying through the website

A purchase made by driving this website (its add-to-cart buttons or checkout form) bypasses the agent flow: it carries no verifiable agent identity and no agent TrustReceipt, and the merchant may treat it as a human purchase.

TXT;

    public function testTextIsIdenticalToTheWooOne(): void
    {
        self::assertSame(self::WOO_REFERENCE, LlmsTxt::build('Xurés', 'https://api.trusteed.xyz/xures/mcp/discovery'));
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
