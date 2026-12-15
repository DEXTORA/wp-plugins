# Module: DEXTORA Assistant connector (`dextora-assistant`)

| Item | Value |
|---|---|
| Module id | `assistant` |
| Slug / name (ADR 0010) | `dextora-assistant` / DEXTORA Assistant |
| Requires Plugins | `dextora` (WooCommerce optional, needed for catalog features) |
| Markets | `*` |
| Core API | `1.x` minimum |
| Roadmap phase | 9 (ADR 0015) |
| Supports DEXTORA service | DEXTORA Assistant (AI chat and CRM). Page URL: owner confirms (no Assistant page in the sitemap on 2026-12-14; fallback https://dextora.agency/en/services/online-stores/) ([../handbook/BUSINESS-FIT.md](../handbook/BUSINESS-FIT.md)) |
| Threat model (G0) | `docs/threat-models/assistant.md` (to write before code) |
| Status | Draft (scope only) |
| Pricing (ADR 0014) | The plugin is free (GPL-2.0-or-later). The DEXTORA Assistant service is paid separately. No function in the plugin code is locked. |

This file gives the scope and the rules. The detailed contract comes from the DEXTORA Assistant service team before phase 9 starts.

The module is a **full rewrite** (ADR 0005). No code from the current private connector is copied. The current connector was read only to list what the module must do.

## 1. Purpose

The module connects a WordPress site to the DEXTORA Assistant SaaS:

- It puts the chat widget of the service on the site.
- It connects the site to the service account in a secure way.
- It gives the service and a CRM partner of the service a signed API to read and update the WooCommerce catalog.

The AI, conversations and messaging channels run on the service. The plugin does not run AI on the site.

## 2. Scope v1

| Feature | Description |
|---|---|
| Secure connect | The admin clicks "Connect". The plugin starts a claim flow with PKCE (S256) to the service panel. The service returns a shared secret in the response body only. The plugin binds the connection to the home URL. A copy of the site (staging clone) detects the URL change and stops signing until the admin reconnects. |
| Disconnect and rotation | "Disconnect" removes the secret and tells the service. "Rotate secret" makes a new secret; the service accepts the old one for a short overlap time (value from the contract). |
| Request signing | All requests between plugin and service are signed with HMAC-SHA256 with keys derived by HKDF from the shared secret, with a timestamp and a nonce. The plugin checks the signature of every incoming request and response. Clock skew limit and replay window come from the contract. |
| Chat widget | One `<script>` tag of the service loader with the site id and the URL of the context endpoint. Option: pages where the widget is hidden. |
| Cart context | A same-origin endpoint returns a cart summary (items, totals, currency, language) for the widget, with `Cache-Control: no-store`. No personal data unless the shopper is logged in and the contract needs it. |
| Health and heartbeat | A signed health endpoint. A heartbeat every 12 hours via Action Scheduler or WP-Cron, sends versions and feature flags only. |
| Settings from the service | The service defines settings sections. The plugin renders them with the core settings framework and saves them to the service (signed, with version check and conflict handling). |
| Conversations (read only) | A list of conversations and messages from the service, shown in wp-admin. Optional, off when the service turns it off. |
| Catalog API for CRM | Signed REST routes: read products, categories, custom fields; create and update products and variations with idempotency keys and optimistic locks; upload media with content-type check (no SVG); product events (created, updated, deleted) to the CRM with retries. A separate secret per partner. |
| Page cache compatibility | Purge the page cache of popular cache plugins when the widget tag changes. |
| Diagnostics | Local checks, remote checks on click, "send report to support" only on click (opt-in per click). |
| Multilingual | Language of the page for the widget; WPML and Polylang read support for catalog data. |

## 3. Not in v1

- Telegram or other channels on the site.
- Any AI call from the site.
- Any data transfer before the admin clicks "Connect" and accepts the disclosure text.

## 4. wordpress.org rules for this module

- Guideline 6 (serviceware) [S1]: allowed, because the service gives the function. The readme.txt must have an "External services" section: the service name, what data is sent and when, links to the service terms and privacy policy.
- Guideline 7 [S1]: no data goes to the service before the admin connects. The connect screen shows the list of data in plain words.
- Guideline 8 [S1]: the widget loader is the service itself (the chat UI). It is loaded from the service domain only on the front end and only after connect. The admin UI loads no remote code. Owner and service team must confirm this approach with the wordpress.org review team at submission (OPEN-QUESTIONS.md).

## 5. Settings

| Setting | Type | Notes |
|---|---|---|
| Connection status | readonly | connected / not connected / URL mismatch |
| Service region or URL | select | only when the service has more than one; values from the contract |
| Widget on | toggle | default on after connect |
| Hide widget on | multiselect | pages, post types, checkout |
| CRM partner | section | address of the partner, one-time code, status, fingerprint of the secret |
| Custom fields for CRM | multiselect | product meta and ACF fields that the CRM may read and write |
| Debug log | toggle | 24 h auto-off |

## 6. Security notes (input for G0)

Trust boundaries: browser ↔ site (widget, context endpoint), site ↔ service (signed both ways), CRM partner ↔ site (signed, separate key), WP admin ↔ plugin (capability + nonce).

Abuse cases to cover:

- Replay of a signed catalog write.
- A stolen database copy used to sign requests (secrets encrypted; key from wp-config preferred).
- A staging clone that sends events as the live shop.
- SSRF through media `source_url` (use `wp_safe_remote_get`, size limit, content-type check).
- Mass product changes (rate limit, idempotency, audit log in the core log).
- Cache poisoning of the cart context endpoint (`no-store`, no shared cache).

## 7. Order of work

Write the threat model and the contract first (G0). Then build in this order: connect and signing, widget and context, diagnostics, settings from the service, catalog read, catalog write, events, conversations.

## 8. Test plan (outline)

- Contract tests against the service staging with shared test vectors for signatures (vectors computed by an independent implementation).
- Negative tests for every signed route: no signature, wrong signature, old timestamp, reused nonce, wrong partner key.
- Catalog writes: idempotency replay, conflict on old `modified` value, variable products, WPML and Polylang sites.
- Clone detection: change home URL, check that signing stops.
- Uninstall removes options, secrets and scheduled jobs.

## 9. Open questions for the owner

1. The production service URLs and the contract version policy.
2. Will the module be on wordpress.org, or only for direct download to clients? (wordpress.org requires the full rules above.)
3. Who owns the contract document between plugin and service?
4. The text of the data disclosure on the connect screen.
5. Is the CRM partner part of v1 of the public plugin, or a later module version?

## 10. Sources

[S1] wordpress.org Detailed Plugin Guidelines. See [../SOURCES.md](../SOURCES.md).
