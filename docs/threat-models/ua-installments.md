# Threat model: DEXTORA Installments for Ukraine (`dextora-ua-installments`)

<!--
Gate G0 (handbook/SECURITY.md §3). Written before any code of the module.
Update this file when a data flow, an endpoint or an external service changes. The reviewer approves it in a pull request.
-->

| Item | Value |
|---|---|
| Module | `dextora-ua-installments` (module id `ua-installments`) |
| Version of this model | 1 |
| Author / reviewer | DEXTORA team / owner or named security reviewer (SECURITY.md §3) |
| Status | Draft. G0 status: **awaiting owner approval** |
| Scope | v1 scope of [../modules/ua-installments.md](../modules/ua-installments.md) §2–§13 for PrivatBank "Оплата частинами" and monobank "Покупка частинами". A-Bank is out of scope: no public API docs [S55]; see §10 |
| Related | [core.md](core.md) (core threat model), [wayforpay.md](wayforpay.md) (same callback pattern), [../handbook/SECURITY.md](../handbook/SECURITY.md) (G4 applies: ship as 0.x until the external review), [../handbook/MODULE-API.md](../handbook/MODULE-API.md) |

Source ids `[Sx]` point to [../SOURCES.md](../SOURCES.md). "UNVERIFIED" marks a statement that has no primary source yet. "TODO(spec)" marks an open item that blocks code (§10).

Rating scale, id scheme and layers are the same as in [core.md](core.md). Ids here: `SR-INST-nn`, `AC-INST-nn`, `T-INST-nn`, `RR-INST-n`.

### Provider facts this model relies on

| Fact | Source |
|---|---|
| PrivatBank signature: `base64( SHA1_binary( password + field1 + field2 + … + password ) )`. Fields are joined with **no separator**. | [S51] |
| PrivatBank create signs `storeId, orderId, amount×100, partsCount, merchantType, responseUrl, redirectUrl, products_string`. Response signs `state + storeId + orderId + token` (success) or `state + storeId + orderId + message` (error). | [S51] |
| PrivatBank callback (POST to `responseUrl`) signs `storeId + orderId + paymentState + message` only. The optional fields `iban`, `info{…}`, `creditAmount`, `advanceAmount` are **not signed**. The callback carries no signed amount. | [S51] |
| PrivatBank `payment/state` with `showAmount=true` returns `amount`. Its response signature covers `state + storeId + orderId + paymentState + message`; `amount` and `refunds[]` are **not signed**. | [S51] |
| PrivatBank `payment/decline` (refund) takes `storeId, orderId, amount` (+ optional `recipientId`) and has **no idempotency key**. | [S51] |
| PrivatBank hold: the shop confirms or cancels a `LOCKED` payment within 14 days. A hold is not a concluded contract; the shop ships after a successful confirm. | [S51] |
| PrivatBank lists the source network `217.117.76.0/24` for firewall allowlists. | [S51] |
| PrivatBank: the callback answer format and the retry policy are **not documented**. | [S51] |
| PrivatBank doc is a Google Doc linked from the bank pages; bank ownership is likely, not proven. | [S50] |
| monobank signature: `Base64( HMAC-SHA256( raw request body bytes, store secret ) )` in the header `signature`; store id in the header `store-id`. Callbacks use the same scheme. | [S52] |
| monobank sends callbacks only for `IN_PROCESS/WAITING_FOR_STORE_CONFIRM` and `FAIL/*`. The QR section of the page also mentions a `SUCCESS/ACTIVE` callback (contradiction). | [S52] |
| monobank callback body: `order_id`, `state`, `order_sub_state`. **No amount.** The expected answer and the retry policy are **not specified**. | [S52] |
| monobank create is idempotent by `store_order_id`. Idempotency of `return` by `store_return_id` is **not covered** on the page (Swagger names the field). | [S52][S53] |
| monobank lists HTTP 429 "request limit exceeded" without numbers. No IP allowlist. No confirm deadline on the page. | [S52] |

### Dependencies on the core

The module relies on these core controls. The core threat model covers them:

- Settings REST route, capability and nonce checks, field sanitisers — SR-CORE-01 … SR-CORE-05.
- Per-section capability and audit in the settings schema — SR-CORE-45.
- Secrets store for the PrivatBank password and the monobank store secret; wp-config override — SR-CORE-07, SR-CORE-08, SR-CORE-11.
- Log and HTTP client redaction — SR-CORE-09, SR-CORE-30.
- HTTP client: `wp_safe_remote_request()`, HTTPS only, size limit, no retry of non-idempotent calls — SR-CORE-29, SR-CORE-31.
- JSON with a depth limit; no `unserialize()` — SR-CORE-32.
- Rate limit `dextora()->rate_limit()` keyed on `REMOTE_ADDR` — SR-CORE-34.
- `dextora()->sign()->equals()` (wraps `hash_equals`) — SR-CORE-35.
- Order lock `dextora()->orders()->lock()` and HPOS-safe meta — MODULE-API.md §8.
- Validator `phone_ua()` — SR-CORE-46.

## 1. Assets

| Id | Asset | Where | Property to protect |
|---|---|---|---|
| I1 | Provider credentials: PrivatBank `storeId` + password; monobank `store-id` + store secret (live and test) | `dextora_ua_installments_secrets` (secrets store); `storeId` / `store-id` in settings | Confidentiality, integrity |
| I2 | Payment state of installment orders | WooCommerce order status; `_dextora_inst_state`, `_dextora_inst_sub_state`, `_dextora_inst_history` | Integrity: an unpaid order must never become paid |
| I3 | Bank order binding | `_dextora_inst_provider`, `_dextora_inst_bank_order_id`, `_dextora_inst_parts`, mode (test / live), amount sent in minor units | Integrity: one bank order maps to exactly one WooCommerce order and one amount |
| I4 | Hold decisions (confirm, cancel, reject) | admin actions → bank | Integrity: a confirm concludes a credit contract and releases money; a wrong confirm or cancel costs the shop money or the sale |
| I5 | Refunds and returns | `payment/decline`, `/api/order/return`; `_dextora_inst_return_ids` | Integrity: no double refund, no refund above the paid amount |
| I6 | Shopper personal data | billing phone (`client_phone` for monobank), name, product data; PrivatBank callback extras `iban`, `info.ownerName`, `info.cardMask` | Confidentiality, minimality |
| I7 | Shopper's bank app and phone | monobank push for each create; PrivatBank optional `sendPhone` push | Availability and trust: no push spam through the shop |
| I8 | Checkout and site availability | classic and block checkout, callback endpoints, Action Scheduler queue | Availability |
| I9 | Widget output and eligibility rules | product page, cart, shortcode, block attributes; settings `<p>_parts_*`, `<p>_amount_*`, `<p>_categories` | Integrity (no XSS, no false terms), availability |
| I10 | Provider quotas and the shop's standing with the bank | rate limits of the bank APIs (monobank 429 [S52]) | Availability |

## 2. Actors

| Id | Actor | Trust | Notes |
|---|---|---|---|
| P1 | Site administrator | Trusted | `manage_options`, `manage_woocommerce` |
| P2 | Shop manager | Partly trusted | `manage_woocommerce`, `edit_shop_orders` by WooCommerce defaults (UNVERIFIED, no source id yet). Confirms holds and refunds; an insider or a stolen account can misuse them |
| P3 | Customer (logged in) | Untrusted | Own orders only |
| P4 | Guest shopper | Untrusted | Places orders; has the order key of own orders |
| P5 | Anonymous attacker or bot | Untrusted | Calls checkout, Store API, callback URLs, the widget block and shortcode render |
| P6 | PrivatBank server | Trusted for its own signed messages only | Sends callbacks from `217.117.76.0/24` [S51]; answers API calls |
| P7 | monobank server | Trusted for its own signed messages only | Sends callbacks with the `signature` header [S52]; answers API calls |
| P8 | Network attacker | Untrusted | Between the site and the bank; DNS tricks |
| P9 | Malicious or vulnerable plugin | Untrusted code in the same process | See RR-CORE-1 |
| P10 | Attacker with a database copy | Untrusted | Reads order meta and options; no `wp-config.php` |
| P11 | Victim phone owner | External | A third person whose phone number an attacker types at checkout |

## 3. Data-flow diagram

```mermaid
flowchart LR
    subgraph ZB["Trust zone: browser"]
        SB[Shopper browser]
        AB[Admin / shop manager browser]
    end
    subgraph ZS["Trust zone: WordPress site"]
        W[Widget: block, hook, shortcode]
        CC[Classic checkout / process_payment]
        SAPI[Store API checkout]
        GW[Gateway: create bank order]
        CB[Callback handlers wc-api]
        POLL[Action Scheduler poll jobs]
        ADM[Order screen actions: check, confirm, reject]
        RF[process_refund]
        SET[Core settings REST]
        OUT[Thank-you page, order box, e-mails, list filter]
        PRIV[Privacy exporter / eraser]
        UNI[uninstall.php]
    end
    subgraph ZD["Trust zone: storage"]
        DB[(Order meta, options, secrets)]
    end
    subgraph ZX["Trust zone: external"]
        PB[PrivatBank payparts2 API]
        MB[monobank u2 API]
        BP[Bank payment page / bank app]
    end
    DB -- "1. settings, product price" --> W
    W -- "1. escaped HTML" --> SB
    SB -- "2. classic POST: gateway, parts" --> CC
    SB -- "3. Store API: paymentMethodData parts" --> SAPI
    CC -- "4. validated order" --> GW
    SAPI -- "4. validated order" --> GW
    GW -- "5. client/validate (phone)" --> MB
    GW -- "6. signed create / hold" --> PB
    GW -- "6. signed create" --> MB
    PB -- "6. signed token" --> GW
    MB -- "6. order_id" --> GW
    GW -- "7. redirect to bank page" --> SB
    SB -- "7. confirms in bank" --> BP
    PB -- "8. signed callback" --> CB
    MB -- "8. signed callback" --> CB
    CB -- "9. state call (truth)" --> PB
    CB -- "9. state call (truth)" --> MB
    POLL -- "9. scheduled state call" --> PB
    POLL -- "9. scheduled state call" --> MB
    CB -- "10. status update under lock" --> DB
    POLL -- "10. status update under lock" --> DB
    AB -- "11. confirm / cancel / reject (nonce)" --> ADM
    ADM -- "11. signed call" --> PB
    ADM -- "11. signed call" --> MB
    AB -- "12. refund" --> RF
    RF -- "12. decline / return" --> PB
    RF -- "12. decline / return" --> MB
    AB -- "13. credentials, limits (REST, nonce)" --> SET
    SET -- "13. sanitised settings, encrypted secrets" --> DB
    DB -- "14. stored values" --> OUT
    OUT -- "14. escaped HTML / e-mail" --> SB
    PRIV -- "15. export / erase" --> DB
    UNI -- "16. delete own options, secrets, jobs" --> DB
```

Flow list:

| # | Flow | Initiator | Crosses boundary |
|---|---|---|---|
| 1 | Widget render: "from X ₴ × N" on product page, cart, block, shortcode | P3, P4, P5 (page view) | Storage → site → browser |
| 2 | Classic checkout POST with the gateway id and the parts count | P3, P4, P5 | Browser → site |
| 3 | Block checkout: Store API request with `paymentMethodData` (parts count) [S7] | P3, P4, P5 | Browser → site (REST) |
| 4 | Server re-check of eligibility (amount, currency, products, parts, phone) before any bank call | site | Inside site |
| 5 | monobank client check `/api/v2/client/validate {phone}` → `{found}` [S53] | site (during place order) | Site → monobank |
| 6 | Create bank order: PrivatBank `payment/create` or `payment/hold`; monobank `/api/order/create`; response check | site | Site → bank → site |
| 7 | Shopper goes to the PrivatBank page `payment?token=…` or confirms in the monobank app; return to `redirectUrl` / thank-you page | P3, P4 | Site → browser → bank |
| 8 | Bank callback: PrivatBank POST to `responseUrl`; monobank POST to `result_callback` | P6, P7, P5 (forged) | Provider → callback |
| 9 | State call: after each valid callback, and by scheduled polls (PrivatBank `payment/state`; monobank `/api/order/state`) | site | Site → bank → site |
| 10 | Status update of the order under a lock | site | Site → storage |
| 11 | Hold decisions: PrivatBank `payment/confirm`, `payment/cancel`, `payment/reject`; monobank `/api/order/confirm`, `/api/order/reject`; also auto-confirm on "Completed" when `<p>_confirm_mode` says so | P1, P2 | WP admin → site → bank |
| 12 | Refund: PrivatBank `payment/decline`; monobank `/api/order/return` with `store_return_id` | P1, P2 | WP admin → site → bank |
| 13 | Settings and secrets save | P1 (credentials), P2 (limits, if allowed) | WP admin → site (REST) |
| 14 | Render of stored values: thank-you page, admin order box, orders list filter, e-mails | site | Site → browser / mail |
| 15 | Personal data export and erase | P1 | WP admin → storage |
| 16 | Uninstall | P1, WP-CLI | Site → storage |

## 4. Trust boundaries

| Boundary | Crossed by flows | Controls |
|---|---|---|
| Browser → site (checkout, Store API, widget render) | 1, 2, 3, 7 | Server-side validation of gateway, parts and eligibility on both checkouts; WooCommerce checkout nonce and Store API rules; late escaping; rate limit on bank-order creation per IP and per phone; return page never changes status |
| REST / AJAX / admin-post (module and core) | 11, 12, 13 | Core settings route (SR-CORE-01 … 05); per-section `manage_options` for credentials (SR-CORE-45); admin actions with nonce + `edit_shop_orders` + confirm dialog; order lock |
| WP admin → site (screens) | 11, 12, 14 | Escaping by context; buttons shown only for the matching bank state; fresh state call before any hold decision |
| Site → outbound APIs (PrivatBank, monobank) | 5, 6, 9, 11, 12 | Fixed hosts as constants per mode; `wp_safe_remote_request()`, HTTPS with certificate check, timeouts, size limit; signed requests; response signature check where the bank signs it; no retry of non-idempotent calls; redacted log; back-off on 429 |
| Provider → callback | 8 | Raw body ≤ 64 KB; signature check with `hash_equals` before any parse or lookup; `storeId` / `store-id` exact match; callback is a trigger only — the state call decides; idempotency; final states never move back; rate limit on invalid requests; no IP check (source range documented only) |
| Site → storage | 10, 15, 16 | `WC_Order` CRUD only [S7]; order lock; minimal personal data; exact deletes on uninstall |
| Site → shopper's bank app | 5, 6 | Push only from a validated place-order request; rate limit per phone and per IP; no `sendPhone` in v1 (proposal) |

## 5. STRIDE per flow

Columns: Imp = impact, Lik = likelihood (scale in [core.md](core.md)).

### Flow 1 — Widget render

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 1-S | Spoofing | Widget suggests terms that the bank does not offer ("0 % interest") | M | M | Fixed text "from X ₴ × N. Final terms in the bank app" (spec §2.2); no interest or fee claims; wording approved by the owner and banks (TODO(spec) 6) | T-INST-01 | M (wording not yet approved) |
| 1-T | Tampering | Stored or reflected XSS through shortcode attributes, block attributes, product name or setting text | H | M | Shortcode and block attributes: provider from an allowlist, parts and price as integers; all output escaped by context; React component renders text only | SECURITY.md §9 rule 2; T-INST-02 | L |
| 1-R | Repudiation | n/a: display only | — | — | — | — | — |
| 1-I | Information disclosure | Widget data or block data leak a secret or a store id | M | L | Widget gets only provider id, parts range, min and max amount; no credentials, no store id | SR-CORE-07; T-INST-03 | L |
| 1-D | Denial of service | Widget calls a bank API on each page view | M | M | Monthly amount is local math (`ceil( price / parts )`, spec §2.2); 0 outbound requests on product, cart and shop pages | T-INST-04 (HTTP spy) | L |
| 1-E | Elevation of privilege | n/a | — | — | — | — | — |

Note A — bank logos ship in the zip only after bank permission (TODO(spec) 7). No remote images, scripts or fonts (SECURITY.md §9 rule 5).

### Flow 2 — Classic checkout input

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 2-S | Spoofing | Shopper picks a gateway that the cart does not allow (excluded product, amount outside limits) by a direct POST | M | H | Server repeats every eligibility rule in `is_available()` and in `process_payment()` | T-INST-05 | L |
| 2-T | Tampering | Parts count out of range, not an integer, or above the per-product maximum | M | H | Integer parse; range = intersection of provider limits (PrivatBank 1–25 [S51]), settings, and the per-product maximum; else checkout error | T-INST-06 | L |
| 2-T2 | Tampering | Phone in a wrong format reaches monobank | L | H | `phone_ua()` normalises to `+380…` and rejects others with a fixed error text (spec §4.1) | SR-CORE-46; T-INST-07 | L |
| 2-R | Repudiation | Shopper denies the chosen parts count | L | L | Parts stored in order meta at create; bank keeps its own record | T-INST-08 | L |
| 2-I | Information disclosure | Error texts echo input | L | M | Fixed error texts | T-INST-09 | L |
| 2-D | Denial of service | See 6-D (bank-order spam) | — | — | — | — | — |
| 2-E | Elevation of privilege | n/a | — | — | — | — | — |

### Flow 3 — Block checkout (Store API `paymentMethodData`)

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 3-S | Spoofing | n/a beyond 2-S | — | — | — | — | — |
| 3-T | Tampering | Direct Store API request with parts = 0, 99, `"3; DROP"`, an array, or a gateway id of a disabled provider | M | H | Same server checks as flow 2 in `process_payment()` (the legacy path runs for block orders too [S7]); the React selector is UX only | T-INST-10 | L |
| 3-T2 | Tampering | Client sends an amount, currency or product list in `paymentMethodData` | H | M | Ignored. Amount, currency and products come only from the stored order (`dextora()->money()`, minor units); currency must be UAH (spec §12) | §9 rule 6; T-INST-11 | L |
| 3-R | Repudiation | Same as 2-R | — | — | — | T-INST-08 | L |
| 3-I | Information disclosure | Same as 2-I | — | — | — | T-INST-09 | L |
| 3-D | Denial of service | See 6-D | — | — | — | — | — |
| 3-E | Elevation of privilege | n/a | — | — | — | — | — |

### Flow 4 — Server re-check before the bank call

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 4-T | Tampering | Cart changes between widget view and order (race): excluded product added, total below minimum | M | M | Eligibility is checked on the final `WC_Order` object inside `process_payment()` | T-INST-05 | L |
| 4-T2 | Tampering | Amount sent to the bank differs from the order total by float rounding | H | M | Integer minor units; PrivatBank `amount×100` without a separator [S51]; monobank `total_sum` per the Swagger format [S53] (format UNVERIFIED, TODO(spec) 4); the sent amount in minor units is stored on the order | §9 rule 6; T-INST-12 | L |
| 4-S, 4-R, 4-I, 4-D, 4-E | — | n/a: internal step | — | — | — | — | — |

### Flow 5 — monobank client check

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 5-S | Spoofing | n/a | — | — | — | — | — |
| 5-T | Tampering | n/a: read-only call | — | — | — | — | — |
| 5-R | Repudiation | n/a | — | — | — | — | — |
| 5-I | Information disclosure | Phone enumeration: an attacker uses the shop to learn whether numbers have a monobank account (AC-INST-08) | M | H | No standalone endpoint. The call runs only inside a place-order request that passed WooCommerce validation, once per order. Rate limit per IP (5 per hour, proposal) and per phone hash. The shopper sees one generic text for "not found" and for errors | SR-CORE-34; T-INST-13 | M (a slow enumeration stays possible; RR-INST-4) |
| 5-D | Denial of service | Many checks burn the shop's monobank quota (429 [S52]) | M | M | Same limits; back-off on 429 | T-INST-13 | L |
| 5-E | Elevation of privilege | n/a | — | — | — | — | — |

Note B — whether to call `client/validate` at all is TODO(spec) 5. Without it, a missing client ends as `FAIL/CLIENT_NOT_FOUND` after create.

### Flow 6 — Create bank order

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 6-S | Spoofing | DNS or TLS attack returns a fake token or a fake redirect host | H | L | Fixed hosts per provider and mode as constants (PrivatBank `payparts2.privatbank.ua` [S51]; monobank `u2.monobank.com.ua`, sandbox `u2-demo-ext.mono.st4g3.com` [S52]); HTTPS with certificate check; PrivatBank response signature `state + storeId + orderId + token` checked with `hash_equals` [S51] | SR-CORE-29; T-INST-14 | L |
| 6-T | Tampering | Separator-less PrivatBank signature: two different field sets give the same string (for example `storeId="AB", orderId="C1"` vs `"A","BC1"`) | M | L | The module builds `orderId` from a fixed pattern `[A-Za-z0-9-]{1,50}` with a constant prefix and the attempt number; `storeId` must equal the setting exactly before any signature check; product names are trimmed text; one builder function with doc test vectors (TODO(spec) 3) | T-INST-15 | L |
| 6-T2 | Tampering | Duplicate bank orders for one WooCommerce order (double click, retry) | M | M | monobank `store_order_id` is idempotent [S52]; PrivatBank `orderId` = order number + attempt; attempt counter increases only after a final failure; order lock during create | T-INST-16 | L |
| 6-R | Repudiation | Shop cannot prove what it sent | M | L | Order note with provider, bank order id, parts, amount in minor units, request id | T-INST-08 | L |
| 6-I | Information disclosure | Request body (phone, products) or signature in logs | M | M | Core redaction list covers `signature`, `password`, `phone`, `token`, `iban` (MODULE-API.md §8); module adds `client_phone`, `store-id`, `ownerName`, `cardMask` | SR-CORE-09; T-INST-17 | L |
| 6-D | Denial of service | Bot places many installment orders: each makes a bank order and, for monobank, a push to the phone owner (AC-INST-09); bank quota spent | M | H | Rate limit on bank-order creation: per IP 5 per hour and per phone 3 per hour (proposal); no `sendPhone` push for PrivatBank in v1 (proposal); back-off on 429 | SR-CORE-34; T-INST-18 | M (RR-INST-4) |
| 6-E | Elevation of privilege | n/a | — | — | — | — | — |

### Flow 7 — Shopper at the bank and return

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 7-S | Spoofing | Return to `redirectUrl` / thank-you page with fake query values marks the order paid | H | H | The return page never changes the status. Only flows 9–10 do | T-INST-19 | L |
| 7-T | Tampering | Open redirect: token or host from input | M | L | Redirect URL = constant PrivatBank host + `payment?token=` + `rawurlencode( token )`; the token comes only from the signed create response | §9 rule 12; T-INST-14 | L |
| 7-R | Repudiation | n/a | — | — | — | — | — |
| 7-I | Information disclosure | Thank-you page of another order shows bank data | M | L | WooCommerce order key check; module output only on the order's own page | T-INST-20 | L |
| 7-D | Denial of service | Status polling from the thank-you page loads the bank | L | M | The page polls the site only (order key required, max 60 s); the site reads stored state, no bank call per page poll | T-INST-21 | L |
| 7-E | Elevation of privilege | n/a | — | — | — | — | — |

### Flow 8 — Bank callback

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 8-S | Spoofing | Forged callback marks an unpaid order as paid (AC-1) | H | H | PrivatBank: `storeId` exact match, then signature `password + storeId + orderId + paymentState + message + password` [S51]; monobank: HMAC-SHA256 over the **raw** body from the `signature` header, checked before `json_decode` [S52]; compare with `sign()->equals()`; missing header or field → reject. In both cases the callback is only a trigger: the status comes from the state call (flow 9) | SR-CORE-35; T-INST-22 | L |
| 8-S2 | Spoofing | IP check used as the control; a proxy header fakes the source | M | M | No IP check in code. The PrivatBank range `217.117.76.0/24` [S51] goes into the docs for firewall rules only | T-INST-23 | L |
| 8-T | Tampering | Replay of an old valid callback (no timestamp or nonce in either scheme) (AC-2) | H | M | The state call decides the status; same state → no change; final states never move back; history keeps the last 20 events | T-INST-24 | L |
| 8-T2 | Tampering | Out-of-order callbacks (`FAIL` after `SUCCESS`, `WAITING_FOR_STORE_CONFIRM` after `ACTIVE`) | H | M | Final-state rule + state call; a conflict adds a note and an admin warning | T-INST-25 | L |
| 8-T3 | Tampering | Amount or currency mismatch (AC-3): PrivatBank callback amounts (`creditAmount`, `advanceAmount`) are unsigned; monobank callbacks carry no amount | H | M | Never read an amount from a callback. PrivatBank: `payment/state` with `showAmount=true` over TLS; `amount` must equal the stored sent amount and the current order total in minor units [S51]. monobank: no amount in callback or state; the bank order is bound to the signed create body; the current order total must still equal the stored sent amount. Mismatch → On hold, note "amount mismatch", admin e-mail, no `payment_complete()` | §9 rule 6; T-INST-26 | L |
| 8-T4 | Tampering | Callback for a test-mode order while live mode is on (or the reverse) | M | M | Mode stored on the order at create; the handler uses the credentials of that mode; `storeId` must match that mode | T-INST-27 | L |
| 8-R | Repudiation | Bank or shop disputes a status change | M | L | Order note per change with provider, state, sub-state, request id; log line | T-INST-08 | L |
| 8-I | Information disclosure | Callback extras stored or logged: client `iban`, `info.ownerName`, `info.cardMask`, contract text in `message` [S51] | M | M | Store only state, sub-state and bank order id; drop `iban` and `info`; redact before debug logs | SR-CORE-09; T-INST-17 | L |
| 8-I2 | Information disclosure | Error answer reveals why the check failed | L | M | Same short body for all rejects; details in the log | T-INST-22 | L |
| 8-D | Denial of service | Flood of invalid callbacks; large bodies; valid callbacks used to trigger many state calls | M | M | Body ≤ 64 KB; rate limit on invalid requests per IP (core); a state call only after a valid signature, max 1 per order per 60 s (proposal); `Cache-Control: no-store` | SR-CORE-34; T-INST-28 | L |
| 8-E | Elevation of privilege | n/a: no capability derived from the callback | — | — | — | — | — |

Note C — the answer that each bank expects (status code, body) and the retry policy are not documented [S51][S52]: TODO(spec) 1 and 2. Until then the handler answers HTTP 200 with an empty JSON object on accepted and duplicate callbacks, and HTTP 400 on a bad signature (UNVERIFIED that the banks retry on 400).

### Flow 9 — State call and scheduled polls

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 9-S | Spoofing | Fake state answer through a network attack | H | L | Fixed hosts, HTTPS with certificate check; PrivatBank answer signature `state + storeId + orderId + paymentState + message` checked [S51] (it does not cover `amount`; TLS protects it) | SR-CORE-29; T-INST-29 | L |
| 9-T | Tampering | Unknown `state` / `paymentState` value | M | L | Allowlist maps (spec §6.1, §6.2); unknown → note + warning, no change | T-INST-30 | L |
| 9-R | Repudiation | n/a: same as 8-R | — | — | — | T-INST-08 | L |
| 9-I | Information disclosure | Same as 8-I | — | — | — | T-INST-17 | L |
| 9-D | Denial of service | Poll storm: many open orders, duplicate jobs, no stop condition; bank 429 | M | M | One scheduled job per order (check before schedule); schedule: every 5 min for 1 h, hourly for 24 h, daily until final or 15 days (spec §6.2, proposal); global cap per run (proposal 50 orders); back-off on 429; stop on final state | T-INST-31 | L |
| 9-D2 | Denial of service | Bank down: jobs pile up | L | M | Timeout 15 s; no unbounded retries (spec §11); jobs reschedule by the plan only | SR-CORE-31; T-INST-31 | L |
| 9-E | Elevation of privilege | Action Scheduler job arguments changed in the database to poll or update another order | M | L | Job argument = order id only; the job re-reads provider, bank order id and mode from order meta; P10 / P9 can already change orders | T-INST-32 | L |

### Flow 10 — Status update

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 10-T | Tampering | Callback and poll race: double `payment_complete()`, double stock change | M | M | `orders()->lock()`, re-read the order, apply the map, unlock; `payment_complete()` only from a non-paid status | T-INST-33 (I: parallel callback + poll) | L |
| 10-T2 | Tampering | Setting "order status after bank approval" set to an unsafe value | M | L | Allowlist: processing or completed | T-INST-34 | L |
| 10-T3 | Tampering | Shop ships before the hold is confirmed (PrivatBank `LOCKED` is not a contract [S51]) | H | M | `LOCKED` and `WAITING_FOR_STORE_CONFIRM` map to On hold, never to Processing; admin notice "confirm before you ship" | T-INST-35 | L |
| 10-S, 10-R, 10-I, 10-D, 10-E | — | Covered by flows 8 and 9 | — | — | — | — | — |

### Flow 11 — Hold decisions (confirm, cancel, reject)

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 11-S | Spoofing | CSRF makes the admin confirm or cancel a hold (AC-INST-04) | H | M | Nonce per action and order; confirm dialog | §9 rule 1; T-INST-36 | L |
| 11-T | Tampering | Customer, subscriber or a role without `edit_shop_orders` calls the action (AC-4) | H | M | `edit_shop_orders` check on every action | G1 negative tests; T-INST-36 | L |
| 11-T2 | Tampering | Confirm in a wrong state (order cancelled, refunded, amount changed, hold already final); double click | H | M | Fresh state call first; confirm only when the bank state is `LOCKED` (PrivatBank) or `IN_PROCESS/WAITING_FOR_STORE_CONFIRM` (monobank) and the amount check passes; order lock; one call | T-INST-37 | L |
| 11-T3 | Tampering | Auto-confirm on "Completed" fires when another plugin or a bulk edit sets Completed | H | M | Default `<p>_confirm_mode` = manual (proposal; TODO(spec) 8); auto mode runs the same checks as 11-T2 and writes the user id or "system" in the note | T-INST-38 | M |
| 11-R | Repudiation | Manager denies the confirm or cancel | M | M | Order note + log line with user id, action, bank answer | T-INST-36 | L |
| 11-I | Information disclosure | n/a | — | — | — | — | — |
| 11-D | Denial of service | Hold expires (14 days PrivatBank [S51]; monobank `CONFIRM_TIME_EXPIRED` [S52]) | M | M | Admin reminders on day 7 and day 12 (spec §12, proposal); orders list filter "Awaiting bank confirmation" | T-INST-39 | L |
| 11-E | Elevation of privilege | Confirm or reject call is non-idempotent; the HTTP client retries it | H | L | `retry_safe => false`; a timeout shows "Unknown result, check status"; the admin uses "Check status" | SR-CORE-31; T-INST-40 | L |

### Flow 12 — Refund

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 12-S | Spoofing | CSRF or low-privilege refund | H | M | WooCommerce refund UI rules (nonce, `edit_shop_orders`) and a module re-check in `process_refund()` | T-INST-41 | L |
| 12-T | Tampering | Double refund: PrivatBank `payment/decline` has no idempotency key [S51]; a retry after a timeout refunds twice (AC-INST-06) | H | M | No automatic retry; timeout → `WP_Error` "Unknown result, check status before retry"; before a new refund, `payment/state` with `showRefund=true` lists `refunds[]` [S51] and the module shows them | T-INST-42 | L |
| 12-T2 | Tampering | monobank return retried with a new `store_return_id` refunds twice | H | M | One random `store_return_id` per WooCommerce refund, stored before the call; a retry reuses it only after monobank confirms idempotency (TODO(spec) 9); else no retry | T-INST-43 | M (until confirmed) |
| 12-T3 | Tampering | Refund above the paid amount or on an unpaid order | H | L | Amount ≤ order total − refunded (WooCommerce) and ≤ bank amount − bank refunds; refund only from a paid state; monobank `/api/order/check/paid` before return when needed [S53] | T-INST-44 | L |
| 12-R | Repudiation | Who refunded | M | L | WooCommerce refund record + order note with user id and bank answer | T-INST-41 | L |
| 12-I | Information disclosure | n/a | — | — | — | — | — |
| 12-D | Denial of service | n/a | — | — | — | — | — |
| 12-E | Elevation of privilege | n/a beyond 12-S | — | — | — | — | — |

### Flow 13 — Settings and secrets

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 13-S | Spoofing | CSRF changes credentials | H | M | Core settings route: nonce + capability (SR-CORE-02) | T-INST-45 | L |
| 13-T | Tampering | Shop manager swaps `storeId` and password to the attacker's store: shoppers pay the wrong merchant | H | M | Credential and mode sections need `manage_options` with `audit` on (SR-CORE-45); change writes a log line and sends an admin e-mail | T-INST-46 | M (admin compromise; RR-INST-3) |
| 13-T2 | Tampering | Limits outside provider ranges (parts 0 or 30, amount below the bank minimum) | M | M | Number fields with min/max from spec §3 and §7; save fails as a whole on one bad field | SR-CORE-05; T-INST-47 | L |
| 13-T3 | Tampering | Test mode on in production; live keys used in test | M | M | Banner on all module screens and on the order box when test mode is on; live and test secrets in separate fields | T-INST-27 | L |
| 13-R | Repudiation | Who changed credentials | M | M | Log line with user id (SR-CORE-06) + admin e-mail | T-INST-46 | L |
| 13-I | Information disclosure | Password or secret shown in UI, REST, page source, support report | H | L | Secrets store; UI shows set / not set and last 4 characters; wp-config override | SR-CORE-07; T-INST-48 | L |
| 13-I2 | Information disclosure | Database copy reveals secrets (P10) | H | L | libsodium encryption, `DEXTORA_ENCRYPTION_KEY` recommended | SR-CORE-08 | M (key from salts; RR-CORE) |
| 13-D | Denial of service | n/a | — | — | — | — | — |
| 13-E | Elevation of privilege | n/a beyond 13-T | — | — | — | — | — |

### Flow 14 — Render of stored values

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 14-T | Tampering | Stored XSS through bank `message`, state strings or sub-state in the order box, notes, list column, e-mails | H | M | Bank strings are data: length limit 500, control characters removed, escaped by context | §9 rule 2; T-INST-49 | L |
| 14-I | Information disclosure | Orders list filter "Awaiting bank confirmation" builds raw SQL | M | L | WooCommerce order query with meta args; no raw SQL | §9 rule 3; T-INST-50 | L |
| 14-I2 | Information disclosure | Customer e-mail shows internal bank data | L | L | Customer sees provider, parts and a generic status text only | T-INST-20 | L |
| 14-S, 14-R, 14-D, 14-E | — | n/a | — | — | — | — | — |

### Flow 15 — Privacy export and erase

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 15-I | Information disclosure | Export misses module data | L | M | Exporter lists provider, parts, bank order id, state (MODULE-API.md §12) | T-INST-51 | L |
| 15-T | Tampering | Eraser removes the bank order id that the shop needs for a refund or dispute | M | M | Eraser follows the WooCommerce store setting for order personal data; the module stores no phone or IBAN of its own | T-INST-51 | M (RR-INST-5) |
| 15-S, 15-R, 15-D, 15-E | — | n/a | — | — | — | — | — |

### Flow 16 — Uninstall

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 16-S | Spoofing | Direct request to `uninstall.php` | M | M | Check `WP_UNINSTALL_PLUGIN` | T-INST-52 | L |
| 16-T | Tampering | Uninstall deletes order meta, or leaves poll jobs that call the bank later | M | L | Keep order meta (MODULE-API.md §13); delete options and secrets; unschedule all module jobs | T-INST-52 | L |
| 16-I | Information disclosure | Secrets stay after uninstall | M | L | Secrets deleted | T-INST-52 | L |
| 16-R, 16-D, 16-E | — | n/a | — | — | — | — | — |

## 6. Abuse cases

Template cases map as follows: AC-1 → AC-INST-01, AC-2 → AC-INST-02, AC-3 → AC-INST-03, AC-4 → AC-INST-05, AC-5 → AC-INST-12.

| Id | Abuse case | Expected result | Test id |
|---|---|---|---|
| AC-INST-01 | Forged PrivatBank or monobank callback with `SUCCESS` / `ACTIVE` and a wrong or missing signature | Rejected (400), logged, order unchanged, no state call | T-INST-22 |
| AC-INST-02 | Replay of a valid old callback (for example `WAITING_FOR_STORE_CONFIRM` after the order is paid) | No status change; state call shows the current state | T-INST-24, T-INST-25 |
| AC-INST-03 | Order total changed after create; or PrivatBank `payment/state` returns another `amount` | On hold, note "amount mismatch", admin e-mail, no `payment_complete()` | T-INST-26 |
| AC-INST-04 | CSRF on "Confirm (goods issued)", "Cancel" or "Reject" | 403; no bank call | T-INST-36 |
| AC-INST-05 | Customer, subscriber or a logged-out user calls a hold or refund action | 403; no bank call | T-INST-36, T-INST-41 |
| AC-INST-06 | Refund times out and the admin clicks again | No automatic retry; the module shows bank refunds from `showRefund` first; at most one refund per intent | T-INST-42, T-INST-43 |
| AC-INST-07 | Store API request with parts 0, 99, a string or an array; or a gateway for an excluded product | Checkout error; no bank call | T-INST-06, T-INST-10 |
| AC-INST-08 | Bot uses checkout to test 1,000 phone numbers against monobank | Rate limit after 5 per hour per IP (proposal); generic text; no standalone lookup endpoint | T-INST-13 |
| AC-INST-09 | Push spam: attacker places orders with a victim's phone to send bank pushes | Rate limit per phone hash and per IP; no PrivatBank `sendPhone` in v1 | T-INST-18 |
| AC-INST-10 | Test-mode callback signed with the public sandbox secret hits a live-mode order | Rejected: mode of the order selects the secret | T-INST-27 |
| AC-INST-11 | Many open orders and duplicate jobs cause a poll storm; bank answers 429 | One job per order; cap per run; back-off; stop on final state | T-INST-31 |
| AC-INST-12 | Password, store secret, signature, phone, client IBAN or card owner name in a log, REST response, page source or support report | Never | T-INST-17, T-INST-48, G2 log redaction test |
| AC-INST-13 | Shortcode `[dextora_installments provider="x" parts="<script>"]` or a block attribute with HTML | Sanitised; printed as text or ignored | T-INST-02 |
| AC-INST-14 | Shop manager changes PrivatBank `storeId` and password | 403, nothing saved. An admin change logs, e-mails the admin | T-INST-46 |
| AC-INST-15 | Return URL opened with `?state=SUCCESS` or similar values | No status change | T-INST-19 |
| AC-INST-16 | Another plugin sets an order with a `LOCKED` hold to Completed while auto-confirm is on | Confirm only after the state and amount checks; note with "system" | T-INST-38 |
| AC-INST-17 | Callback body of 10 MB or deep JSON | 413 / 400 before parse; no fatal error | T-INST-28 |

## 7. Residual risks

| Id | Risk | Why it stays | Proposed acceptance |
|---|---|---|---|
| RR-INST-1 | PrivatBank signs with SHA-1 and a password-wrapped, separator-less string. SHA-1 has known collision attacks (general knowledge, no source id yet) | Provider scheme; the module cannot change it | State call over TLS decides the status; fixed `orderId` format; owner accepts |
| RR-INST-2 | Amounts in PrivatBank state answers and all monobank messages are not signed | Provider schemes [S51][S52] | TLS to fixed hosts; stored sent amount; owner accepts |
| RR-INST-3 | Admin account compromise changes bank credentials | Admin is trusted by WordPress | Audit log + admin e-mail; owner accepts |
| RR-INST-4 | Slow phone enumeration and push spam below the rate limits | Checkout is public by design | Limits + monitoring of bank errors; owner accepts |
| RR-INST-5 | Erase request removes the bank order id that a later dispute needs | Erase right vs records | Follows the store setting; owner and accountant decide |
| RR-INST-6 | Callback answer and retry rules of both banks are unknown; a lost callback delays the status | Not documented [S51][S52] | Polls cover all states; owner accepts until banks confirm |
| RR-INST-7 | Shared public sandbox credentials of the banks | Published in bank docs [S51][S52] | Used only in test mode; never copied into the repo |

## 8. Review record

| Item | Value |
|---|---|
| Approval | Pending: owner or named security reviewer (SECURITY.md §3) |
| Pull request | Pending |
| G0 status | Awaiting owner approval |
| Spec changes proposed by this model | Store the sent amount in minor units and the mode (test / live) on the order (I3); drop `iban` and `info{}` from PrivatBank callbacks (8-I); callback is a trigger and the state call decides (8-S); no standalone `client/validate` endpoint (5-I); no PrivatBank `sendPhone` in v1 (6-D); default confirm mode manual (11-T3) |
| External review | G4: required before 1.0; ship as 0.x until then |
| Next review | Before A-Bank code (write version 2); when a bank changes its API; when a flow or an endpoint changes |

## 9. Security requirements for code

| Id | Requirement | Test | Layer | Gate |
|---|---|---|---|---|
| SR-INST-01 | The widget computes `ceil( price / parts )` locally and makes 0 outbound requests on product, cart and shop pages. | T-INST-04 (HTTP spy) | I, E | G1 |
| SR-INST-02 | Widget, block and shortcode: provider from an allowlist, parts and price as integers, all output escaped by context; no remote assets; logos only from the zip. | T-INST-02, T-INST-03 + Plugin Check | U, E | G1, G2 |
| SR-INST-03 | `is_available()` and `process_payment()` repeat every eligibility rule (currency UAH, amount range, categories, excluded products, per-product parts) on the final order. | T-INST-05 | I | G1 |
| SR-INST-04 | The parts count is an integer inside the intersection of provider limits, settings and per-product maximum, on classic and Store API checkout. | T-INST-06, T-INST-10 | U, I | G1 |
| SR-INST-05 | Amount, currency and products sent to the bank come only from the stored order, in integer minor units; client values in `paymentMethodData` are ignored. The sent amount and the mode are stored on the order. | T-INST-11, T-INST-12 | U, I | G1 |
| SR-INST-06 | monobank phone is normalised with `phone_ua()`; invalid → fixed error text. | T-INST-07 | U | G1 |
| SR-INST-07 | Checkout and callback errors use fixed texts with no input echo. | T-INST-09 | I | G1 |
| SR-INST-08 | `client/validate` runs only inside a validated place-order request, at most once per order, rate limited per IP and per phone hash; one generic text for "not found" and errors; no standalone endpoint. | T-INST-13 | I | G1 |
| SR-INST-09 | Bank-order creation is rate limited per IP and per phone hash (proposal: 5 and 3 per hour). PrivatBank `sendPhone` is not used in v1. | T-INST-18 | I | G1 |
| SR-INST-10 | Bank hosts are constants per provider and mode; all calls use the core HTTP client (HTTPS, certificate check, timeout, size limit). | T-INST-14, T-INST-29 | U, I | G1 |
| SR-INST-11 | PrivatBank signature builder: one function, `base64_encode( sha1( password . implode( '', $fields ) . password, true ) )`, field order per call from [S51]; unit tests with doc vectors (TODO(spec) 3). `orderId` matches `^[A-Za-z0-9-]{1,50}$` with a constant prefix. | T-INST-15 | U | G1 |
| SR-INST-12 | monobank signature = `base64_encode( hash_hmac( 'sha256', $raw_body, $secret, true ) )` over the exact bytes sent or received [S52]. | T-INST-15 | U | G1 |
| SR-INST-13 | The PrivatBank create response signature is checked before the token is used; the redirect URL is the constant host + `payment?token=` + `rawurlencode( token )`. | T-INST-14 | U, I | G1 |
| SR-INST-14 | One bank order per payment attempt: monobank `store_order_id` and PrivatBank `orderId` = order number + attempt; order lock during create. | T-INST-16 | I | G1 |
| SR-INST-15 | Callback handler order: size ≤ 64 KB → raw body → store id exact match (mode of the order) → signature with `sign()->equals()` → JSON parse with depth limit → order lookup by exact bank order id → state call. A missing signature header or field rejects. | T-INST-22, T-INST-27, T-INST-28 | U, I | G1, G2 |
| SR-INST-16 | The callback never changes the status by itself. The status comes from a state call (PrivatBank `payment/state` with `showAmount=true`; monobank `/api/order/state`), max 1 per order per 60 s. | T-INST-24, T-INST-28 | I | G2 |
| SR-INST-17 | No amount is read from a callback. PrivatBank state `amount` must equal the stored sent amount and the current order total; for monobank the current order total must equal the stored sent amount. Mismatch → On hold, note, admin e-mail, no `payment_complete()`. | T-INST-26 | I | G2 |
| SR-INST-18 | Status maps are allowlists (spec §6). Unknown values → note + warning, no change. Final WooCommerce states never move back. Same state twice → no change. | T-INST-24, T-INST-25, T-INST-30 | U, I | G2 |
| SR-INST-19 | `LOCKED` and `IN_PROCESS/WAITING_FOR_STORE_CONFIRM` map to On hold, never to a paid status. | T-INST-35 | U | G1 |
| SR-INST-20 | Status updates run under `orders()->lock()` with a re-read of the order. Parallel callback and poll give one `payment_complete()`. | T-INST-33 | I | G1 |
| SR-INST-21 | The return page and its status endpoint never change the status and never call the bank. | T-INST-19, T-INST-21 | I, E | G1 |
| SR-INST-22 | No IP check is a security control. The PrivatBank range is documented for firewalls only. | T-INST-23 | I | G1 |
| SR-INST-23 | Poll jobs: one per order, schedule per spec §6.2, cap per run, back-off on 429, stop on a final state or after 15 days; arguments = order id only. | T-INST-31, T-INST-32 | I | G1 |
| SR-INST-24 | Hold actions (confirm, cancel, reject, check status) need a nonce per action and order and `edit_shop_orders`; each writes an order note and a log line with the user id. | T-INST-36 | I | G1 |
| SR-INST-25 | Before confirm, a fresh state call must show `LOCKED` (PrivatBank) or `IN_PROCESS/WAITING_FOR_STORE_CONFIRM` (monobank) and the amount check must pass. Auto-confirm on Completed uses the same checks; default mode is manual. | T-INST-37, T-INST-38 | I | G1 |
| SR-INST-26 | Confirm, cancel, reject, decline and return calls are never retried automatically; a timeout returns "Unknown result, check status". | T-INST-40, T-INST-42 | U, I | G1 |
| SR-INST-27 | Refunds: amount ≤ paid − refunded on both sides; PrivatBank refund list (`showRefund=true`) is shown before a new refund; monobank `store_return_id` is random, stored before the call, one per WooCommerce refund. | T-INST-42, T-INST-43, T-INST-44 | I | G2 |
| SR-INST-28 | Refunds need the WooCommerce refund checks plus a module check of `edit_shop_orders`. | T-INST-41 | I | G1 |
| SR-INST-29 | Credentials and mode are in settings sections with `capability` = `manage_options` and `audit` = `true`; a change logs the user and e-mails the site admin. | T-INST-45, T-INST-46 | I | G1 |
| SR-INST-30 | Limits are validated with min/max from the spec; a save with one bad field changes nothing. | T-INST-47 | U | G1 |
| SR-INST-31 | Test mode shows a banner on module screens and on each test order; the mode is stored on the order and selects host, store id and secret for callbacks, polls and actions. | T-INST-27 | I, E | G1 |
| SR-INST-32 | Secrets never reach REST, HTML, JS data, logs or the support report. The UI shows set / not set and the last 4 characters. | T-INST-48 | I | G1 |
| SR-INST-33 | Logs and debug bodies redact `password`, `signature`, store secret, `client_phone`, `iban`, `ownerName`, `cardMask`. The module stores no client IBAN and no `info{}` data. | T-INST-17 + G2 log redaction test | I | G2 |
| SR-INST-34 | Bank strings (`message`, states) are length-limited (500), stripped of control characters, and escaped by context in notes, order box, list and e-mails. | T-INST-49 | I, E | G1 |
| SR-INST-35 | The orders list filter uses the WooCommerce order query; no raw SQL. | T-INST-50 | I | G1 |
| SR-INST-36 | The privacy exporter returns provider, parts, bank order id and state; the eraser follows the store setting. | T-INST-51 | I | G1 |
| SR-INST-37 | `uninstall.php` checks `WP_UNINSTALL_PLUGIN`, deletes options and secrets, unschedules all module jobs, keeps order meta. | T-INST-52 | I | G1 |
| SR-INST-38 | Callback endpoints send `Cache-Control: no-store` and are excluded from page cache. | T-INST-28 | I | G1 |
| SR-INST-39 | Widget wording has no interest or fee claim and says "Final terms in the bank app". | T-INST-01 | E | G1 |
| SR-INST-40 | No A-Bank code path exists until TODO(spec) 10 is closed and version 2 of this model is approved. | T-INST-53 (route and gateway inventory) | I | G0, G1 |

## 10. Open items TODO(spec) that block code

These items block the code named in the right column. The module spec ([../modules/ua-installments.md §16](../modules/ua-installments.md#16-open-todospec-items-that-block-code)) lists the same items.

| # | Item | Blocks |
|---|---|---|
| 1 | TODO(spec) PrivatBank: the callback answer (status code, body) and the retry policy. Not in [S51]. | Callback handler (SR-INST-15) |
| 2 | TODO(spec) monobank: the callback answer and the retry policy; whether `SUCCESS/ACTIVE` sends a callback (page contradicts itself [S52]). | Callback handler, poll plan |
| 3 | TODO(spec) Signature test vectors: PrivatBank doc examples show empty request signatures and response signatures in a hex format that does not match base64 SHA-1 [S51]; get one real request + signature pair per call from the bank or the sandbox. monobank: one body + signature pair from the sandbox. | Signature builders (SR-INST-11, SR-INST-12) |
| 4 | TODO(spec) monobank `total_sum` and product `sum` format (units, decimals) and the minimum (page ≥2 vs Swagger ≥1 [S52][S53]). | Create request (SR-INST-05) |
| 5 | TODO(spec) monobank `/api/v2/client/validate`: terms of use and limits (not on the main page [S52]); owner decides whether to call it. | Flow 5 |
| 6 | TODO(spec) Widget and checkout wording approved by the owner and each bank. | Widget (SR-INST-39) |
| 7 | TODO(spec) Permission to ship bank logos and names in a public GPL plugin. | Widget, gateway titles |
| 8 | TODO(spec) Default confirm mode (manual vs on "Completed"); owner decides (spec §14 item 5). | SR-INST-25 |
| 9 | TODO(spec) monobank `return`: idempotency of `store_return_id` on repeat; partial return rules. | Refund retry (SR-INST-27) |
| 10 | TODO(spec) A-Bank: the 10 items of spec §7.3 (API spec, signature, hosts, callbacks, statuses, actions, limits, IPs, brand rules, permission). | All A-Bank code |
| 11 | TODO(spec) PrivatBank programmes and limits (II, PP, others; 5 000 000 vs third-party 50 000) and confirmation that the Google Doc [S51] is the bank's current spec [S50]. | Settings limits (SR-INST-30) |
| 12 | TODO(spec) Merchant agreements and private test credentials for both banks (spec §14 item 1). | E2E tests |

G0 status: awaiting owner approval
