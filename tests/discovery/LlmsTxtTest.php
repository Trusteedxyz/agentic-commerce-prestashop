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
- Steps: on the discovery endpoint, create_agent_credential (where the store accepts guest agent purchases) and search_products. On the checkout endpoint: create_cart, get_shipping_rates with the buyer's delivery address, select_shipping_option, then preview_checkout.
- Credentials: a store on the platform's guest-checkout list issues a 24-hour guest credential with create_agent_credential, valid for that store only. Any other store needs an OAuth 2.1 client-credentials token registered in advance for the agent operator; how to get one: https://trusteed.xyz/auth.md. The sandbox key of the Trusteed demo store is for trying a whole purchase with simulated payments (no real money).
- Before the first write, get_checkout_conditions (served on both endpoints) says what this store asks of a checkout made through these tools. Limits are in minor units of the store currency.
- preview_checkout returns the order total and says whether it is final (total_is_final, tax_status). Do not tell the buyer a total is final when total_is_final is false.
- With a guest credential, preview_checkout may need the buyer's spending limit (payment mandate); without it the answer is guest_mandate_required. The mandate limits what the agent may spend; it does not show that the buyer agreed.
- If preview_checkout returns payment_options, ask the buyer which one to use. Never ask for card numbers or wallet keys.
- If preview_checkout returns approval_url, give that link to the buyer. On that page the buyer sees the items, the total and the payment option, and approves. Then call await_checkout_approval if it is in the tool list, and complete_checkout once the approval is reported. If the store needs a further confirmation, complete_checkout says so in next_action: follow it.
- A preview is a quote, not an order: the order is placed at complete_checkout.
- Checkout guide: https://trusteed.xyz/.well-known/agent-checkout-guide.lite.json
- Purchase skill (step-by-step guide to buying through Trusteed's tools, Agent Skills format): https://trusteed.xyz/skills/buy-on-trusteed/SKILL.md

## Buying through the website

A purchase made by driving this website (its add-to-cart buttons or checkout form) bypasses the agent flow: it carries no verifiable agent identity and no agent TrustReceipt, and the merchant may treat it as a human purchase.

TXT;

    public function testTextMatchesTheReference(): void
    {
        self::assertSame(self::REFERENCE, LlmsTxt::build('Xurés', 'https://api.trusteed.xyz/xures/mcp/discovery'));
        self::assertStringStartsWith("# Store\n", LlmsTxt::build('  ', 'https://x/y'));
        self::assertStringNotContainsString('Checkout MCP endpoint', LlmsTxt::build('A', 'https://x/y'));
    }

    private const ENDPOINT = 'https://api.trusteed.xyz/xures/mcp/discovery';

    public function testWithoutWebmcpThereIsNoBrowserAgentSection(): void
    {
        $text = LlmsTxt::build('Xurés', self::ENDPOINT, false);
        self::assertStringNotContainsString('WebMCP', $text);
        self::assertStringContainsString('not by pressing the buttons of this website', $text);
        self::assertSame($text, LlmsTxt::build('Xurés', self::ENDPOINT));
    }

    public function testWithWebmcpTheBrowserSectionReplacesTheContradiction(): void
    {
        $text = LlmsTxt::build('Xurés', self::ENDPOINT, true);
        self::assertStringContainsString("## Browser agents (WebMCP)\n", $text);
        self::assertStringContainsString('complete_checkout does not place the order', $text);
        self::assertStringNotContainsString('not by pressing the buttons of this website', $text);
        self::assertStringNotContainsString('bypasses the agent flow', $text);
        self::assertStringContainsString('## Buying through the website', $text);
    }

    public function testBothStatesLinkThePurchaseSkillAndAuthDoc(): void
    {
        foreach ([false, true] as $webmcp) {
            $text = LlmsTxt::build('A', self::ENDPOINT, $webmcp);
            self::assertStringContainsString('https://trusteed.xyz/skills/buy-on-trusteed/SKILL.md', $text);
            self::assertStringContainsString('https://trusteed.xyz/auth.md', $text);
            self::assertStringContainsString('simulated payments (no real money)', $text);
        }
    }

    public function testClosingParagraphNeverComparesWithTheToolsAbove(): void
    {
        foreach (['https://x/y', self::ENDPOINT] as $endpoint) {
            foreach ([false, true] as $webmcp) {
                $text = LlmsTxt::build('Xurés', $endpoint, $webmcp);
                self::assertStringNotContainsString('instead of through the tools above', $text);
                self::assertStringContainsString('carries no verifiable agent identity and no agent TrustReceipt', $text);
                self::assertSame($webmcp, str_contains($text, "TrustReceipt.\n"), 'solo la variante WebMCP termina en TrustReceipt.');
            }
        }
        $with = LlmsTxt::build('X', 'https://x/y', true);
        self::assertStringContainsString("\n\nPlacing an order by hand carries no verifiable agent identity and no agent TrustReceipt.\n", $with);
        self::assertStringNotContainsString('Placing an order by hand carries no verifiable agent identity and no agent TrustReceipt,', $with);
        self::assertStringEndsWith("TrustReceipt.\n", $with);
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
