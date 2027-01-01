# Changelog

All notable changes to the Trusteed module for PrestaShop are recorded here, newest first. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/). Dates are release dates; where a version has no GitHub release, the date of its tag or the release that contains it is given instead.

## [2.3.22] - 2027-01-01

Fixes the module's JavaScript, which 2.3.21 shipped out of date. No database step.

### Fixed

- The module panel is rebuilt: counters say purchases "needed approval" instead of suggesting they are still waiting; "Disconnect" on a payment method is now "Delete saved credentials" and asks for confirmation; the impact view of your rules says that a rule in observation only counts if no earlier rule blocked the purchase.
- WebMCP checkout tools (off by default): they now wait up to 5 seconds for the WebMCP host and register with their names whatever the script load order; if no host appears, the browser console says so. `complete_checkout` still does not place the order.
- The storefront scripts are loaded with the module version in their URL, so browsers stop using a cached copy.

### Added

- "My sales" and the invited agents list show a "Declared name" column: what the agent says it is called. Trusteed has not verified it.
- The tools also pass the abort signal inside each tool, as the newer WebMCP draft expects.

After updating the module, use Upgrade in the PrestaShop admin.

## [2.3.21] - 2026-12-19

Two new settings for the WebMCP bridge, both off by default and with no upgrade step, plus the bridge updated to 0.3.6 and clearer texts.

### Fixed

- The Balanced mode help text and READMEs no longer say the merchant is alerted; when Trusteed is unreachable the order goes through and only a line is written to the store's log.

### Added

- New «WebMCP bridge» switch in the module settings page for `TRUSTEED_WEBMCP_BRIDGE_ENABLED` (off by default, no upgrade step; before, it could only be turned on in the `configuration` table).
- Optional setting «Catalog and score for browser agents» (`TRUSTEED_WEBMCP_NETWORK_TOOLS`), off by default and with no upgrade step: stores that already have the module stay off. Only has an effect while the WebMCP bridge is on, and requires Trusteed service support for your store (until then agents' requests to Trusteed will fail). Only when it is on, and the WebMCP bridge is loaded, the bridge script gets `data-network-tools="true"`. The script, its version and its integrity hash do not change. When on, the visitor's browser connects to Trusteed (trusteed.xyz) to answer browser agents; the setting's help text says what is sent.

### Changed

- Updated the WebMCP bridge the storefront loads to 0.3.6 (version and integrity hash pinned in the module). Without the «Catalog and score for browser agents» setting the bridge makes no new requests and its tools are the same as in 0.3.5. With it on, the bridge also reads your store's manifest at Trusteed and registers the purchase guide tool (`get_purchase_guide`) if the manifest offers it, and, where the browser supports it, downloads that guide from Trusteed to offer it as a skill. If your store server's clock is off by more than 10 minutes, Trusteed does not turn that setting on until the time is corrected; turning it off always applies. The module does not change that setting.
- The `/llms.txt` that the module serves on your domain (only with `TRUSTEED_AGENT_DISCOVERY_ENABLED` on) now lists the credentials for each kind of store, links to Trusteed's purchase guide for agents (a skill) and, when any of the storefront WebMCP tools is on, adds a section for browser agents.
- The module reports to Trusteed (signed capabilities report, daily and when you save these settings) whether this setting is on; Trusteed turns the catalog service on for your store only while it is on and the report is fresh (72 h). The report now also goes out every 24 hours instead of every 7 days, and when you save the WebMCP bridge or this setting; it carries `networkToolsEnabled` and a `sentAt` timestamp inside the signed body.

### Internal

- READMEs: the tools whose names start with `trusteed_` are back-office tools for the merchant, not tools for buying agents.

After updating the module, use Upgrade in the PrestaShop admin. There is no database step.

## [2.3.20] - 2026-12-18

Texts, plus a test-only switch in the code: nothing changes in how the module behaves in your store, and there are no new settings.

### Changed

- Module panel: the texts about trust receipts now say that a receipt is issued when the purchase goes through Trusteed's checkout with protection switched on; purchases made on your store's own payment page do not have one.
- Module panel: x402 and ACP are labelled as being in testing, without real money.
- Module panel: the descriptions of the rules (for example the estimated shipping and suspended key rules) use plainer language and speak of Trusteed's checkout instead of technical terms.

### Internal

- Improved the module's own tests: the test of the circuit breaker no longer depends on whether the PHP running it has APCu installed. A private switch in the snapshot client lets tests fix the in-memory path; it is on by default, so the module behaves as before.

After updating the module, use Upgrade in the PrestaShop admin. There is no database step.

## [2.3.19] - 2026-12-18

Everything new is switched off by default, and the one new setting has no switch in the module settings page yet (see below).

### Added

- Optional WebMCP bridge on the storefront (`TRUSTEED_WEBMCP_BRIDGE_ENABLED`, `0` by default): when set to `1` and the store is connected to Trusteed, every storefront page loads version 0.3.5 of the Trusteed WebMCP bridge from `trusteed.xyz`, with the script's integrity hash pinned in the module so the browser rejects any other file. Visitors' browsers then request that script from `trusteed.xyz`. The bridge gives browser agents that have no native WebMCP API a `modelContext`, and the read-only tools of the module register there. As loaded by the module, the bridge itself registers only these tools, which run in the visitor's browser: `bridge_session_read` (whether the visitor is logged in, user tier and language), `bridge_cart_sync` (the local cart), `bridge_wishlist_read` (the wishlist), `bridge_preferences_read` (size, colour and language preferences kept in the browser's local storage) and `bridge_dom_highlight` (highlights a product on the page and needs the visitor's interaction). The bridge's network tools (product search, categories, availability, store information) are not enabled by the module. The bridge also sends usage events to `trusteed.xyz` (tool name, registration mode, bridge version, timing or error code, the browser's user agent and your store's short name). They contain no visitor account, cart or page content; like any request, `trusteed.xyz` receives the visitor's IP address. Not sent when the browser sends Do Not Track or Global Privacy Control; there is no separate switch. To turn it on, set `TRUSTEED_WEBMCP_BRIDGE_ENABLED` to `1` in the `configuration` table (the `ps_configuration` table with the default prefix) and clear the cache: this version has no switch for it in the module settings page. While it is off, the storefront loads nothing from `trusteed.xyz`.

### Changed

- The read-only WebMCP tools (`TRUSTEED_WEBMCP_STOREFRONT_TOOLS`) also run on category pages, where they offer product search; until now they ran only on the home and product pages.
- The WebMCP tool scripts bundled with the module (checkout and read-only) now register their tools in `window.toolManager` when the browser exposes it, and in `modelContext` otherwise. When a tool script is already switched on in your store, this applies to it whether or not the bridge is on. The read-only script can also wait a few seconds for the bridge to be ready.
- The `/llms.txt` that the module serves on your domain (only with `TRUSTEED_AGENT_DISCOVERY_ENABLED` on) now describes the steps agents follow to buy: that guest purchases depend on the store, that stores which do not accept them need an OAuth 2.1 client-credentials token registered in advance, that the preview says whether the total is final, how to offer payment options and the approval link to the buyer, and that a preview is a quote and not an order.

After updating the module, use Upgrade in the PrestaShop admin. The upgrade has no database step: with the new setting absent, the bridge stays off.

## [2.3.18] - 2026-12-14

Everything new is switched off by default: updating changes nothing in your store until a setting is turned on.

### Added

- Real shipping quote for agents (`TRUSTEED_AGENT_QUOTE_ENABLED`): Trusteed can ask your store, with a signed request, what a cart would cost with shipping and taxes. The temporary cart and address used for the calculation are deleted.
- Discovery documents on your own domain (`TRUSTEED_AGENT_DISCOVERY_ENABLED`): `/.well-known/ucp`, `/.well-known/ucp-capabilities.json`, `/.well-known/agent-card.json` and `/llms.txt`. Turn it on in the module settings, under "Discovery by AI agents". Friendly URLs must be enabled, your web server must send `/.well-known/` requests to PrestaShop and the store must be connected to Trusteed; while something is missing, the settings page says what and nothing is published.
- Read-only WebMCP tools on the home and product pages (`TRUSTEED_WEBMCP_STOREFRONT_TOOLS`): product search and product details, with no writes.

### Changed

- The read-only Webservice key also reads the list of shop languages (`languages`, GET only). If you had already created the key, the upgrade adds that permission to it; the key itself does not change.

### Fixed

- `/.well-known/ucp` (`TRUSTEED_UCP_WELLKNOWN_ENABLED`) asked Trusteed for the store by its identifier instead of its short name, so it could not find it. It now uses the short name, which the module receives from Trusteed after updating.
- Shipping quotes work for countries that require a tax ID (such as Spain) and accept province codes without the country prefix.

After updating the module, use Upgrade in the PrestaShop admin.

## [2.3.17] - 2026-12-13

Security release. Update and then press Upgrade in the PrestaShop admin.

### Security

- Stores that updated the module files from 2.3.13 or earlier kept the payment override of the version they first installed, because PrestaShop never ran our upgrade scripts (wrong file name). This includes the override fixed in 2.3.1 ([GHSA-2j2x-5q52-g48m](https://github.com/Trusteedxyz/agentic-commerce-prestashop/security/advisories/GHSA-2j2x-5q52-g48m)). The upgrade now replaces it and leaves other modules' overrides in place. If it cannot, it keeps the previous file and records an error under Advanced parameters > Logs.

### Fixed

- A clean installation of 2.3.15 or 2.3.16 stopped with a SQL error (`near 'LIMIT 1'`) and left the module half installed. The upgrade completes it.

### Manual step for stores still on the override of 2.3.6 or earlier

That override does not match PrestaShop 8: payment modules fail with `Declaration of PaymentModule::validateOrder(...) must be compatible`, and Upgrade stops on the same error before running. First delete `override/classes/PaymentModule.php` (if other modules use that file, remove only the methods marked `module: trusteed`) and `var/cache/prod/class_index.php` (and `var/cache/dev/class_index.php` if it exists), then press Upgrade.

## [2.3.16] - 2026-12-10

### Added

- New "Agencies with access" tab in the panel Settings: you see which agencies can view your store's data, when each one last accessed it and its access log. You can confirm a pending access or withdraw it whenever you want.
- "Sales by agent": the sales agents made in the last 30 days, by agent and by channel. It appears when Trusteed has the data.
- A selector for the trust step of your rules for agents, and the option to block or allow a specific agent.

### Changed

- Rule amounts are shown in the store currency instead of cents, and the "required field" warning appears only when the field is missing.
- When a figure cannot be measured, the panel says "not measured" instead of showing 0.
- Clearer wording of agent actions in receipts and in the trust-step and agents screens.

No database or settings changes: there is nothing to run after updating.

## [2.3.15] - 2026-12-05

This release also contains 2.3.14, which was not published as a separate release (the previous public release was 2.3.13).

### Added

- Agent browser signature (from 2.3.14): if an agent's browser signs its requests to your store (RFC 9421 / Web Bot Auth) and Trusteed verifies the signature, the module remembers it on the server for 30 minutes (in its own table, never in a cookie), tied to the same cart and the same visitor. If the agent then sends the order without a signature, the module still recognises it. When the order is created, the module records in that table which signature was used and for which order.

### Changed

- With the signature mode set to `enforce`, an order sent without a signature by an agent that signed its browsing is now treated as an agent order, as if the order itself had been signed. With `observe` (the default) the module only records it and your rules are evaluated as before. With `off` nothing is checked.
- Only a verified signature is remembered; a forged one erases what was remembered. Trusteed is asked to verify at most 10 times per cart every 10 minutes.
- Branding cleanup (2.3.15): the Composer metadata now uses the Trusteed name. No database or configuration changes in this step.
- Updating: 2.3.14 adds a database table, two hooks and an updated payment override. After updating the module, use Upgrade in the PrestaShop admin so they reach your store; you do not need to uninstall or reinstall it.

## [2.3.14] - 2026-12-05

Not published as a separate release; included in 2.3.15 (date of that release).

## [2.3.13] - 2026-11-18

### Added

- You can choose the page where your store explains returns and the right of withdrawal (Trusteed settings). The module tells Trusteed its address, together with your terms page. If you choose none, nothing is sent.

### Notes

- Of the four platform integrations, only the Magento one has been tested on a real installation; the other three have been verified with automated tests, not in a real store.

## [2.3.12] - 2026-11-17

### Changed

- My rules describes the two buyer-intent rules precisely: what each one checks, which purchases it applies to and what each action does.
- The agent activity view shows three more actions in plain words instead of their technical name.

## [2.3.11] - 2026-11-14

### Fixed

- The Spanish panel no longer shows English text left over from the translation: the receipt detail title read "Detalle de Receipt" and now says "Detalle del recibo", the order ID column and the operator agents screen are translated.

## [2.3.10] - 2026-11-11

### Fixed

- The "Send the key once to Trusteed…" line of the catalog read-access section, and the "could not reach your store's /api/ endpoint" message, stayed in English in the Spanish back office (translation keys with an apostrophe did not match).
- The "ChatGPT / OpenAI" client type description in the Spanish panel read as if a word was missing; it now says "los GPT creados con ChatGPT y Codex".

## [2.3.9] - 2026-11-11

### Fixed

- The "Client types" heading in the Spanish panel (Guest purchases, in Agents) was left half in English ("Tipos de Client"); it now reads "Tipos de cliente".

## [2.3.8] - 2026-11-11

### Changed

- The module settings screen uses plain language (no more "S2S secret", "HMAC", "CEL") and is translated to Spanish (`translations/es.php`). The PrestaShop MCP Server add-on notice says it is optional.

### Fixed

- The enforcement statistics block in the module settings called the wrong endpoint with the wrong signature and always showed "Trusteed API unreachable". It now uses the per-installation HMAC route.
- Texts with quotes showed a literal `&quot;` in the settings screen (they were escaped twice).

## [2.3.7] - 2026-11-11

### Added

- Product and sale ID filters in My sales.

### Fixed

- After "Auto-register this store" the module now requests its checkout enforcement credentials (Installation ID and HMAC secret) from Trusteed and saves them, so the back office no longer shows "checkout not protected" on a freshly registered store. They are only requested when missing, because asking again rotates the secret. The "Enable CEL Enforcement" setting is not changed.
- The PaymentModule override is compatible with PrestaShop 8.1 (the new order_reference argument).

## [2.3.6] - 2026-11-03

This release also contains 2.3.5, which was not published as a separate release.

### Added

- A browser agent that checks out in your store is recognised by its Web Bot Auth signature, and the checkout exposes WebMCP tools that mark the order as placed by an agent. The signature mode is a new setting (off by default).

### Changed

- When an agent checkout is blocked, the agent always receives the reason, naming the limit, category or product that caused it and, for order limits, the rule, the cap and the order value.

### Fixed

- Rules R034, R022 and R014 now reach every checkout surface, including payment-module overrides.
- Permission checks of the agent payment tools (ACP, AP2, x402) and detection of an MCP endpoint without authentication were tightened.
- The Pending approvals panel no longer brings back a purchase that was already decided and shows the products of the cart; approving or rejecting leaves a confirmation message.

## [2.3.5]

Not published as a separate release; included in 2.3.6. Its notes are not recorded separately: the public README covers 2.3.5 and 2.3.6 together (see 2.3.6).

## [2.3.4] - 2026-10-13

Git tag only, no GitHub release (date of the tag). The notes below are the public README entry that covers 2.3.2 to 2.3.4 together.

### Added

- An optional, read-only webservice key. A consent block on the module settings page lets you grant Trusteed read access to your catalog; it lists exactly what is created, nothing is created until you click, and you can revoke it from the same page.
- The back-office menu now matches the other platforms, with a "Payment methods" entry of its own.

### Changed

- A human checkout is never blocked by a failure on our side (network error, timeout, unreadable response or missing snapshot), even in strict mode. The fallback mode only decides what happens to agent checkouts. An unexpected internal error is handled the same way.
- Stronger verification of the rules snapshot and the signing keys (JWKS): bounded response sizes, a retry limit on key refresh, a safer cache format and stricter token checks (maximum age, critical headers).
- The module now reports its capabilities again every 7 days, not only on a version change, so a quiet store is not treated as inactive.

### Fixed

- Cart line items sent under alternative field names are now recognised, and rule codes are normalised before they are compared.
- Upgrading adds a missing index on the agent carts table, so cleaning up expired carts no longer scans the whole table.

## [2.3.3]

Not published as a separate release; included in 2.3.4. Its notes are not recorded separately (an `upgrade/2.3.3.php` script exists).

## [2.3.2]

Not published as a separate release; included in 2.3.4. Detailed notes from the module README:

### Changed

- A customer without an agent token is never blocked because the rules service or its snapshot is unavailable, or by an unexpected PHP error during the rule check, including in `strict` mode. `strict` now means strict with agents. Your own rules for every checkout, such as the maximum order amount, still apply offline.
- When the rules service does not answer, `strict` now blocks agent orders even when the module holds a cached copy of your rules. Before, that cached copy let agents through, and every successful download of your rules writes it, so it was the usual case. `balanced` and `permissive` still let the agent through, and your own rules for every checkout still apply from the cached copy.
- An agent order is now held in every mode when your signed rules cannot be loaded (service unreachable and no usable cached copy) or fail their signature check. Before, it went through unless the hidden setting `TRUSTEED_CEL_FAIL_CLOSED_ON_UNAVAILABLE` was on and the mode was `strict`; that setting no longer has any effect. Rules whose signature does not verify, even after fetching the signing keys again, are reported as unverifiable (`CEL-SNAPSHOT-INVALID`), not as an outage. Customers without an agent token are never held for these reasons.
- When the module itself fails while checking an order (an unexpected error of ours, or an error from PrestaShop during the check), an agent order is now held in every mode with the code `CEL-INTERNAL-ERROR`, which does not name any of your rules. Before, `balanced` and `permissive` let it through. A customer without an agent token is never blocked for this, in any mode. If the agent token cannot even be read, the order is treated as an agent's.
- When your signed rules cannot be verified, the module already re-downloads the public key list once before giving up. A second failed attempt is now remembered for 60 seconds, so every checkout no longer downloads the key list again.
- The module now refuses a signed-rules or key-list response larger than 4 MiB without verifying it, treats a cached copy whose own expiry date has passed as unavailable, and rejects a signed rules header that carries a `crit` field.
- A signed snapshot of your rules always carries its expiry date (`validUntil`, ISO-8601 with time zone). One that arrives without it, or with one the module cannot read (a number, a relative date such as "tomorrow", an impossible date), is now treated as unavailable, like an expired one. It is never reported as tampered, because its signature did verify. Neither a freshly served copy nor a cached one (the 5-minute cache or the 24-hour offline copy) is used. Before, a missing date meant the copy never expired.

### Fixed

- A valid agent token minted by Trusteed's own contract was rejected. The module required a `jti` claim that the canonical token (the schema, the server verifier and the repository's token generator) does not carry: its single-use identifier is `nonce`. The module now reads `nonce` (16–64 characters, letters, digits, `_` and `-`) as the single-use identifier, both for its local replay check and for the call that stops a token from being used twice; `jti` is only accepted as a legacy alias when `nonce` is absent, and `nonce` wins if both are present and differ. A token with neither, or with a malformed one, is treated as an invalid token and nothing is spent on the server. Strictly tighter than before in one respect: a `jti` between 65 and 128 characters, or a `nonce` outside that alphabet, no longer passes.
- A rule you enable now always reaches the rules service. Only rules R002 to R030 did before, so a store whose only active rule was R001 or R031 and above (for example R035, maximum order value) never had it checked.
- An agent that presents an invalid token is still treated as an agent. Outside `strict` mode it used to be treated like a customer, so agent-only rules did not apply to it. It now reaches the rules service as an agent without a verified identity. For the rules that need a verified agent to fire (R031 agent commerce disabled, R043 approval before an agent checkout, R044 approval of the first orders, R047 customer confirmation), the service's default setting (`CEL_ANONYMOUS_AGENT_RULES_MODE=observe`) only counts in the background which ones would have fired, without blocking; they block that agent once the operator sets it to `enforce`.
- Agent tokens now verify. The rules service sends the agents' public keys as a list and the module only read an older format, so every legitimate agent token was rejected: in `strict` every agent order was blocked, and in the other modes the agent reached the rules service without a verified identity. Because tokens now verify, each one is also checked with the rules service so it cannot be used twice: in `strict` a reused token is blocked (R002), and the order is held if that check cannot be made.
- The agent that placed an order is now recorded with it (used by R023), and only when its token verified and was used for the first time. It was never recorded before.
- The settings page showed `balanced` when no outage mode had been saved, while the module applied `strict`. It now shows the mode actually applied.
- Large rule sets are now read. When your signed rules pass about 50 KB (for example, with many registered agents) the rules service sends them compressed, and the module took them for rules whose signature does not verify; with the change above, every agent with a token would have been held. They are now decompressed only after their signature verifies, and never beyond 2 MB. Rules that still cannot be read, or that declare a compression other than the standard one, are handled as unavailable, not as tampered; before, the latter were read as if they were not compressed.
- An agent token that was already used (replay) no longer identifies the agent to the rules service. Outside `strict` mode it is now sent as an anonymous agent, without its ID or trust score, so an allowlist or the agent's history cannot vouch for a reused token. `strict` still blocks it.

### Security

- An agent token that only arrives in the query string of a link (`?_trusteed_agent_token=...`) no longer turns a person into an agent. The token is read from the POST body of the order (and the cookie), not from the URL. Before, opening such a link made the person an agent for the checks: `R001` in strict, and held on an internal failure.
- The agent-token verifier now rejects a token whose protected header carries a `crit` field (RFC 7515 §4.1.11), even an empty one, as the rules verifier already did: the module understands no critical extensions. Such a token counts as an invalid token.

## [2.3.1] - 2026-09-14

Security fix.

### Fixed

- A request with a malformed agent-token signature could make the module skip every checkout rule instead of rejecting the request. Reported responsibly by Salúa Es-sair. See [GHSA-2j2x-5q52-g48m](https://github.com/Trusteedxyz/agentic-commerce-prestashop/security/advisories/GHSA-2j2x-5q52-g48m).
- The same failure could be triggered by any human checkout, not only agents: a wrong PrestaShop API call meant no merchant rule ever ran on a normal storefront order.

### Added

- Clicking "Upgrade" now actually refreshes the module's core override on disk. Previously only a fresh install did.

## [2.3.0] - 2026-09-09

### Added

- The top-bar badge now has three states. It used to appear only after the module was configured, so installing it and not finishing produced no signal at all. It now warns when setup is unfinished, and warns separately when the store is registered but checkout enforcement is not active.
- If your store URL was already registered under a different install key, the module can prove it controls the domain and recover the store. That case previously had no way out: it asked for a key you never had.

### Fixed

- Auto-registration claimed "credentials configured automatically" after configuring two of the five keys the module uses. It now names what it configured, and warns that enforcement needs two more values auto-registration cannot issue.

## [2.2.4] - 2026-09-03

### Added

- A check that could not run now says why in one of four groups (nothing to do, needs configuration, waiting for data, or one of our own checks failed) instead of one flat list of unexplained grays.
- The panel now shows which of our servers answered your request, a short opaque label. Useful when comparing what you see here with what support sees; it never reveals a hostname or service name.

## [2.2.3] - 2026-08-29

### Added

- Settings now lets you choose which tools your store serves to agents. If you never saved a list, the panel tells you that what you serve is the basic set the platform ships with, not a choice of yours.
- A button to re-run the readiness check without waiting for the daily sweep, and the panel remembers what changed since the previous run.

### Changed

- Our own outages no longer count as your store's mismatches. The panel keeps them separate, because there is nothing you can do about them.

## [2.2.2] - 2026-08-29

### Added

- Every finding carries a link to where it is fixed, and the merchant's own claims (the delivery promise and the rest) appear with the backing each one has.

### Changed

- A store with no run yet reads as "checking" instead of "checked once a day": opening the panel already triggers the first run in the background.

### Fixed

- The agent readiness page shipped without its stylesheet, so the panel rendered unstyled.
- The panel could show its shell in one language and the diagnosis in another. The resolved language now travels with the texts instead of being detected twice.

## [2.2.1] - 2026-08-27

### Fixed

- The Agent Readiness page rendered Home instead. `resolveSection()` validates against an allowlist that `agent-readiness` had never been added to, so it fell back silently.
- Two admin notices (missing configuration, missing assets) were hardcoded in Spanish and shown to every merchant regardless of their admin language. One of them told the merchant to run a build command from a monorepo, which no merchant can do. Both now go through the module translator.

## [2.2.0] - 2026-08-27

### Added

- Agent readiness dashboard. _Can agents find me?_ now ships in the admin panel. It compares what your store advertises with what it actually answers, in 16 checks, and shows all sixteen, not only the ones that fail. A check that could not run says why (store not connected, no delivered orders yet, nothing to compare this time) instead of leaving a gap that reads like a fault.

### Fixed

- The diagnosis was written in Spanish inside the API and shown verbatim, so a merchant with the panel in English read English headings above Spanish findings. The checks now emit language-neutral codes and the text is composed when served, in the language you are using.
- Check C1 ("you advertise tools your store does not serve") counted the full public catalogue as served when no tool list was configured, reporting 46 of 48 answering when the server actually serves 12. It failed in the flattering direction, which is the one this panel exists to catch.
- Check C6 ("you advertise as available something that is switched off") reported a capability as off whenever its flag was unset, even for flags that are on by default. It was a false alarm on every store.

## [2.1.1] - 2026-08-17

### Fixed

- The admin panel bundle (`views/js/admin-spa.js`) shipped unminified: 869 KB / 25,064 lines instead of the 490 KB / 41 lines the documented build command (`pnpm run build:ps`) actually produces. Provenance could not be verified. Rebuilt from source.
- The R047 (ask the buyer to confirm above a threshold) rule had no form field in the admin panel; its parameters existed in the schema but could only be set via the API.

## [2.1.0] - 2026-07-30

### Added

- The module now reports which cart signals this installation can project (`POST /api/v1/enforcement/capabilities`, HMAC-signed, sent once per module version from an already-registered back-office hook). Without it, a rule whose signal never arrives returns `NO_SIGNAL` on every checkout: it passes silently, and the merchant sees a rule in ENFORCE that blocks nothing.

### Fixed

- Rule R036 (max line-item value) read its cap from a parameter named `maxCents`, copied from R035. The canonical name is `maxCentsPerLine`, and it is the only one the merchant panel's strict schema accepts, so the rule could never fire.

### Security

- The agent token verifier treated `exp`, `iat` and `nonce` as optional. Every protection below them (expiry, the 330s lifetime cap, anti-replay) hung off an `isset`, so a token that simply omitted the claim skipped the check: without `exp` it was valid forever, and without `nonce` nothing was deduplicated. All three are now mandatory (`nonce` 16–64 chars), matching the canonical token schema.
- An `iat` in the future is now rejected. Combined with the 330s lifetime cap it gave a sliding window: an `iat` an hour ahead bought an hour of wall-clock validity even though `exp - iat` stayed within the cap.

### Removed

- The offline evaluator's R007 branch. It blocked on `trustScore < 0.3` under a comment that said "high-risk country check", so it did neither what the comment claimed nor what the rule's canonical name means. R007's real signal is cross-merchant abuse state that lives in the backend database, which the offline path cannot reach. Returning ALLOW here is not fail-open over an available signal, because the signal does not exist in this context. The authoritative R007 verdict comes from the server. If you wanted the trust threshold, the rule is R006; if you wanted the country, R014/R019.

## [2.0.1] - 2026-07-23

### Added

- `bin/build-zip.sh` packaging script. The installable `.zip` is now published as a GitHub Release asset, so merchants no longer have to build it themselves.

### Fixed

- Admin SPA bundle rebuilt (dispute-evidence Phase A: the real receipt list is now mounted under My Sales, matching Magento and WooCommerce).

## [2.0.0] - 2026-07-12

**Important:** this release replaces content published in error under `v1.0.0` in this repository. A different, standalone module ("Trusteed Trust Center") was shipped instead of this checkout-enforcement and AgenticTools module. This is the first correct release.

### Added

- An offline safety-valve evaluator that enforces the same universal merchant rules locally when the remote rules-evaluation API is unreachable.
- Self-serve auto-registration (one-click store registration, in addition to the existing manual credential-paste flow).
- The module consolidates Trust Center, Merchant Center, AgenticTools (5 MCP tools) and Checkout Enforcement into a single PrestaShop module (class `Trusteed`, technical name `trusteed`) with 9 admin controllers.

### Changed

- Full technical rebrand from `mcpwebstore`/`Mcpwebstore` to `trusteed`/`Trusteed`: PSR-4 namespace, module technical name, config constants, and the 5 MCP tool names agents call.

### Fixed

- Checkout enforcement was skipped entirely for organic (non-agent) checkouts. Merchant rules such as maximum order amount, blocked countries, and business-hours restrictions never ran unless an agent token was present. These rules now apply to every checkout regardless of agent presence.

## [1.0.0] - 2026-06-29

Published in error: this release shipped a different, standalone module ("Trusteed Trust Center"), not the checkout-enforcement and AgenticTools module of this repository. Superseded by 2.0.0.
