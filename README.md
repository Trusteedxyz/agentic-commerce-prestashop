**English** | [Español](README.es.md) | [Français](README.fr.md) | [Deutsch](README.de.md)

# Trusteed AgenticTools for PrestaShop

[![CI](https://github.com/Trusteedxyz/agentic-commerce-prestashop/actions/workflows/ci.yml/badge.svg)](https://github.com/Trusteedxyz/agentic-commerce-prestashop/actions/workflows/ci.yml)

Check your store first: <https://trusteed.xyz/en/audit> · Agencies and integrators: <https://trusteed.xyz/en/partners>

AI agents are starting to shop for people. This module lets you decide what an agent may do in your PrestaShop store, and keeps a record of what it did.

- **You set the limits.** Turn on the checkout rules that fit your store: maximum order amount, countries, business hours, blocked categories or products, purchases that wait for your approval, and more.
- **You keep the record.** Agent purchases completed through Trusteed's MCP endpoints can produce a signed receipt of what the agent did. You see it and download it from your back office.
- **You see who acts.** The panel shows which agents interact with your store, and you can block or allow a specific agent.
- **Your other customers are not caught in the middle.** If Trusteed cannot be reached, a customer shopping without an agent is not blocked because of it.

Trusteed does not handle your money and never receives card numbers: payments keep going through your own payment provider.

## Video guide

A walkthrough of the module: install, connect your store and use every panel.

[![Watch the video guide](https://img.youtube.com/vi/cJAefKjvIn4/maxresdefault.jpg)](https://youtu.be/cJAefKjvIn4)

[English](https://youtu.be/cJAefKjvIn4)

## Screenshots

| Home                                       | Trust Score                                              | Merchant Center: Orders                             |
| ------------------------------------------ | -------------------------------------------------------- | ---------------------------------------------------- |
| ![Home](screenshots/01-home-dashboard.png) | ![Trust Score](screenshots/02-trust-score-breakdown.png) | ![Orders](screenshots/03-merchant-center-orders.png) |

| Merchant Center: Payments                                | Merchant Center: Certifications                                     | My Sales                                        |
| --------------------------------------------------------- | -------------------------------------------------------------------- | ----------------------------------------------- |
| ![Payments](screenshots/03b-merchant-center-payments.png) | ![Certifications](screenshots/04-merchant-center-certifications.png) | ![My Sales](screenshots/05-my-sales-orders.png) |

| Trust Receipts (My Sales → AI Sales)                       | Agents                               |
| ---------------------------------------------------------- | ------------------------------------ |
| ![Trust Receipts](screenshots/06-my-sales-ai-receipts.png) | ![Agents](screenshots/07-agents.png) |

| Trust Receipt detail: download as ZIP                                  | Agent Readiness                                        |
| ----------------------------------------------------------------------- | ------------------------------------------------------ |
| ![Trust Receipt download](screenshots/08-my-sales-receipt-download.png) | ![Agent Readiness](screenshots/09-agent-readiness.png) |

Agent purchases completed through Trusteed's MCP endpoints can produce a signed trust receipt, a record in which any later change is detected, listed under **My Sales → AI Sales**. Click a row to see the details: agent ID, tool called, input and output hashes, JWS. You can also download the receipt as a ZIP file and keep it as your own record of what the agent did. The receipt is signed with an Ed25519 JWS, so any later change to its contents can be detected. It is not a qualified electronic signature or seal: no QTSP-issued certificate or qualified timestamp stands behind it today, so it carries no presumption of legal validity on its own. Other purchase routes (ACP REST, WebMCP, browser payment) are measured separately. Coverage is measured and published at [https://trusteed.xyz/status](https://trusteed.xyz/status) and [https://api.trusteed.xyz/api/v1/health](https://api.trusteed.xyz/api/v1/health) (`trust_receipt_coverage`).

## Features

Trusteed AgenticTools brings checkout rules, agent management, signed receipts and optional agent-facing tools together in a single PrestaShop module.

### Available once your store is connected

- **Back-office panel**: Home, My sales (orders and signed receipts, downloadable as ZIP), Agents (block or allow a specific agent), My rules, Payment methods, Trust (trust score, signing keys, audit log) and Settings.
- **Self-serve auto-registration**: one click connects your store with Trusteed and fills in the Merchant ID, the server-to-server key, the Installation ID and the signing key. If your store address was registered before, the module proves you control the domain on its own, with a one-time file. You can also paste your credentials manually.
- **Order events for your record**: shipments, deliveries and refunds are sent to Trusteed, signed.
- **Offline safety valve**: when Trusteed does not answer, the module applies your universal rules (maximum order amount, blocked countries, business hours, PO-box addresses, gift-card cap) locally from the last signed copy of your rules.
- **Warnings, not blocks**: the panel warns you if the official PrestaShop MCP Server add-on runs without authentication, or if an order is written through the Webservice without passing through Trusteed.

### Checkout rules (off until you switch them on)

| Setting | What it does | Default |
| --- | --- | --- |
| **Protect my checkout** | Applies your rules at checkout. Rules for agents apply to agents; rules marked for everyone or for people also apply to your other customers. Needs the store to be connected. | Off |
| **Require your approval for agent checkouts** (rule under My rules) | An agent purchase is held until you approve it. You find it under My sales → To approve. | Off |
| **If Trusteed does not answer** | Only for agent checkouts: *Strict* blocks them, *Balanced* lets them through (only a line is written to the store's log), *Permissive* lets them through. A customer without an agent is never blocked because Trusteed is unavailable, in any mode. In every mode an agent checkout is held if your signed rules cannot be loaded or their signature does not check out. | Balanced |
| **Signature of browser agents** | Checks the signature (Web Bot Auth, RFC 9421) that an agent's browser can attach. *Observe* only checks and records it. *Enforce* also recognises a verified agent and treats a forged signature as an anonymous agent. | Observe |
| **Checkout tools for browser agents** | From the checkout page, an agent browsing your store can read and update the cart and ask to complete the checkout. It never places the order: the buyer confirms it. A cart handled this way counts as an agent checkout for your rules. | Off |

### Discovery and data you can share (off until you switch them on)

| Setting | What it does | Default |
| --- | --- | --- |
| **Discovery by AI agents** | Publishes `/llms.txt` and the discovery files under `/.well-known/` on your own domain so agents can find how to shop with you. Needs friendly URLs, `/.well-known/` routed to PrestaShop and the store connected. | Off |
| **Let Trusteed read your catalogue** | Creates a read-only Webservice key (one button, revocable) so Trusteed can compare what agents are told with your real catalogue (prices, stock, variants, taxes). | Nothing until you press the button |
| **PayPal** | Under Payment methods you can connect your own PayPal account, or send Trusteed the account of the PrestaShop PayPal module. Trusteed then receives that PayPal app's Client ID and Secret. Payments go to your own PayPal account. | Off until you connect it |
| **Returns and withdrawal page** | Tells Trusteed the address of the page that holds your returns policy, together with your terms and conditions page. | Nothing if you choose no page |

### Available with guided setup (no switch in the panel yet)

These stay off after installing or updating. Trusteed turns them on with you during onboarding.

- **Real shipping and tax quote for agents**: Trusteed asks your store, with a signed request, what a cart would cost with shipping and taxes. The temporary cart and address used for the calculation are deleted.
- **Read-only shopping tools on your storefront**: product search and product details (WebMCP) on the home, category and product pages. No writes.
- **Trusteed WebMCP bridge**: lets browser agents without native WebMCP support use those tools. The module loads a pinned, integrity-checked version from `trusteed.xyz`; see the note under Configuration keys about what it sends.

### Optional: PrestaShop MCP Server add-on

The panel and the checkout protection work without it. If you install the official add-on (marketplace ID 96617), the module adds the tool `verify_agent_signature` for agents. A payment tool for x402 is also included: it is in testing (no real money) and off by default.

The tools whose names start with `trusteed_` are back-office tools for the merchant: a store employee uses them through the add-on, and they need a signed-in employee and the module's server-to-server secret. They are not tools for buying agents, which shop through Trusteed's MCP endpoints and, if you switch them on, the WebMCP tools of your storefront. Two of them (receipt signing and the AP2 payment) are Planned and are not offered yet.

## Compatibility

| Component  | Declared range                                               | Verified against                                      |
| ---------- | ------------------------------------------------------------ | ----------------------------------------------------- |
| PrestaShop | 8.0.0 – 9.99.99 (`ps_versions_compliancy` in `trusteed.php`) | 8.2.0 (end to end; all screenshots in this README) and 9.2.2 (2026-12-18: install, activation, hooks, step-by-step checkout and the outage mode; not yet the agent approval flow) |
| PHP        | 8.1+                                                         | 8.1, 8.2                                              |

The 8.0.0–9.99.99 range is what the module _declares_ to PrestaShop's module manager. End-to-end checks so far were run on 8.2.0; on 9.2.2 the module installs and activates on a clean shop and the checkout completes with the module active (tested 2026-12-18).

## Requirements

- PrestaShop 8.0.0 or newer
- PHP 8.1 or newer
- A Trusteed account ([sign up free at trusteed.xyz](https://trusteed.xyz))

## Installation

### Manual upload

1. **Download the installable `.zip`** from the latest GitHub Release:
   [**⬇ Download the latest release**](https://github.com/Trusteedxyz/agentic-commerce-prestashop/releases/latest)
   or browse all versions at the [Releases page](https://github.com/Trusteedxyz/agentic-commerce-prestashop/releases).
2. In your PrestaShop **Back Office**: **Modules → Module Manager → Upload a module**.
3. Select the downloaded `.zip` and click **Upload this module**.
4. Click **Configure**.

### From source (build the zip yourself)

```bash
git clone https://github.com/Trusteedxyz/agentic-commerce-prestashop.git
cd agentic-commerce-prestashop
bash bin/build-zip.sh   # outputs dist/trusteed-agentic-commerce-prestashop-<version>.zip
```

The module ships a PSR-4 fallback autoloader for the `Trusteed\` namespace, so it runs even without a `vendor/` directory. The build script doesn't include one, and `composer install` is optional.

### Via Composer (optional, for IDE tooling / local dev)

```bash
git clone https://github.com/Trusteedxyz/agentic-commerce-prestashop.git trusteed
cd trusteed
composer install --no-dev --optimize-autoloader
```

Then upload the resulting `trusteed/` folder as a `.zip` as described above. Production installs can skip this; see the autoloader note above.

## Configuration

1. Log in to your PrestaShop **Back Office**.
2. Go to **Modules → Trusteed AgenticTools → Configure**.
3. Click **Auto-register this store**. It connects your store with Trusteed and fills in the Merchant ID, the server-to-server secret, the Installation ID and the signing key. Or paste your **Store ID in Trusteed** (Merchant ID) and **S2S secret** manually from [trusteed.xyz/dashboard/settings](https://trusteed.xyz/dashboard/settings).
4. Switch on **Protect my checkout** and choose your rules under **My rules**.
5. Save. The values are validated (HTTPS endpoint, 64-hex secret) and stored. Saving does **not** contact Trusteed; **Auto-register this store** and the other buttons in the settings page do.

When updating, upload the new zip and then press **Upgrade** in the module manager.

### Configuration keys

| Key | Default | Purpose |
| --- | --- | --- |
| `TRUSTEED_API_BASE` | `https://api.trusteed.xyz` | Trusteed backend endpoint |
| `TRUSTEED_CEL_MERCHANT_ID` | _(empty)_ | Merchant ID issued by Trusteed |
| `TRUSTEED_EMBED_S2S_SECRET` | _(empty)_ | Server-to-server secret for the embed/enforcement API |
| `TRUSTEED_BOOTSTRAP_TOKEN` | _(empty)_ | Legacy embed-bootstrap token (superseded by auto-registration) |
| `TRUSTEED_CEL_ENABLED` | `0` | Master switch for checkout enforcement ("Protect my checkout"). While `0`, no rule is evaluated on any checkout |
| `TRUSTEED_CEL_INSTALLATION_ID` | _(empty)_ | Installation ID for the signed rule snapshot |
| `TRUSTEED_CEL_HMAC_SECRET` | _(empty)_ | HMAC secret for snapshot and rules-evaluate calls |
| `TRUSTEED_CEL_FALLBACK_MODE` | `balanced` | What happens to an AGENT checkout when Trusteed does not answer but a verified copy of your rules exists: `strict` blocks it, `balanced` lets it through (only a line is written to the store's log), `permissive` lets it through. A customer without an agent is never blocked by an outage |

Added in 2.3.18, all off by default:

| Key | Default | Purpose |
| --- | --- | --- |
| `TRUSTEED_AGENT_QUOTE_ENABLED` | `0` | Signed shipping quote for agents (answers 404 while off) |
| `TRUSTEED_AGENT_DISCOVERY_ENABLED` | `0` | Discovery documents and `/llms.txt` on your domain (needs friendly URLs and `/.well-known/` routed to PrestaShop) |
| `TRUSTEED_WEBMCP_STOREFRONT_TOOLS` | `0` | Read-only WebMCP tools on the home, category and product pages |
| `TRUSTEED_STORE_SLUG` | — | Short store name, filled in by Trusteed |

Other settings:

| Key | Default | Purpose |
| --- | --- | --- |
| `TRUSTEED_WEBMCP_CHECKOUT_TOOLS` | `off` | Checkout tools for browser agents (`off` or `on`) |
| `TRUSTEED_BROWSER_SIGNATURE_MODE` | `observe` | Signature of browser agents: `off`, `observe` or `enforce` |
| `TRUSTEED_UCP_WELLKNOWN_ENABLED` | `0` | Older switch that publishes only `/.well-known/ucp` |
| `TRUSTEED_POLICY_RETURNS_CMS_ID` | _(empty)_ | Page you chose as your returns and withdrawal policy |
| `TRUSTEED_PAYPAL_SYNC_ENABLED` | _(empty)_ | Set once you connect the PrestaShop PayPal module's account to Trusteed |
| `TRUSTEED_TOOL_VERIFY_SIG` | on | `verify_agent_signature` tool (only with the MCP Server add-on) |
| `TRUSTEED_TOOL_PAY_X402` | off | x402 payment tool, in testing (no real money) |

Added in 2.3.19, off by default: `TRUSTEED_WEBMCP_BRIDGE_ENABLED` (`0`). With `1` and the store connected, the storefront loads the Trusteed WebMCP bridge (version 0.3.6, integrity hash pinned) from `trusteed.xyz`: visitors' browsers request that external script and it sends usage events (tool name, registration mode, bridge version, timing or error code, user agent, store short name; no account, cart or page content) to `trusteed.xyz`, unless the browser sends Do Not Track or Global Privacy Control. Like any request, `trusteed.xyz` receives the visitor's IP address. There is no separate switch for this telemetry. To turn it on, use the «WebMCP bridge» switch in the module settings page (off by default, with its own save button).

Optional, off by default: `TRUSTEED_WEBMCP_NETWORK_TOOLS` (`0`; absent counts as off, no upgrade step). It is the setting «Catalog and score for browser agents» on the module settings page and only has an effect while the WebMCP bridge (the «WebMCP bridge» setting above it) is on. Requires the WebMCP bridge to be enabled and Trusteed service support for your store; until then agents' requests to Trusteed will fail. With `1`, the bridge `<script>` gets `data-network-tools="true"` and, to answer AI agents that browse your store, the visitor's browser connects directly to Trusteed (`trusteed.xyz`): Trusteed receives the visitor's IP address and browser, your store address and what the agent searches for. No cookies, cart data or visitor account data are sent, and the answers contain only your public catalog and your public score. With the setting off, the bridge makes none of these catalog or score requests. Mention it in your store's privacy policy if you turn it on. The module reports to Trusteed (signed capabilities report, daily and when you save these settings) whether this setting is on; Trusteed turns the catalog service on for your store only while it is on and the report is fresh (72 h). If your store server's clock is off by more than 10 minutes, Trusteed does not turn that setting on until the time is corrected; turning it off always applies.

Enforcement stays fully inert until `TRUSTEED_CEL_ENABLED` is `1` **and** all three of `TRUSTEED_CEL_MERCHANT_ID`, `TRUSTEED_CEL_INSTALLATION_ID` and `TRUSTEED_CEL_HMAC_SECRET` are set. With any of them missing, the module allows every checkout through without evaluating a single rule.

## Admin pages

After installation a **Trusteed** menu appears in the PrestaShop Back Office sidebar:

| Page            | Description                                                                  |
| --------------- | ---------------------------------------------------------------------------- |
| Home            | Reputation and recent activity overview                                       |
| My sales        | Order list and AI trust receipts                                             |
| Agents          | Connected agent identities                                                   |
| My rules        | Checkout enforcement rules                                                   |
| Payment methods | Payment methods agents can use at checkout                                   |
| Trust           | Trust score, signed receipts, signing keys, audit log                        |
| Settings        | Module settings and auto-registration                                        |
| Merchant Center | Hidden from the menu: orders, payment methods, agents, certifications, NLWeb |
| Security        | Hidden from the menu: audit log and anomaly alerts                           |
| Agent Readiness | Hidden from the menu: whether agents can actually buy in this store          |

## FAQ

**What data is sent?** Only what registration, the rules and the receipts require. When you register: your store URL, store name, the admin's email, and the PrestaShop and module versions. At checkout, with protection on: the products in the cart (IDs, prices, quantities, categories), totals, discount codes, payment method, country and information about the agent. Order events (shipped, delivered, refunded: order reference, amount, currency, dates). Failed payments and rejected discount codes (the code and the reason). Every day, when you save the WebMCP bridge or network-tools settings, and when the module version changes: the module version, which cart signals your store can provide and whether the browser-agents setting is on. If your store server's clock is off by more than 10 minutes, Trusteed does not turn that setting on until the time is corrected; turning it off always applies. Only if you turn them on: your catalogue (read-only key), the addresses of your policy pages and your PayPal app credentials. No payment card data ever passes through Trusteed. All communication uses HTTPS.

**Which agents are supported?** Agents reach your store through Trusteed's MCP endpoints and, if you switch them on, through the WebMCP tools on your storefront. The PrestaShop MCP Server add-on (marketplace ID 96617) is optional: it only adds the extra tool `verify_agent_signature`.

**When does the module contact Trusteed?** When a cart is saved, at order validation, when an order is shipped, delivered or refunded, when a payment fails or a discount code is rejected, when a request carries agent signature headers (capped at 1.5 seconds), when you press a button in the settings page, and for the periodic notice described above. If Trusteed does not answer, the local fallback described under Features applies.

**What happens if I uninstall?** The module deletes the read-only Webservice key it created and asks Trusteed to forget it, tells Trusteed about the uninstall, and removes its connection settings.

## The agent readiness dashboard

**Can AI agents buy here?** is a page in your admin panel. It answers one question: when an AI shopping agent visits your store, does it find what you think it finds?

The page never shows a single score. It has three views and never averages them, because they answer different questions and can disagree with each other:

| View | What it is |
| --- | --- |
| **What others say** | The analysis of independent tools such as Cloudflare or isagentready.com, shown as they publish it, with its date and a link to the source. We never convert it to a scale of ours |
| **What your store asserts** | Every promise you make to an agent, compared with what your store actually answers. What could not be verified is marked as such and does not count as a pass |
| **What we have seen** | Real agent traffic in the selected window: which agents arrived, which tools they used and where they failed |

If a check could not run, the page marks it **not checked** and gives the reason. It is never dropped and never counted as a pass. The checks run once a day, and the page shows each result with its date, so yesterday's verdict looks like yesterday's.

## Security Acknowledgements

We thank **MD Rabbi Hossain** ([LinkedIn](https://www.linkedin.com/in/csrrabbi/) · [X](https://x.com/csrrabbi)) for a responsible disclosure report against our identity provider, `auth.trusteed.xyz`.

The report's central claim is accurate: our OAuth dynamic client registration endpoint (`/oidc/register`, RFC 7591) accepts requests without a credential. That is deliberate — our MCP connectors, including Claude's, self-register through this endpoint before they can authorize at all, and requiring a credential there would break them. The access it enables is consent phishing, a property of any open dynamic-registration flow rather than unauthenticated access.

Investigating the report surfaced something it did not flag: an OAuth scope (`mcp:admin`) was published across our discovery documents and offered on the consent screen, but no code enforced it — a token holding it carried the exact same privileges as `mcp:read`. That scope has been retired platform-wide. The fix lives in our private API and dashboard, not in this module, but we record the credit here as agreed with the reporter.

## Changelog

### 2.3.22

- Fixed: the module panel and the two storefront scripts that 2.3.21 shipped out of date. Counters say purchases "needed approval"; deleting saved payment credentials asks for confirmation; the WebMCP checkout tools (off by default) now register whatever the script load order.
- Added: a "Declared name" column for agents in My sales and invited agents (what the agent says; not verified by Trusteed). Storefront script URLs carry the module version.
- After updating, use Upgrade in the PrestaShop admin. There is no database step.

### 2.3.21

- Added, off by default: a «WebMCP bridge» switch in the module settings page (before, it could only be turned on in the `configuration` table) and the optional setting «Catalog and score for browser agents» (`TRUSTEED_WEBMCP_NETWORK_TOOLS`). No upgrade step: stores that already have the module stay off.
- Changed: the WebMCP bridge the storefront loads is now version 0.3.6 (version and integrity hash pinned in the module). The module reports to Trusteed, signed, whether the browser-agents setting is on: daily instead of weekly, and when you save these settings.
- Changed: the `/llms.txt` served on your domain (with discovery on) lists the credentials per kind of store, links to the purchase guide for agents and, with WebMCP tools on, adds a browser agents section. The Balanced mode help text now says what really happens: only a line is written to the store's log.
- After updating, use Upgrade in the PrestaShop admin. There is no database step.

### 2.3.20

- Changed: the texts in the module panel about trust receipts now say the receipt is issued when the purchase goes through Trusteed's checkout with protection switched on; x402 and ACP are labelled as in testing, without real money; fewer technical terms in the rule descriptions.
- Internal: texts, plus a test-only switch in the code so the circuit breaker test no longer depends on APCu being installed. The module behaves as before.
- After updating, use Upgrade in the PrestaShop admin. There is no database step.

### 2.3.19

- Added, off by default: optional Trusteed WebMCP bridge on the storefront (`TRUSTEED_WEBMCP_BRIDGE_ENABLED`, version 0.3.5, loaded from `trusteed.xyz` with a pinned integrity hash). No switch in the settings page in this version.
- Changed: the read-only WebMCP tools also run on category pages; the bundled tool scripts register in `window.toolManager` when the browser exposes it and in `modelContext` otherwise.
- Changed: the `/llms.txt` served on your domain (with discovery on) now describes the agent purchase steps: guest purchase, preview and whether the total is final, payment options and the buyer approval link.
- After updating, use Upgrade in the PrestaShop admin. There is no database step.

### 2.3.18

- Added, off by default: signed shipping quote for agents, discovery documents on your domain and read-only WebMCP tools on the home and product pages.
- Discovery is turned on in the module settings, under "Discovery by AI agents".
- Changed: the read-only Webservice key can also read your shop languages (`languages`, GET only); the upgrade adds that permission to an existing key.
- Fixed: `/.well-known/ucp` now finds your store.
- After updating, use Upgrade in the PrestaShop admin.

### 2.3.17

- Security: the upgrade now replaces the payment override that earlier updates left in place (GHSA-2j2x-5q52-g48m).
- If checkout or Upgrade fails with `Declaration of PaymentModule::validateOrder(...) must be compatible` (override of 2.3.6 or earlier), first delete `override/classes/PaymentModule.php` (if other modules use it, only the methods marked `module: trusteed`) and `var/cache/*/class_index.php`.
- Fixed: clean installation of 2.3.15 and 2.3.16 stopped with a SQL error.
- After updating the module files, press Upgrade in the PrestaShop admin, then check Advanced parameters > Logs.

### 2.3.16

- Added: new "Agencies with access" tab in the panel Settings: you see which agencies can view your store's data, when each one last accessed it and its access log. You can confirm a pending access or withdraw it whenever you want.
- Added: "Sales by agent": the sales agents made in the last 30 days, by agent and by channel. It appears when Trusteed has the data.
- Added: a selector for the trust step of your rules for agents, and the option to block or allow a specific agent.
- Changed: rule amounts are shown in the store currency instead of cents, and the "required field" warning appears only when the field is missing.
- Changed: when a figure cannot be measured, the panel says "not measured" instead of showing 0.
- Changed: clearer wording of agent actions in receipts and in the trust-step and agents screens.
- No database or settings changes: there is nothing to run after updating.

### 2.3.15

- Changed: branding cleanup. The Composer metadata now uses the Trusteed name. No database or configuration changes: there is nothing to run after updating. This release also contains 2.3.14.

### 2.3.14

- Added: if an agent's browser signs its requests to your store (RFC 9421 / Web Bot Auth) and Trusteed verifies the signature, the module remembers it on the server for 30 minutes and still recognises the agent's order if it is sent without a signature. After updating, use Upgrade in the PrestaShop admin.

Full change history: [CHANGELOG.md](CHANGELOG.md).

## Support

- GitHub issues: [github.com/Trusteedxyz/agentic-commerce-prestashop/issues](https://github.com/Trusteedxyz/agentic-commerce-prestashop/issues)
- More at [trusteed.xyz](https://trusteed.xyz)

## License

MIT. See [LICENSE](LICENSE) for full text.
