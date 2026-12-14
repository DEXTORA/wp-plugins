# Threat model: DEXTORA Delivery for Ukraine (`dextora-ua-delivery`)

<!--
Gate G0 (handbook/SECURITY.md §3). Written before any code of the module.
Update this file when a data flow, an endpoint or an external service changes. The reviewer approves it in a pull request.
-->

| Item | Value |
|---|---|
| Module | `dextora-ua-delivery` (module id `ua-delivery`) |
| Version of this model | 1 |
| Author / reviewer | DEXTORA team / owner or named security reviewer (SECURITY.md §3) |
| Status | Draft. G0 status: **awaiting owner approval** |
| Scope | v1 scope of [../modules/ua-delivery.md](../modules/ua-delivery.md) §2–§13: Nova Poshta (API 2.0), Rozetka Delivery, Meest (openAPI v3.0). Out of scope: Ukrposhta, Nova Post international API (it has webhooks; not used), courier pickup, shop-created returns (spec §2.1) |
| Related | [core.md](core.md) (core threat model), [../handbook/SECURITY.md](../handbook/SECURITY.md), [../handbook/MODULE-API.md](../handbook/MODULE-API.md), ADR [0004](../decisions/0004-security-gates.md) (G4 external review before 1.0), [0010](../decisions/0010-geo-markets-in-slugs-and-catalog.md) |

Source ids `[Sx]` point to [../SOURCES.md](../SOURCES.md). "UNVERIFIED" marks a statement that has no primary confirmation yet. "TODO(spec)" marks an open item that blocks code (§10).

Rating scale, id scheme and layers are the same as in [core.md](core.md). Ids here: `SR-DLV-nn`, `AC-DLV-nn`, `T-DLV-nn`, `RR-DLV-n`.

### Verified API facts used in this model (2026-12-14)

- Nova Poshta API 2.0: endpoints `https://api.novaposhta.ua/v2.0/json/` and `https://api.novaposhta.ua/v2.0/xml/`; the API key comes from the business cabinet (Settings → Security → Create key); the response is always HTTP 200, also for logical errors [S115]. The current official portal does **not** document the print-form URLs, an HTTP 303 answer of `getWarehouses`, or the limit error codes. The spec takes these from an older mirror [S111]. They are UNVERIFIED here (TODO(spec) 1, 2).
- Rozetka Delivery OpenAPI [S112]: Bearer JWT. The token stays active 72 hours after its last use; after that the carrier changes it. `POST /api/auth/login {phone, password}` returns `access_token` and `refresh_token`; `PUT /api/auth/refresh`. Static partner tokens: `POST` and `GET /api/partner/static-token`, `DELETE /api/partner/static-token/{id}`; the spec gives no scope and no expiry for them. **The same bearer token reaches billing endpoints** (`/api/billing/balance`, `/api/billing/invoice/create`, `/api/billing/invoice/payment-url`, `/api/billing/invoice/download`, `/api/billing/logistic/export`) and goods and warehouse endpoints. `GET /api/track/label` returns a base64 PDF inside JSON. No-auth endpoints: `/api/city`, `/api/department`, `/api/track-status`, `/api/carrier`, `/api/track/status-group`, `/api/track/estimated-delivery-date`. COD: `cost > 0` is collected from the recipient at the point; Rozetka adds a commission of 15 UAH + 1.5 % at its points. The spec has no webhooks, no rate limits and no sandbox.
- Meest: only the official 2020 Postman collection [S113]. Username and password auth, token for 86,400 s, 100 requests per minute per user. All Meest facts are UNVERIFIED for the current API (TODO(spec) 8).

### Dependencies on the core

The module relies on these core controls. The core threat model covers them:

- Settings REST route, capability and nonce checks, field sanitisers — SR-CORE-01 … SR-CORE-05; per-section `capability` and `audit` — SR-CORE-45.
- Secrets store for carrier keys, passwords and session tokens — SR-CORE-07, SR-CORE-08, SR-CORE-11.
- Log redaction — SR-CORE-09; HTTP client log line without body — SR-CORE-30.
- HTTP client: `wp_safe_remote_request()`, HTTPS only, size limit, no redirect unless allowed — SR-CORE-29; timeouts and retries — SR-CORE-31; no phone-home — SR-CORE-19.
- JSON only, depth limit, no `unserialize` — SR-CORE-32.
- Rate limit `dextora()->rate_limit()` on `REMOTE_ADDR` — SR-CORE-34.
- Validator `phone_ua()` — SR-CORE-46.
- Order lock `dextora()->orders()->lock()` (MODULE-API.md §8).

## 1. Assets

| Id | Asset | Where | Property to protect |
|---|---|---|---|
| D1 | Carrier credentials: NP API key; Rozetka phone + password, access and refresh tokens, static token; Meest username + password and session token | secrets `dextora_ua_delivery_secrets` | Confidentiality. A leaked Rozetka token also gives billing access (top-up invoices, payment links, transaction export) [S112] |
| D2 | Carrier account and its quota | carrier side | Availability and money: waybills, COD contracts, daily limits, a block of the shop server IP (NP, UNVERIFIED codes) |
| D3 | Recipient personal data: name, phone, city, point or address | order meta `_dextora_dlv_*`, WooCommerce shipping fields, carrier requests | Confidentiality, minimal transfer |
| D4 | Waybill state: number, carrier ref, COD amount, declared value, history | order meta `_dextora_dlv_waybill*`, `_dextora_dlv_status`, `_dextora_dlv_history` | Integrity: a wrong COD amount or a duplicate waybill costs money |
| D5 | Local directory: cities, points, point types and limits | tables `{prefix}dextora_ua_delivery_cities`, `{prefix}dextora_ua_delivery_points` | Integrity (a wrong point sends goods to a wrong place), availability |
| D6 | Labels, waybill print forms, registers (PDF) | carrier response, streamed by the print proxy | Confidentiality (recipient data), integrity |
| D7 | Order status of shipped orders | WooCommerce order | Integrity: automatic "Completed" only from a real "received" status |
| D8 | Settings: sender data, defaults, price mode, status map | options `dextora_ua_delivery_settings` | Integrity |
| D9 | Checkout availability and checkout price | classic and block checkout | Availability; integrity of the shipping price |
| D10 | Background jobs | Action Scheduler actions of the module | Integrity, availability; no personal data or secrets in arguments |

## 2. Actors

| Id | Actor | Trust | Notes |
|---|---|---|---|
| P1 | Site administrator | Trusted | `manage_options`, `manage_woocommerce` |
| P2 | Shop manager | Partly trusted | `manage_woocommerce`, `edit_shop_orders` by WooCommerce defaults (UNVERIFIED, no source id yet). Creates waybills, sets COD. An insider or a stolen account can change COD amounts or recipient data |
| P3 | Customer (logged in) | Untrusted | Own orders only |
| P4 | Guest shopper | Untrusted | Uses checkout and the public directory endpoints |
| P5 | Anonymous attacker or bot | Untrusted | Calls the public directory and autocomplete endpoints at volume; Store API requests |
| P6 | Malicious or vulnerable plugin | Untrusted code in the same process | See RR-CORE-1 |
| P7 | Carrier API (NP, Rozetka, Meest) | Semi-trusted | Its answers are untrusted input: names, addresses, status texts, PDFs, redirects |
| P8 | Network attacker | Untrusted | DNS or TLS attacks against outbound requests |
| P9 | Attacker with a database copy | Untrusted | Reads order meta, directory tables, encrypted secrets without the key |
| P10 | WP-Cron / Action Scheduler runner | Site process | Runs jobs without a logged-in user |

## 3. Data-flow diagram

```mermaid
flowchart LR
    subgraph ZB["Trust zone: browser"]
        SB[Shopper browser]
        AB[Admin / shop manager browser]
    end
    subgraph ZS["Trust zone: WordPress site"]
        DIR["Directory AJAX (public)"]
        AUTO["Street autocomplete proxy (public)"]
        CC[Classic checkout handler]
        SAPI[Store API extension]
        RATE[Shipping rate calculator]
        SYNC[Directory sync job]
        SET[Core settings REST + secrets]
        WB[Waybill actions]
        BULK[Bulk jobs - Action Scheduler]
        PRN[Print proxy]
        POLL[Tracking poll job]
        MAP[Status map]
        OUT[E-mails, My Account, order box]
        PRIV[Privacy exporter / eraser]
        UNI[uninstall.php]
    end
    subgraph ZD["Trust zone: storage"]
        DB[(Order meta, options, secrets)]
        TBL[(Directory tables)]
    end
    subgraph ZX["Trust zone: carriers"]
        NP[Nova Poshta API 2.0]
        RZ[Rozetka Delivery API]
        MS[Meest openAPI]
    end
    SB -- "1. city / point search" --> DIR
    DIR -- "1. read" --> TBL
    SB -- "2. street search" --> AUTO
    AUTO -- "2. cache miss: fixed method" --> NP
    SB -- "3. classic checkout POST" --> CC
    SB -- "3. Store API checkout" --> SAPI
    CC -- "3. validated selection" --> DB
    SAPI -- "3. validated selection" --> DB
    RATE -- "4. price request" --> NP
    RATE -- "4. price request" --> MS
    SYNC -- "5. directory pages" --> NP
    SYNC -- "5. directory pages" --> RZ
    SYNC -- "5. directory pages" --> MS
    SYNC -- "5. prepared writes" --> TBL
    AB -- "6. credentials, sender, defaults (nonce)" --> SET
    SET -- "6. login / token / sender refs" --> RZ
    SET -- "6. sender refs" --> NP
    SET -- "6. auth" --> MS
    SET -- "6. encrypted" --> DB
    AB -- "7. create / update / delete waybill (nonce)" --> WB
    WB -- "7. recipient + parcel data" --> NP
    WB -- "7. recipient + parcel data" --> RZ
    WB -- "7. recipient + parcel data" --> MS
    WB -- "7. waybill meta" --> DB
    AB -- "8. bulk action (nonce)" --> BULK
    BULK -- "8. per order" --> WB
    AB -- "9. print label / waybill / register (nonce)" --> PRN
    PRN -- "9. fetch PDF" --> NP
    PRN -- "9. fetch PDF" --> RZ
    PRN -- "9. fetch PDF" --> MS
    PRN -- "9. PDF stream" --> AB
    POLL -- "10. waybill numbers (+ phone for NP)" --> NP
    POLL -- "10. waybill ids" --> RZ
    POLL -- "10. track numbers" --> MS
    POLL -- "10. status" --> MAP
    MAP -- "10. order status / note" --> DB
    AB -- "11. status map edit (nonce)" --> MAP
    DB -- "12. stored values" --> OUT
    OUT -- "12. escaped HTML, tracking link" --> SB
    PRIV -- "13. export / erase" --> DB
    UNI -- "14. drop tables, delete own data" --> TBL
    UNI -- "14. delete options, secrets, jobs" --> DB
```

Flow list:

| # | Flow | Initiator | Crosses boundary |
|---|---|---|---|
| 1 | City and point search through the public directory AJAX endpoint (local tables only) | P3, P4, P5 | Browser → site |
| 2 | Street autocomplete: local cache first; on a miss, a server call with a fixed NP method (`Address.getStreet` / `searchSettlementStreets`) | P3, P4, P5 | Browser → site → carrier |
| 3 | Checkout: carrier, city, point or address in classic POST or Store API extension data; validation; save to order meta and shipping address lines | P3, P4, P5 | Browser → site → storage |
| 4 | Shipping price at checkout: NP `getDocumentPrice`, Meest `/calculate`, or flat / table (Rozetka has no price API) | site (cart recalculation) | Site → carrier |
| 5 | Directory sync (daily, "Sync now"): cities, points, point types, status lists → staging table → swap | P10, P1 | Carrier → site → storage |
| 6 | Credentials and sender settings: save; NP sender refs on click; Rozetka login, refresh, optional static token; Meest auth | P1 | WP admin → site → carrier |
| 7 | Single waybill actions: create, update, delete, refresh status | P1, P2 | WP admin → site → carrier |
| 8 | Bulk actions: create waybills, print labels, add to register, run as Action Scheduler jobs | P1, P2, P10 | WP admin → site (job) → carrier |
| 9 | Print proxy: labels, waybill forms, registers fetched by the server and streamed to the admin | P1, P2 | WP admin → site → carrier → browser |
| 10 | Tracking polls and automatic order statuses through the status map | P10 | Site → carrier → storage |
| 11 | Status map edit | P1, P2 (capability per §9) | WP admin → site |
| 12 | Render of stored values: e-mails, My Account, thank-you page, admin order box and column, tracking link | site | Site → browser |
| 13 | Personal data export and erase | P1 (WordPress privacy tools) | WP admin → site → storage |
| 14 | Uninstall | P1, WP-CLI | Site → storage |

## 4. Trust boundaries

| Boundary | Crossed by flows | Controls |
|---|---|---|
| Browser → site (public directory and autocomplete endpoints) | 1, 2 | Read-only; typed parameters; `$wpdb->esc_like()` + `prepare()`; result cap; rate limit per IP and session; live-call budget; no carrier method or URL from input (SECURITY.md §9 rules 3, 8, 11) |
| Browser → site (checkout, Store API) | 3 | WooCommerce checkout nonce and Store API rules; server-side validation of every selection against local tables and cart rules; client values for price ignored |
| REST / AJAX / admin-post (module and core) | 6, 7, 8, 9, 11 | Nonce + capability on every action; credentials section `manage_options` + `audit`; order actions `edit_shop_orders` |
| WP admin → site (screens) | 6, 11, 12 | Late escaping per context; secrets shown only as set / not set / last 4 characters |
| Site → carrier APIs | 2, 4, 5, 6, 7, 8, 9, 10 | Fixed host constants; HTTPS with certificate check; core HTTP client (`wp_safe_remote_*`); per-carrier allowlist of methods or paths; timeouts; size limits; redirects off except an allowlist; redacted logs |
| Carrier → site (answers) | 2, 4, 5, 9, 10 | Answers are untrusted: JSON depth limit; NP `success` / `errors` checked, not the HTTP code [S115]; field types and lengths; status codes against known lists; PDF magic check; escape on output |
| Provider → callback | none | No webhooks in NP API 2.0, Rozetka or Meest [S111][S112][S113][S115]. T-DLV-34 checks that the module registers no public write route |
| Site → storage | 3, 5, 7, 10, 13, 14 | `WC_Order` CRUD (HPOS-safe); `$wpdb->insert()` / `prepare()` for directory tables; staging table + swap; exact table names on uninstall |
| Site → background jobs | 5, 8, 10 | Capability and nonce at enqueue; job arguments hold only ids; job re-checks the order; lock per order |

## 5. STRIDE per flow

Columns: Imp = impact, Lik = likelihood (scale in [core.md](core.md)).

### Flow 1 — Public directory search

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 1-S | Spoofing | n/a: the endpoint serves public directory data to anyone | — | — | — | — | — |
| 1-T | Tampering | SQL injection or wildcard abuse through the search text (`%`, `_`, quotes) | H | M | Carrier enum; city ref pattern `[A-Za-z0-9-]{1,64}` (proposal); text trimmed, 2–64 characters; `$wpdb->esc_like()` then `prepare()`; table names from constants | §9 rule 3; T-DLV-09 | L |
| 1-R | Repudiation | n/a: read-only | — | — | — | — | — |
| 1-I | Information disclosure | Endpoint returns more than directory fields (internal columns, other site data) | L | L | Response field allowlist (id, number, type, address, limits); no personal data in the tables | T-DLV-09 | L |
| 1-D | Denial of service | Bot floods the endpoint; full-table scans with short patterns | M | H | Rate limit per IP (`dextora()->rate_limit()`), HTTP 429 after the limit; min 2 characters; result cap 50; indexes on carrier + city + number (proposal); `Cache-Control` for public answers | §9 rule 11; T-DLV-10 | L |
| 1-E | Elevation of privilege | Endpoint proxies arbitrary carrier methods | H | L | The endpoint reads only local tables; no outbound call in flow 1 | T-DLV-09 (HTTP spy = 0 requests) | L |

### Flow 2 — Street autocomplete (live carrier call)

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 2-S | Spoofing | Attacker uses the site as a free, keyed proxy to the NP API | M | H | Only one fixed method per carrier; only `CityRef` (must exist in the local table) and a search text go out; the key is added on the server | T-DLV-06, T-DLV-11 | L |
| 2-T | Tampering | SSRF: input changes host, path, `modelName` or `calledMethod`, or adds properties | H | M | Host and method are constants; request body built from typed fields only; unknown input keys dropped; `wp_safe_remote_post()` [S102] | §9 rule 8; T-DLV-05, T-DLV-06 | L |
| 2-R | Repudiation | n/a | — | — | — | — | — |
| 2-I | Information disclosure | API key in the browser (direct client calls) or in an error text | H | M | No client-side carrier call; errors to the browser are generic | T-DLV-02 | L |
| 2-D | Denial of service | Bot burns the shop's NP quota or triggers an IP block of the shop server (limit codes UNVERIFIED [S115]); waybills then fail | H | M | Cache first (7 days per city + prefix, proposal); min 3 characters; per-IP and per-session limits; daily live-call budget per site (proposal 2,000), after the budget only cache results; back off on any limit error; diagnostics counter | T-DLV-11 | M (RR-DLV-4) |
| 2-E | Elevation of privilege | n/a beyond 2-T | — | — | — | — | — |

### Flow 3 — Checkout selection

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 3-S | Spoofing | n/a: checkout runs with the rights of the shopper | — | — | — | — | — |
| 3-T | Tampering | Direct POST or Store API request with a point id of another city or carrier, an inactive point, a locker for a branch method, or a branch for a locker method | M | H | Server validation on classic (`woocommerce_after_checkout_validation`) and in the Store API extension (extension point TODO(spec) 9): point exists, active, carrier = chosen method, city = chosen city, type allowed by the method | T-DLV-14 | L |
| 3-T2 | Tampering | Locker limits bypassed (spec §4.3: Parcel or Documents only, Cost ≤ 29,000 UAH, 40×60×30 cm, 20 kg, one seat) | M | M | Rules re-checked on the server with cart data; unknown weight or size → module defaults and admin warning (spec §12) | T-DLV-14 | L |
| 3-T3 | Tampering | Client sends a shipping price, a free-shipping flag or a COD flag | H | M | Price from the server rate only (flow 4); COD from the payment method on the server | T-DLV-15, T-DLV-20 | L |
| 3-T4 | Tampering | Over-long or control characters in address fields (house, flat, street) reach carrier requests and print forms | M | M | Length limits (proposal: street 128, house 16, flat 16); control characters stripped; street ref must come from the autocomplete answer or the cache | T-DLV-14 | L |
| 3-R | Repudiation | Shopper denies the chosen point | L | L | Selection stored on the order with a human-readable copy in the shipping address | T-DLV-14 | L |
| 3-I | Information disclosure | Validation error echoes input | L | M | Fixed error texts | T-DLV-14 | L |
| 3-D | Denial of service | Each checkout refresh triggers live price calls | M | M | See 4-D | T-DLV-16 | L |
| 3-E | Elevation of privilege | n/a | — | — | — | — | — |

### Flow 4 — Shipping price at checkout

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 4-S | Spoofing | Network attacker returns a fake price | M | L | HTTPS with certificate check; fixed hosts | T-DLV-05 | L |
| 4-T | Tampering | Carrier error answer (HTTP 200 with `success: false` [S115]) read as price 0 → free shipping | M | M | Treat as failure unless `success` is true and the price is a positive number; on failure use the admin fallback (flat / table) or hide the method; never 0 by accident | T-DLV-08, T-DLV-15 | L |
| 4-R | Repudiation | n/a | — | — | — | — | — |
| 4-I | Information disclosure | Price call sends personal data | L | L | Only city refs, weight, size, declared value, cargo type (spec §10) | T-DLV-25 | L |
| 4-D | Denial of service | Bots recalculate carts to burn the quota; carrier slow → checkout slow | M | M | Cache per carrier + city pair + weight band + value band (proposal 6 h); per-session limit; timeout 5 s (proposal) then fallback | T-DLV-16 | L |
| 4-E | Elevation of privilege | n/a | — | — | — | — | — |

### Flow 5 — Directory sync

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 5-S | Spoofing | Redirect to a non-carrier host serves a fake directory (NP 303 behaviour UNVERIFIED) | H | L | Redirects off by default; when TODO(spec) 2 confirms a redirect, follow one hop, GET only, host in the carrier allowlist, re-checked by `wp_http_validate_url()` | SR-CORE-29; T-DLV-07 | L |
| 5-T | Tampering | Carrier data with HTML, script, SQL-looking text or huge fields | M | M | Prepared inserts; field length limits; types checked; escape on every output (flow 12) | T-DLV-12, T-DLV-13 | L |
| 5-T2 | Tampering | Truncated or empty answer deletes all points | H | M | Write to a staging table; swap only after a complete run and when the new count is ≥ 50 % of the old count (proposal); else keep the last good copy and warn (spec §12) | T-DLV-12 | L |
| 5-R | Repudiation | n/a; sync result in the log | — | — | — | — | — |
| 5-I | Information disclosure | n/a: public directory data | — | — | — | — | — |
| 5-D | Denial of service | Huge answers exhaust memory; "Sync now" spam | M | M | Page size per carrier (NP max 500 per page, spec §7.1); response size limit per page (proposal 5 MB); JSON depth limit; "Sync now" needs nonce + `manage_woocommerce` and a lock; one sync at a time | T-DLV-08, T-DLV-12 | L |
| 5-E | Elevation of privilege | n/a | — | — | — | — | — |

### Flow 6 — Credentials and sender settings

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 6-S | Spoofing | CSRF replaces the NP key or the Rozetka token with the attacker's account (waybills and COD money go to the attacker) | H | M | Core settings route: nonce + capability (SR-CORE-02) | T-CORE-02; T-DLV-04 | L |
| 6-T | Tampering | Shop manager changes credentials, sender counterparty or sender address | H | M | Credentials and sender sections: `capability` = `manage_options`, `audit` = true (MODULE-API.md §6.1, SR-CORE-45); change writes a log line and e-mails the site admin | T-DLV-04 | M (RR-DLV-6) |
| 6-R | Repudiation | Who changed carrier credentials | M | M | Log line with user id (SR-CORE-06) + admin e-mail | T-DLV-04 | L |
| 6-I | Information disclosure | Key, password or token in REST answers, localized script data, HTML, logs, support report, transients | H | M | Secrets store only (SR-CORE-07, SR-CORE-08); session tokens (Rozetka access / refresh, Meest token) are secrets too, never in options or transients in plain text; UI shows set / not set / last 4 characters | T-DLV-01, T-DLV-02, T-DLV-03 | L |
| 6-I2 | Information disclosure | Rozetka token reaches billing and goods endpoints [S112] | H | L | Runtime path allowlist (SR-DLV-06); billing, goods, invoice and partner-token paths are not in it | T-DLV-06 | M (RR-DLV-2) |
| 6-D | Denial of service | Repeated wrong Rozetka logins lock the merchant account (lockout policy UNVERIFIED) | M | L | One login attempt per 10 minutes after a failure (proposal); token refresh order from the spec: call → 401 → refresh → 401 → login [S112] | T-DLV-31 | L |
| 6-E | Elevation of privilege | Sender refs loader called by a low-privilege user to read counterparty data of the shop | M | M | Loader action: nonce + `manage_options`; answers escaped | T-DLV-33 | L |

### Flow 7 — Single waybill actions

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 7-S | Spoofing | CSRF on "Create waybill" or "Delete waybill" | M | M | Nonce per action and order | §9 rule 1; T-DLV-17 | L |
| 7-T | Tampering | Customer or subscriber calls the admin-post / AJAX action | H | M | `edit_shop_orders` | G1 negative tests; T-DLV-17 | L |
| 7-T2 | Tampering | Duplicate waybills: double click, parallel requests, retry after a timeout with an unknown result | M | H | Lock per order; refuse when an active waybill ref exists; no automatic retry of a create; timeout → state "unknown result", admin reconciles before a new create (carrier list call; match field TODO(spec) 4, 7) | T-DLV-18 | L |
| 7-T3 | Tampering | COD amount or declared value differs from the order (bug or insider) | H | M | Default COD and `Cost` from the stored order total in minor units, converted at the boundary; COD only for orders with a COD payment method that are not paid; NP locker `Cost` ≤ 29,000 UAH; a manual change adds an order note with user id, old and new value | §9 rule 6; T-DLV-20 | M (RR-DLV-6) |
| 7-R | Repudiation | Manager denies a waybill create, delete or COD change | M | L | Order note + log line with user id per action | T-DLV-17, T-DLV-20 | L |
| 7-I | Information disclosure | More personal data than needed goes to the carrier; description template leaks data | M | M | Request builders send only the fields the carrier call needs; description placeholders allowlist `{order}` | T-DLV-25 | L |
| 7-D | Denial of service | Carrier error loop on create | L | L | No retry of create; one error note | T-DLV-18 | L |
| 7-E | Elevation of privilege | n/a beyond 7-T | — | — | — | — | — |

### Flow 8 — Bulk jobs

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 8-S | Spoofing | A job runs without a user; anyone who can enqueue a module action gets waybills made | M | L | Capability + nonce at enqueue; job hook names prefixed; the job accepts only arguments it created (job id stored in an option with the user id) | T-DLV-19 | L |
| 8-T | Tampering | Order changed or already shipped between enqueue and run → wrong or duplicate waybill | M | M | Job re-checks: order exists, status qualifies, no active waybill, lock per order | T-DLV-19, T-DLV-18 | L |
| 8-R | Repudiation | Who started the bulk job | L | L | Job record keeps the user id; result report per order | T-DLV-19 | L |
| 8-I | Information disclosure | Names, phones or tokens in Action Scheduler arguments (visible in WooCommerce > Status > Scheduled Actions) | M | M | Arguments hold only order ids, job id and user id | T-DLV-19 | L |
| 8-D | Denial of service | Bulk job hits the carrier daily limit (codes UNVERIFIED) | M | M | Batches; on a limit answer the rest is rescheduled for the next day (spec §12); admin notice | T-DLV-19 | L |
| 8-E | Elevation of privilege | n/a beyond 8-S | — | — | — | — | — |

### Flow 9 — Print proxy

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 9-S | Spoofing | Customer or guest downloads labels with recipient data (IDOR) | H | M | Nonce + `edit_shop_orders`; the request carries order ids only; the user must be able to edit each order | T-DLV-21 | L |
| 9-T | Tampering | Open proxy: request carries a URL, host, waybill ref or register id that is not from the order | H | M | Carrier and ref come only from order meta or the module register record; fixed host; method / path allowlist; no URL from input | T-DLV-21, T-DLV-06 | L |
| 9-R | Repudiation | n/a; print calls logged with user id and order id | — | — | — | T-DLV-21 | L |
| 9-I | Information disclosure | NP print URL with the API key reaches the browser (spec §7.1 says the key is in the path; UNVERIFIED on the current portal [S115]) | H | H | The browser never gets a carrier URL; the server fetches and streams; the URL is never logged with the key | T-DLV-02, T-DLV-21 | L |
| 9-I2 | Information disclosure | PDF cached by a proxy or saved in a public folder | M | M | Stream with `Content-Type: application/pdf`, `Content-Disposition: attachment`, `X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store`; no file in uploads; any temp file deleted after the stream | §9 rule 16; T-DLV-21 | L |
| 9-T2 | Tampering | Carrier answer is HTML, JSON error or a huge body, then served as a PDF | M | M | Check `%PDF-` magic after decode; Rozetka base64 decoded in strict mode; size limit (proposal 10 MB); else error note | T-DLV-21 | L |
| 9-D | Denial of service | Bulk print of many orders | L | M | Max ids per request (carrier limit TODO(spec) 1); lock per user | T-DLV-21 | L |
| 9-E | Elevation of privilege | n/a beyond 9-S | — | — | — | — | — |

### Flow 10 — Tracking polls and automatic statuses

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 10-S | Spoofing | Fake status by DNS or TLS attack marks orders Completed | M | L | HTTPS with certificate check; fixed hosts; no inbound status channel | T-DLV-05, T-DLV-34 | L |
| 10-T | Tampering | Unknown or out-of-order status moves a final order back, or completes an order too early | M | M | Status code checked against the synced list (Rozetka `/api/track-status`, NP code table [S111]); unknown → note only; final WooCommerce statuses never move back; "Completed" only from received codes in the map | T-DLV-23 | L |
| 10-T2 | Tampering | Carrier status text with HTML in an order note (notes can render HTML) | M | M | `esc_html()` on carrier text before the note | T-DLV-13 | L |
| 10-R | Repudiation | Who changed the order status | L | M | Note "by tracking" with the carrier code; history max 20 entries | T-DLV-23 | L |
| 10-I | Information disclosure | Recipient phone in NP tracking requests (`Documents[{DocumentNumber, Phone}]`, spec §7.1) and in logs | M | M | Phone only from the order of that waybill; never logged; debug log body redacted | T-DLV-03, T-DLV-26 | L |
| 10-D | Denial of service | Poll storm on many open orders; quota burn | M | M | Batches (NP max 100 per request, spec §7.1); interval setting (off / 2 h / 6 h); exponential back-off on errors; stop at a final carrier status or after 60 days; one poll chain per site | T-DLV-22 | L |
| 10-E | Elevation of privilege | n/a | — | — | — | — | — |

### Flow 11 — Status map edit

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 11-S | Spoofing | CSRF changes the map | M | M | Core settings route nonce | T-DLV-24 | L |
| 11-T | Tampering | Map points a carrier code to a status that does not exist, or to "Refunded" / "Cancelled" | M | L | Values: enum of registered WooCommerce statuses except refunded and cancelled, or "note only" | T-DLV-24 | L |
| 11-R | Repudiation | Who changed the map | L | L | Audit log line (SR-CORE-06) | T-DLV-24 | L |
| 11-I | Information disclosure | n/a | — | — | — | — | — |
| 11-D | Denial of service | n/a | — | — | — | — | — |
| 11-E | Elevation of privilege | Stored XSS in map labels | M | L | Labels come from the carrier list or WooCommerce; escaped on output | T-DLV-13, T-DLV-24 | L |

### Flow 12 — Render of stored values

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 12-S | Spoofing | Tracking link points to a non-carrier site | M | L | Link = carrier constant base URL + `rawurlencode()` of the waybill number | T-DLV-27 | L |
| 12-T | Tampering | Stored XSS through point names, addresses, status texts, recipient fields in the order box, column, e-mails, My Account | H | M | Late escape by context (`esc_html`, `esc_attr`, `esc_url`) | §9 rule 2; G1 PHPCS `EscapeOutput`; T-DLV-13 | L |
| 12-R | Repudiation | n/a | — | — | — | — | — |
| 12-I | Information disclosure | Waybill and point of one customer shown to another | M | L | WooCommerce ownership of the order page; no module endpoint shows waybill data to the front | T-DLV-27 | L |
| 12-D | Denial of service | n/a | — | — | — | — | — |
| 12-E | Elevation of privilege | n/a beyond 12-T | — | — | — | — | — |

### Flow 13 — Privacy export and erase

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 13-S | Spoofing | n/a: WordPress privacy tools confirm the request by e-mail | — | — | — | — | — |
| 13-T | Tampering | Eraser removes data that the shop must keep for open shipments or COD | M | M | Order meta follows the WooCommerce store setting for order personal data | T-DLV-28 | M (RR-DLV-1) |
| 13-R | Repudiation | n/a | — | — | — | — | — |
| 13-I | Information disclosure | Export misses `_dextora_dlv_*` meta; carriers keep their copies | M | M | Exporter covers all module order meta; readme and privacy text name each carrier and the data set (spec §10) | T-DLV-28 | M (RR-DLV-1) |
| 13-D | Denial of service | Large export | L | L | Paged exporter | T-DLV-28 | L |
| 13-E | Elevation of privilege | n/a | — | — | — | — | — |

### Flow 14 — Uninstall

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 14-S | Spoofing | Direct request to `uninstall.php` | M | M | Exit when `WP_UNINSTALL_PLUGIN` is not defined | T-DLV-29 | L |
| 14-T | Tampering | Uninstall drops wrong tables or order data | H | L | Drop exactly the two directory tables by constant names with `$wpdb->prefix` per site; keep order meta (spec §9) | T-DLV-29 | L |
| 14-R | Repudiation | n/a | — | — | — | — | — |
| 14-I | Information disclosure | Carrier secrets or tokens stay after uninstall | M | L | Delete options, secrets and the module's scheduled actions | T-DLV-29 | L |
| 14-D | Denial of service | n/a | — | — | — | — | — |
| 14-E | Elevation of privilege | n/a | — | — | — | — | — |

## 6. Abuse cases

Template cases AC-1 … AC-3 cover provider callbacks. The module has no callback or webhook (spec §8), so they are n/a. AC-4 maps to AC-DLV-08. AC-5 maps to AC-DLV-01.

| Id | Abuse case | Expected result | Test id |
|---|---|---|---|
| AC-DLV-01 | NP key, Rozetka token or password, Meest password or token visible in HTML, JS data, REST, Store API, order note, e-mail, log or support report | Never | T-DLV-02, T-DLV-03, G2 log redaction test |
| AC-DLV-02 | Bot sends 10,000 directory searches per minute | 429 after the limit; no outbound request | T-DLV-10 |
| AC-DLV-03 | Directory search text `%' OR 1=1 --`, `%%%%`, 10 KB text | No SQL error; input refused or escaped; result cap kept | T-DLV-09 |
| AC-DLV-04 | Bot sends unique street prefixes to burn the NP quota | Live calls stop at the per-IP limit and at the daily budget; cache-only answers after that | T-DLV-11 |
| AC-DLV-05 | Autocomplete request with `calledMethod=InternetDocument.save`, extra `methodProperties`, or a URL parameter | Extra input dropped; only the fixed method goes out | T-DLV-05, T-DLV-06 |
| AC-DLV-06 | Store API checkout with a point id of another city, another carrier, or an inactive point | Error under the field; no order | T-DLV-14 |
| AC-DLV-07 | Cart over the locker limits sends a locker id | Error; lockers hidden | T-DLV-14 |
| AC-DLV-08 | Customer or subscriber calls create / delete waybill, print, bulk or sync actions | 403; no carrier call | T-DLV-17, T-DLV-21, T-DLV-19 |
| AC-DLV-09 | CSRF on "Create waybill" or credentials save | 403; nothing changes | T-DLV-17, T-DLV-04 |
| AC-DLV-10 | Shop manager changes the NP key, sender or Rozetka token | 403; nothing saved. An admin change logs and e-mails the admin | T-DLV-04 |
| AC-DLV-11 | Double click and parallel "Create waybill"; bulk job and single action at the same time | One waybill per order | T-DLV-18 |
| AC-DLV-12 | Create times out with an unknown result | No automatic retry; state "unknown result"; admin sees reconcile step | T-DLV-18 |
| AC-DLV-13 | Order paid online gets COD; COD amount differs from the order total | COD off for paid orders; manual change logged with old and new values | T-DLV-20 |
| AC-DLV-14 | Print request with a waybill ref or URL that is not in the order meta | Ignored; only meta values are used | T-DLV-21 |
| AC-DLV-15 | Carrier answers the print call with HTML or a 50 MB body | Refused; error note; nothing streamed | T-DLV-21 |
| AC-DLV-16 | Carrier answer redirects to `http://169.254.169.254/` or another host | Refused | T-DLV-07 |
| AC-DLV-17 | Directory sync returns an empty or truncated list | Last good copy kept; warning | T-DLV-12 |
| AC-DLV-18 | Point name `<img src=x onerror=…>` from the carrier | Printed as text in checkout, e-mails, order box, notes | T-DLV-13 |
| AC-DLV-19 | Tracking returns "in transit" for a Completed order | Order stays Completed; note only | T-DLV-23 |
| AC-DLV-20 | Unknown carrier status code | Note only; no status change | T-DLV-23 |
| AC-DLV-21 | Rozetka client asked to call `/api/billing/invoice/create` | Refused before the request | T-DLV-06 |
| AC-DLV-22 | Names, phones or tokens in Action Scheduler arguments | Never; only ids | T-DLV-19 |
| AC-DLV-23 | Direct request to `uninstall.php` | Exit; nothing deleted | T-DLV-29 |
| AC-DLV-24 | Wrong Rozetka password entered several times | One login attempt per 10 minutes after a failure | T-DLV-31 |

## 7. Residual risks

| Id | Risk | Why it stays | Proposed acceptance |
|---|---|---|---|
| RR-DLV-1 | Carriers keep recipient data; order meta stays after an erase request when the store keeps order data | Carrier contracts and accounting retention | Privacy text names each carrier; owner accepts |
| RR-DLV-2 | One carrier credential gives full account access: the Rozetka token reaches billing [S112]; NP key scope is not documented (TODO(spec) 3) | Carrier design; no scoped keys documented | Path allowlist, secrets store, `manage_options` section; owner accepts |
| RR-DLV-3 | Admin account compromise changes the carrier account or COD | Admin is trusted by WordPress | Audit log and admin e-mail; owner accepts |
| RR-DLV-4 | Public endpoints still cost server time and some carrier quota | Checkout must work for guests | Limits and live-call budget; owner accepts |
| RR-DLV-5 | A compromised carrier API sends false statuses or false directory data | Third-party system | Final statuses never move back; plausibility check on sync; owner accepts |
| RR-DLV-6 | Shop manager (insider) creates a waybill with a changed COD amount or recipient | Managers need to edit COD for real cases (partial prepayment) | Order note with old and new values; owner accepts |
| RR-DLV-7 | Meest behaviour is based on a 2020 collection | No current docs readable | Meest stays out of code until TODO(spec) 8 closes |

## 8. Review record

| Item | Value |
|---|---|
| Approval | Pending: owner or named security reviewer (SECURITY.md §3) |
| Pull request | Pending |
| G0 status | Awaiting owner approval |
| Spec changes proposed by this model | Credentials and sender sections with `manage_options` + `audit`; runtime path allowlist for Rozetka; live-call budget for autocomplete; staging table for sync; "unknown result" state for waybill create; open items in §10 |
| Next review | When TODO(spec) items close; before Meest code; when a flow or an endpoint changes; G4 external review before 1.0 |

## 9. Security requirements for v1 code

| Id | Requirement | Test | Layer | Gate |
|---|---|---|---|---|
| SR-DLV-01 | Carrier keys, passwords and session tokens (NP key; Rozetka password, access, refresh and static tokens; Meest password and token) are stored only in the secrets store (SR-CORE-08), never in options or transients in plain text; wp-config overrides work. | T-DLV-01: inspect `wp_options` after setup and after a token refresh; no plain value | I | G1 |
| SR-DLV-02 | No carrier credential and no carrier print URL appears in HTML, localized script data, REST or Store API answers, order notes, e-mails or the support report. | T-DLV-02: e2e scan of checkout, product, cart, My Account and admin screens and all module REST answers for the known test key and tokens | E, I | G1 |
| SR-DLV-03 | The HTTP client redacts `apiKey` in the body, `Authorization` and `token` headers, `password`, `refresh_token`, names, phones and addresses before any log write. | T-DLV-03 + G2 log redaction test | U, I | G2 |
| SR-DLV-04 | Credentials and sender settings are in sections with `capability` = `manage_options` and `audit` = true; a change writes a log line with the user id and e-mails the site admin. | T-DLV-04: shop manager save → 403, nothing saved; admin save → log + e-mail; CSRF → 403 | I | G1 |
| SR-DLV-05 | Outbound calls go only to fixed host constants per carrier over HTTPS with certificate check through the core HTTP client; no host, path, URL or method comes from request input. | T-DLV-05: HTTP spy over all flows; hosts ⊂ allowlist | I | G1 |
| SR-DLV-06 | Each carrier client has an allowlist: NP `modelName.calledMethod` pairs of spec §7.1; Rozetka paths of spec §7.2 used by the module (auth login and refresh, city, department, track create / get / patch / delete, track status, label, track-status, status-group, reception); Meest paths of spec §7.3. Any other call is refused before the request. Rozetka billing, goods, invoice and static-token paths are not in the runtime allowlist. | T-DLV-06: unit test per carrier with a forbidden method or path → exception, 0 requests | U | G1 |
| SR-DLV-07 | Redirects are off. A redirect is followed only where TODO(spec) 2 confirms it: GET, one hop, carrier host allowlist, `wp_http_validate_url()` on the new URL. | T-DLV-07: fixtures with 303 to a carrier host, to another host, to a private IP | I | G1 |
| SR-DLV-08 | Every carrier answer is parsed with a size limit and a JSON depth limit. NP answers count as success only when `success` is true and `errors` is empty; the HTTP code alone is not trusted [S115]. | T-DLV-08: fixtures with HTTP 200 + `success: false`, oversized body, deep JSON | U | G1 |
| SR-DLV-09 | Public directory endpoints read only local tables. Parameters are typed: carrier enum, city ref pattern, text 2–64 characters; LIKE uses `$wpdb->esc_like()` + `prepare()`; max 50 results; field allowlist in the answer. | T-DLV-09: injection data provider; HTTP spy = 0 requests | I | G1 |
| SR-DLV-10 | Public endpoints are rate limited per IP (core limiter, `REMOTE_ADDR` per SR-CORE-34); HTTP 429 after the limit. | T-DLV-10 | I | G2 |
| SR-DLV-11 | Street autocomplete calls the carrier only on a cache miss, only with a city ref that exists in the local table, only for text of 3+ characters, within per-IP and per-session limits and a daily live-call budget per site (proposal 2,000); after the budget it answers from cache only. | T-DLV-11 | I | G1 |
| SR-DLV-12 | Directory sync runs only from Action Scheduler or "Sync now" (nonce + `manage_woocommerce`, lock). It writes a staging table with prepared inserts and field length limits, and swaps only after a complete run with a plausible count (≥ 50 % of the old count, proposal). A failure keeps the last good copy; diagnostics warns after 48 h. | T-DLV-12 | I | G1 |
| SR-DLV-13 | Carrier text (cities, points, addresses, status texts, map labels) and recipient fields are escaped in every output context, including order notes. | T-DLV-13: e2e with an XSS payload in fixtures + PHPCS `EscapeOutput` | E | G1 |
| SR-DLV-14 | Classic checkout and the Store API extension validate on the server: the point exists, is active, belongs to the chosen carrier, city and method type; locker rules of spec §4.3 hold for the cart; address fields have length limits and no control characters; a hidden fallback field is validated the same way. | T-DLV-14 | I, E | G1 |
| SR-DLV-15 | The shipping price comes only from the server rate. A carrier failure uses the admin fallback or hides the method; a failure never gives price 0. | T-DLV-15 | U, I | G1 |
| SR-DLV-16 | Live price calls are cached (proposal 6 h per carrier, city pair, weight band and value band), limited per session, and time out (proposal 5 s) to the fallback. | T-DLV-16 | I | G1 |
| SR-DLV-17 | Waybill create, update, delete, refresh, register and print actions need a nonce and `edit_shop_orders`; each writes an order note and a log line with the user id. | T-DLV-17: G1 negative tests (no nonce, wrong nonce, logged out, subscriber, customer) | I | G1 |
| SR-DLV-18 | Waybill create takes a lock per order, refuses when an active waybill ref exists, is never retried automatically, and sets "unknown result" on a timeout until the admin reconciles. | T-DLV-18: 10 parallel requests → 1 carrier call; timeout fixture → no second call | I | G1 |
| SR-DLV-19 | Bulk jobs: capability + nonce at enqueue; arguments hold only order ids, job id and user id; each job re-checks the order and the lock; a carrier limit answer reschedules the rest; a per-order result report. | T-DLV-19 | I | G1 |
| SR-DLV-20 | COD and declared value come from the stored order total in minor units and convert only at the API boundary. COD applies only to orders with a COD payment method that are not paid. NP locker `Cost` ≤ 29,000 UAH. A manual change adds an order note with user id, old and new value. | T-DLV-20 | U, I | G1 |
| SR-DLV-21 | The print proxy takes carrier and refs only from order meta or module register records, uses fixed hosts, checks `%PDF-` after decode (Rozetka base64 strict), limits size (proposal 10 MB), streams with `application/pdf`, `attachment`, `nosniff`, `private, no-store`, stores no file in a public folder and never sends a carrier URL to the browser. | T-DLV-21 | I | G1 |
| SR-DLV-22 | Tracking polls run in batches (NP ≤ 100 per request), at the set interval, with exponential back-off, stop at a final carrier status or after 60 days, and never run on page load. | T-DLV-22 | I | G1 |
| SR-DLV-23 | Automatic statuses: codes are checked against the synced or official list; unknown codes give a note only; final WooCommerce statuses never move back; each change adds a note with the carrier code. | T-DLV-23 | U, I | G1 |
| SR-DLV-24 | The status map accepts only registered WooCommerce statuses (not refunded or cancelled) or "note only"; it saves through the core route with nonce and capability and writes an audit line. | T-DLV-24 | U, I | G1 |
| SR-DLV-25 | Carrier requests carry only the fields that the call needs (spec §10). The description template expands only `{order}`. No e-mail goes to a carrier unless TODO(spec) confirms the field is required. | T-DLV-25: request body snapshot tests per call | U | G1 |
| SR-DLV-26 | Logs and public hooks carry the order id and the waybill number, never names, phones or addresses. | T-DLV-26 + G2 log redaction test | I | G2 |
| SR-DLV-27 | The tracking link is the carrier base URL constant plus the URL-encoded waybill number, shown only where WooCommerce shows the order to its owner or to staff. | T-DLV-27 | U, E | G1 |
| SR-DLV-28 | The privacy exporter returns all `_dextora_dlv_*` order meta; the eraser follows the store setting for order data; readme.txt and the privacy text list each carrier, the data and when it is sent. | T-DLV-28 | I | G1 |
| SR-DLV-29 | `uninstall.php` checks `WP_UNINSTALL_PLUGIN`, drops exactly the two directory tables per site, deletes options, secrets and scheduled actions of the module, and keeps order meta. | T-DLV-29 | I | G1 |
| SR-DLV-30 | On multisite, directory tables, secrets, settings and jobs belong to one blog id. | T-DLV-30 | I | G1 |
| SR-DLV-31 | Rozetka auth: static token when available (TODO(spec) 5); else login with the refresh order of [S112]; one login attempt per 10 minutes after a failure (proposal). | T-DLV-31 | U, I | G1 |
| SR-DLV-32 | Meest token is cached in the secrets store with its expiry and refreshed before expiry; the client throttles to the carrier limit (100 per minute per user, UNVERIFIED). | T-DLV-32 | U | G1 |
| SR-DLV-33 | The NP sender refs loader needs nonce + `manage_options`; answers are escaped. | T-DLV-33 | I | G1 |
| SR-DLV-34 | The module registers no public write route and no webhook receiver; the only public routes are the read-only directory and autocomplete endpoints. | T-DLV-34: route inventory test | I | G1 |

## 10. Open items TODO(spec) that block code

These items are listed in the spec ([../modules/ua-delivery.md](../modules/ua-delivery.md) §16). Code of the affected part waits for each one.

1. TODO(spec): Nova Poshta print forms — the current official portal does not document the print-form URLs or whether the API key is in the path [S115]. Confirm the mechanism, the content type and the max documents per print. Blocks the NP print proxy.
2. TODO(spec): Nova Poshta redirect and limits — confirm whether `getWarehouses` answers with HTTP 303, to which hosts, and the error codes for daily limit, attempt limit and IP block. Blocks NP directory sync and back-off rules.
3. TODO(spec): Nova Poshta key scope and rotation — can the shop make a key with limited rights, or more than one key? Blocks the key rotation steps (G4).
4. TODO(spec): Nova Poshta reconcile after a timeout — which field of `InternetDocument.getDocumentList` carries the shop order number. Blocks SR-DLV-18 reconcile.
5. TODO(spec): Rozetka static token — lifetime, scope, revocation, and whether a merchant can get one without the module storing the password. Blocks Rozetka auth.
6. TODO(spec): Rozetka rate limits, error format and a test environment (not in the spec [S112]). Blocks back-off rules and e2e tests.
7. TODO(spec): Rozetka idempotency of `POST /api/track` and a list filter by `visible_id`. Blocks SR-DLV-18 for Rozetka.
8. TODO(spec): Meest current v3.0 docs — auth, endpoints, tracking status list, rate limit, print answer type, test account, permission for a public plugin [S113]. Blocks all Meest code.
9. TODO(spec): Block checkout extension points for the point selector and Store API validation (spec §4.2, ADR first). Blocks block checkout code.
10. TODO(spec): Owner decision — may CI create and delete real NP test waybills (spec §14 question 2). Blocks the waybill e2e suite (G2).
11. TODO(spec): Carrier terms and privacy URLs for readme.txt (spec §10). Blocks the release (G3), not code.

G0 status: awaiting owner approval
