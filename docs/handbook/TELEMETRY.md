# Telemetry (opt-in only)

Owner decision 2026-12-14 (ADR 0007). This file applies to the core plugin. Modules never send telemetry themselves; they only expose error counts to the core.
Source ids `[Sx]` point to [../SOURCES.md](../SOURCES.md).

## 1. Rule

wordpress.org guideline 7: "plugins may not contact external servers without explicit and authorized consent" [S1]. Thus:

- Telemetry is **off** until a site administrator clicks an explicit "Allow" button.
- No pre-checked box. No "Allow" as the default button focus. A "No, thanks" button has the same visual weight.
- When telemetry is off, the code makes **no request at all** (no "opt-out ping", no consent record sent).
- The admin can turn it off at any time with one checkbox in DEXTORA > Settings. The change takes effect at once: the scheduled event is removed.

## 2. Consent points

| Where | What the admin sees |
|---|---|
| Onboarding wizard, separate step "Help improve DEXTORA" | Short text, the full list of data (§3), link to the privacy policy, buttons "Allow" and "No, thanks". |
| DEXTORA > Settings | Checkbox "Share anonymous usage data", same data list, "Show the last sent report" (local copy). |

Own sites and contracted client sites: DEXTORA turns telemetry on at install. For a client site this needs the client's written consent in the service contract (owner confirms the contract clause). The setting stays visible and the client can turn it off.

Stored locally: `dextora_telemetry` option (autoload off): `enabled` (bool), `consent_at` (UTC), `consent_by` (user id, local only), `site_id`, `last_sent_at`.

## 3. Data (allowlist)

| Field | Type | Example |
|---|---|---|
| `schema` | string | `dextora.telemetry.v1` |
| `site_id` | UUID v4, random, made locally at opt-in | `3f0c…` |
| `wp_version` | string | `7.2` |
| `wc_version` | string or null | `11.3.2` |
| `php_version` | string (major.minor) | `8.3` |
| `core_version` | string | `1.0.0` |
| `modules` | array of {`id`, `version`, `enabled`} | |
| `hpos` | bool | |
| `block_checkout` | bool | checkout page uses the Checkout block |
| `locale` | string | `uk` |
| `errors` | map error code → count (last 7 days) | `{"wfp.callback.bad_signature": 3}` |

Never sent: domain, URL, IP, e-mails, user names, customer or order data, amounts, product data, API keys or secrets, log messages or context, file paths, server names, other plugins.

The site id is not derived from the domain or any site data. A new opt-in after an opt-out makes a new site id (proposal for owner).

## 4. Transport

- Schedule: weekly WP-Cron event `dextora_telemetry_send`, registered only while enabled.
- Request: `wp_safe_remote_post()` to the receiving endpoint (owner decides; it can run next to the DEXTORA Assistant service), HTTPS only, JSON body, timeout 5 s, `blocking => false` (fire and forget), no retries.
- No telemetry call on page load or in admin requests.
- The receiving endpoint stores no IP address (owner confirms the server and log configuration).
- A filter `dextora_telemetry_enabled` lets a host force it off (never on).

## 5. Requirements before the first release with telemetry

1. Public privacy policy for the plugins on dextora.agency (owner).
2. Receiving endpoint live, with a retention rule (owner decides).
3. readme.txt of the core: "External services" section with the endpoint host, the data list, the purpose and the privacy link.

## 6. Security gate checks (added to SECURITY.md G1/G2)

| Test | Pass rule |
|---|---|
| No request before consent | Integration test with an HTTP spy: fresh install, run cron, open all admin screens → 0 requests to the telemetry host. |
| No request after opt-out | Opt in, opt out, run cron → 0 requests; scheduled event removed. |
| Payload schema | JSON Schema `packages/test-utils/telemetry.schema.json` with `additionalProperties: false` at every level; test fails on any extra field. |
| Forbidden content scan | Payload built on a site with known domain, e-mail, keys → none of these strings appear. |
| Error map | Keys match `^[a-z0-9_.]+$`; values are integers. |
