**English** | [Español](README.es.md) | [Français](README.fr.md) | [Deutsch](README.de.md)

# Trusteed AgenticTools for PrestaShop

AI agents are a new kind of online shopper. With Trusteed, the network that connects businesses and agents, they can buy from your store on your terms.

- Set your business rules: who can buy, up to what amount, which categories you don't offer to agents, price limits, stock levels that protect you from fraudulent agents, and more.
- Get signed receipts. Each agent purchase made over MCP through Trusteed produces a cryptographically signed, verifiable receipt in which any later change to its contents is detected. It records what the agent did; on its own it is not a qualified electronic signature or timestamp, so it isn't ready-made dispute evidence for a bank or court.
- See what agents do: how much they spend, what they buy and how often.
- Block agents that look dangerous or cause problems.
- Digital-currency payments through the x402 protocol are in sandbox (test value only); they are not available for real purchases.
- Let agents and merchants trade directly, peer to peer.
- Check whether agents can actually buy from you today: the agent readiness dashboard shows three independent views (what others say, what you promise against what you do, and what we've observed) and never merges them into one score.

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

Each agent purchase made over MCP through Trusteed produces a signed trust receipt, a record in which any later change is detected, listed under **My Sales → AI Sales**. Click a row to see the details: agent ID, tool called, input and output hashes, JWS. You can also download the receipt as a ZIP file and keep it as your own evidence of what the agent did. The receipt is signed with an Ed25519 JWS, so any later change to its contents can be detected. It is not a qualified electronic signature or seal: no QTSP-issued certificate or qualified timestamp stands behind it today, so it carries no presumption of legal validity on its own. Other purchase routes (ACP REST, WebMCP, browser payment) are measured separately. Coverage is measured and published at /status and /api/v1/health (`trust_receipt_coverage`).

## Features

Trusteed AgenticTools brings Trust Center, Merchant Center, MCP agentic tools and checkout enforcement together in a single PrestaShop module.

- Trust Center: signed trust receipts, signing keys, audit log, trust score breakdown.
- Merchant Center: orders, payment methods, agents, checkout rules, certification and NLWeb status.
- 2 native MCP tools for the PrestaShop MCP Server add-on (marketplace ID 96617): `trusteed_sign_trust_receipt` and `trusteed_verify_agent_signature`. Agents (Claude Desktop and others) can sign receipts and verify agent signatures straight from PrestaShop. The module also ships payment-dispatch tools for ACP, AP2 and x402, but they are not offered as available: ACP and x402 are in sandbox (test value only) and AP2 is planned.
- Checkout enforcement: merchant rules (max order amount, blocked countries, business hours and more) apply on every checkout, agent or human.
- Offline safety-valve evaluator: enforces the same universal rules locally when the remote rules API is unreachable, instead of a blanket allow/block fallback.
- Self-serve auto-registration: one-click store registration with Trusteed. You can also paste your credentials manually.
- Configurable outage behavior: when the rules API is unreachable and there is no recent cached snapshot, the module ships in `balanced` mode. It lets the checkout through and logs that decision. Set `TRUSTEED_CEL_FALLBACK_MODE` to `strict` to block it instead.

## Compatibility

| Component  | Declared range                                               | Actually verified against                                                      |
| ---------- | ------------------------------------------------------------ | ------------------------------------------------------------------------------ |
| PrestaShop | 8.0.0 – 9.99.99 (`ps_versions_compliancy` in `trusteed.php`) | 8.2.0 (all screenshots in this README, no automated E2E on other versions yet) |
| PHP        | 8.1+                                                         | 8.1, 8.2                                                                       |

The 8.0.0–9.99.99 range is what the module _declares_ to PrestaShop's module manager. It
has not been exercised end-to-end outside 8.2.0. There is no CI running PHPUnit against
multiple PrestaShop versions yet; treat 9.x support as unverified until that exists.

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
3. Either click **Auto-register this store** (one-click registration that fills the Merchant ID and secret automatically), or paste your **Merchant ID** and **S2S secret** manually from [trusteed.xyz/dashboard/settings](https://trusteed.xyz/dashboard/settings).
4. Save. The values are validated (HTTPS endpoint, 64-hex secret) and stored. Saving does **not** contact Trusteed; only **Auto-register this store** performs a live call.

### Configuration keys

| Key                            | Default                    | Purpose                                                                                                                                                             |
| ------------------------------ | -------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `TRUSTEED_API_BASE`            | `https://api.trusteed.xyz` | Trusteed backend endpoint                                                                                                                                           |
| `TRUSTEED_CEL_MERCHANT_ID`     | _(empty)_                  | Merchant ID issued by Trusteed                                                                                                                                      |
| `TRUSTEED_EMBED_S2S_SECRET`    | _(empty)_                  | Server-to-server secret for the embed/enforcement API                                                                                                               |
| `TRUSTEED_BOOTSTRAP_TOKEN`     | _(empty)_                  | Legacy embed-bootstrap token (superseded by auto-registration)                                                                                                      |
| `TRUSTEED_CEL_ENABLED`         | `0`                        | Master switch for checkout enforcement. While `0`, no rule is evaluated on any checkout                                                                             |
| `TRUSTEED_CEL_INSTALLATION_ID` | _(empty)_                  | Installation ID for the signed rule snapshot                                                                                                                        |
| `TRUSTEED_CEL_HMAC_SECRET`     | _(empty)_                  | HMAC secret for snapshot and rules-evaluate calls                                                                                                                   |
| `TRUSTEED_CEL_FALLBACK_MODE`   | `balanced`                 | Behaviour when the rules API is unreachable and no cached snapshot exists: `balanced` and `permissive` allow the checkout and log the fail-open, `strict` blocks it |

Added in 2.3.18, all off by default:

| Key                                | Default | Purpose                                                                                                           |
| ---------------------------------- | ------- | ----------------------------------------------------------------------------------------------------------------- |
| `TRUSTEED_AGENT_QUOTE_ENABLED`     | `0`     | Signed shipping quote for agents                                                                                  |
| `TRUSTEED_AGENT_DISCOVERY_ENABLED` | `0`     | Discovery documents and `/llms.txt` on your domain (needs friendly URLs and `/.well-known/` routed to PrestaShop) |
| `TRUSTEED_WEBMCP_STOREFRONT_TOOLS` | `0`     | Read-only WebMCP tools on the home, category and product pages                                                              |
| `TRUSTEED_STORE_SLUG`              | —       | Short store name, filled in by Trusteed                                                                           |

Added in 2.3.19, off by default: `TRUSTEED_WEBMCP_BRIDGE_ENABLED` (`0`). With `1`, the storefront loads the Trusteed WebMCP bridge (version 0.3.5, integrity hash pinned) from `trusteed.xyz`: visitors' browsers request that external script and it sends usage events (tool name, registration mode, bridge version, timing or error code, user agent, store short name; no account, cart or page content) to `trusteed.xyz`, unless the browser sends Do Not Track or Global Privacy Control. There is no separate switch for this telemetry. To turn it on, set it to `1` in the `configuration` table and clear the cache; this version has no switch for it in the module settings page.

Enforcement stays fully inert until `TRUSTEED_CEL_ENABLED` is `1` **and** all three of `TRUSTEED_CEL_MERCHANT_ID`, `TRUSTEED_CEL_INSTALLATION_ID` and `TRUSTEED_CEL_HMAC_SECRET` are set. With any of them missing, the module allows every checkout through without evaluating a single rule.

## Admin pages

After installation a **Trusteed** menu appears in the PrestaShop Back Office sidebar:

| Page            | Description                                                                  |
| --------------- | ---------------------------------------------------------------------------- |
| Home            | Reputation and recent sales overview                                         |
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

**What data is sent?** Only what enforcement rules and trust receipts require: order totals, country and agent identity. No payment card data ever passes through Trusteed. All communication uses HTTPS.

**Which agents are supported?** Any agent connected through the PrestaShop MCP Server add-on (marketplace ID 96617), including Claude Desktop and other MCP-compatible clients.

**Does it slow down my store?** No. Checkout enforcement runs synchronously only at order validation, with a local offline fallback when the remote API is unreachable.

## The agent readiness dashboard

**Can agents find me?** is a page in your admin panel. It answers one
question: when an AI shopping agent visits your store, does it find what you
think it finds?

The page never shows a single score. It has three columns and never averages
them, because they answer different questions and can disagree with each other:

| Column                                   | What it is                                                                                                                                                                       |
| ---------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **What a third party says**              | The verdict of an external scanner, quoted verbatim. We never convert it to a scale of ours, because rescaling someone else's grade would mean grading our own exam             |
| **Does what you say match what you do?** | 16 checks that compare what your store _advertises_ with what it _actually answers_. No external scanner can do this part, because it needs your credentials                    |
| **What we have seen**                    | Real agent traffic in the selected window: which agents arrived, which tools they used, how far they got and where they failed                                                  |

If a check could not run, the page marks it **not checked** and gives the reason. It
is never dropped and never counted as a pass. "We could not look" and "we looked
and it was fine" are different answers, and the page tells you which one you are
reading.

### What each check looks at

| Check | What it detects                                                      |
| ----- | -------------------------------------------------------------------- |
| C1    | You advertise tools your store does not serve                        |
| C2    | You advertise a checkout protocol whose endpoint does not answer     |
| C3    | The catalogue price is not the price charged                         |
| C4    | Things are advertised as available when they are not                 |
| C5    | Your return policy says different things depending on where you look |
| C6    | You advertise as available something that is switched off            |
| C7    | Rules switched on that cannot act for lack of data                   |
| C8    | Your rules observe but do not block                                  |
| C9    | The identification method you advertise does not work                |
| C10   | An agent can buy any amount without your confirmation                |
| C11   | The point of sale is using expired rules                             |
| C12   | Operations with no signed receipt                                    |
| C13   | Advertised addresses that do not work                                |
| C14   | Agents are seeing stale data from your store                         |
| C15   | Identity credentials about to expire                                 |
| C16   | The delivery time you promise is not the one you meet                |

Some checks need more than your settings, and the page says so instead of
leaving a gap:

- Needs your store connected (C3, C4, C5, C14). These compare against your real
  catalogue, and without credentials there is nothing to compare with.
- Needs delivered orders (C16). It compares what you promise with what you
  actually met, and that takes history.
- Nothing to compare this time. C12, for example, has nothing to check until an
  agent completes a purchase. That is not a failing grade.

The checks run once a day, and the page shows each result with its date, so
yesterday's verdict looks like yesterday's. Showing a cached "all good" as if it
were current is the kind of self-deception this page exists to catch.

## Security Acknowledgements

We thank **MD Rabbi Hossain** ([LinkedIn](https://www.linkedin.com/in/csrrabbi/) · [X](https://x.com/csrrabbi)) for a responsible disclosure report against our identity provider, `auth.trusteed.xyz`.

The report's central claim is accurate: our OAuth dynamic client registration endpoint (`/oidc/register`, RFC 7591) accepts requests without a credential. That is deliberate — our MCP connectors, including Claude's, self-register through this endpoint before they can authorize at all, and requiring a credential there would break them. The access it enables is consent phishing, a property of any open dynamic-registration flow rather than unauthenticated access, and it does not reach checkout: our payment path requires a verified agent-identity claim that a token obtained this way does not carry.

Investigating the report surfaced something it did not flag: an OAuth scope (`mcp:admin`) was published across our discovery documents and offered on the consent screen, but no code enforced it — a token holding it carried the exact same privileges as `mcp:read`. That scope has been retired platform-wide. The fix lives in our private API and dashboard, not in this module, but we record the credit here as agreed with the reporter.

## Changelog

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

- Support email: support@trusteed.xyz
- GitHub issues: [github.com/Trusteedxyz/agentic-commerce-prestashop/issues](https://github.com/Trusteedxyz/agentic-commerce-prestashop/issues)

## License

MIT. See [LICENSE](LICENSE) for full text.
