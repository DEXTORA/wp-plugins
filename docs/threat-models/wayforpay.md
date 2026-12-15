# Threat model: DEXTORA WayForPay for WooCommerce (`dextora-wayforpay`)

<!--
Gate G0 (handbook/SECURITY.md §3). Written before any code of the module.
Update this file when a data flow, an endpoint or an external service changes. The reviewer approves it in a pull request.
-->

| Item | Value |
|---|---|
| Module | `dextora-wayforpay` (module id `wayforpay`) |
| Version of this model | 1 |
| Author / reviewer | DEXTORA team / owner or named security reviewer (SECURITY.md §3) |
| Status | Draft. G0 status: **Approved by the owner on 2026-12-15** |
| Scope | v1 scope of [../modules/wayforpay.md](../modules/wayforpay.md) §2–§13: hosted payment page (redirect), classic and block checkout, serviceUrl callback, status map, refunds, CHECK_STATUS (admin click and scheduled job), test mode. Out of scope: §2.1 (AUTH/settle, recurring, saved cards, widget, invoices, P2P, payouts) |
| Related | [core.md](core.md) (core threat model), [../handbook/SECURITY.md](../handbook/SECURITY.md) (G2 payment callback suite, G4), [../handbook/MODULE-API.md](../handbook/MODULE-API.md), ADR [0004](../decisions/0004-security-gates.md), [0006](../decisions/0006-module-order.md), [0010](../decisions/0010-geo-markets-in-slugs-and-catalog.md) |

Source ids `[Sx]` point to [../SOURCES.md](../SOURCES.md). "UNVERIFIED" marks a statement about WordPress, WooCommerce or WayForPay that has no source id yet. "TODO(spec)" marks an open item in the module spec ([../modules/wayforpay.md §16](../modules/wayforpay.md#16-todospec-items-status-after-the-sandbox-check-2026-12-15)).

Rating scale, id scheme and layers are the same as in [core.md](core.md). Ids here: `SR-WFP-nn`, `AC-WFP-nn`, `T-WFP-nn`, `RR-WFP-nn`.

### Provider facts this model relies on (checked 2026-12-14)

- Every WayForPay signature is `HMAC_MD5` with the merchant SecretKey over the listed fields, joined with `;`, in UTF-8 [S40][S42][S43]. In PHP: `hash_hmac( 'md5', implode( ';', $fields ), $secret )`.
- Purchase signature fields: `merchantAccount;merchantDomainName;orderReference;orderDate;amount;currency;productName[0..n];productCount[0..n];productPrice[0..n]` [S40].
- serviceUrl callback signature fields: `merchantAccount;orderReference;amount;currency;authCode;cardPan;transactionStatus;reasonCode` [S40]. The callback also carries fields that the signature does **not** cover: `email`, `phone`, `createdDate`, `processingDate`, `cardType`, `issuerBankCountry`, `issuerBankName`, `recToken`, `reason`, `fee`, `paymentSystem` [S40].
- Merchant answer: `{"orderReference","status":"accept","time","signature"}`, signature over `orderReference;status;time` [S40]. WayForPay retries the callback "during 4 days or until obtaining of correct response" [S40]. The meaning of `time` is not defined (example value only).
- The docs do not state the callback content type, the source IP addresses of WayForPay, or a time window [S40].
- Refund request signature: `merchantAccount;orderReference;amount;currency`; response signature order `merchantAccount;orderReference;transactionStatus;reasonCode`, but the response table and the example contain no signature field; the example status is lower case [S42]. The docs say nothing about refund idempotency or partial refunds [S42].
- CHECK_STATUS request signature: `merchantAccount;orderReference`; response signature uses the callback field order; the response carries `refundAmount` [S43].
- HMAC-MD5: "The attacks on HMAC-MD5 do not seem to indicate a practical vulnerability when used as a message authentication code" [S62]. The same RFC says new protocol designs should not include HMAC-MD5 [S62]. The scheme is the provider's choice; the module cannot change it.
- Docs test vector: the Purchase example string and the sample key on the page do **not** reproduce the published signature `b95932786cbe243a76b014846b63fe92` (local check on 2026-12-14 with `hash_hmac( 'md5', … )` gives a different value; the alternative keys and the typographic apostrophe also fail). The vector cannot be a known-answer test as is. TODO(spec) W-1.

### Dependencies on the core

The module relies on these core controls. The core threat model covers them:

- Secrets store, masking and wp-config override for `secret_key` and `test_secret_key` — SR-CORE-07, SR-CORE-08, SR-CORE-10, SR-CORE-11.
- Settings REST route, capability and nonce checks, per-section capability — SR-CORE-01 … SR-CORE-05, SR-CORE-45.
- Log redaction and audit lines — SR-CORE-06, SR-CORE-09, SR-CORE-30.
- HTTP client: `wp_safe_remote_request()`, HTTPS only, size limit, no redirects by default, timeouts — SR-CORE-29, SR-CORE-31.
- JSON only, no `unserialize()` — SR-CORE-32.
- Rate limit on `REMOTE_ADDR` — SR-CORE-34.
- Timing-safe compare `dextora()->sign()->equals()` — SR-CORE-35.
- Order lock `dextora()->orders()->lock()` (MODULE-API.md §8; no SR-CORE id yet: T-WFP-20 tests it through the module).
- Generic error text with a request id — SR-CORE-36.

## 1. Assets

| Id | Asset | Where | Property to protect |
|---|---|---|---|
| W1 | Live SecretKey | secrets store `dextora_wayforpay_secrets` or `DEXTORA_WAYFORPAY_SECRET_KEY` | Confidentiality: the key signs callbacks; a leak lets anyone mark orders as paid and send refunds |
| W2 | Test SecretKey | secrets store; pre-filled from the public test page [S44] | Not secret by nature. Integrity of the "test order" boundary (AC-WFP-03) |
| W3 | Payment state of orders | WooCommerce order status, `_dextora_wfp_status`, `_dextora_wfp_history` | Integrity: an unpaid order must never become paid; a paid order must never move back |
| W4 | Money values | order total, refund amounts, callback `amount` and `currency` | Integrity: amount and currency of the paid transaction equal the order |
| W5 | Order reference mapping | `_dextora_wfp_reference`, `_dextora_wfp_attempt` | Integrity: a callback changes only the order that owns the reference |
| W6 | Shopper personal data sent to WayForPay | billing name, e-mail, phone, product lines | Confidentiality, minimisation |
| W7 | Payment data received | masked PAN, payment system, `recToken`, bank name, e-mail and phone in the callback | Confidentiality: `recToken` is a card token (spec §9: never stored) |
| W8 | Merchant configuration | `merchant_account`, `merchant_domain`, `test_mode`, `status_after_payment`, status map | Integrity: a changed account or mode diverts or fakes payments |
| W9 | Logs and order notes | core log table, WooCommerce logs, order notes, "last 10 callbacks" list | Confidentiality (no secret, no signature, no full e-mail or phone), integrity (audit) |
| W10 | Availability of checkout and the callback endpoint | `?wc-api=dextora_wayforpay`, checkout | Availability: a lost callback leaves paid orders pending |
| W11 | Fallback payment form page | `/?dextora-wayforpay-pay=<order key>` | Integrity of the auto-submit form, confidentiality of the order key |

## 2. Actors

| Id | Actor | Trust | Notes |
|---|---|---|---|
| P1 | Site administrator | Trusted | `manage_options`, `manage_woocommerce`; sets credentials and test mode |
| P2 | Shop manager | Partly trusted | `manage_woocommerce`, `edit_shop_orders` by WooCommerce defaults (UNVERIFIED, no source id yet); can refund; an insider or a stolen account |
| P3 | Customer (logged in) | Untrusted | Own orders only |
| P4 | Guest shopper | Untrusted | Has the order key of own orders (order-received URL) |
| P5 | Anonymous attacker or bot | Untrusted | Calls checkout, Store API, the callback endpoint, the fallback page and the status endpoint |
| P6 | WayForPay servers | Trusted for signed data only | Hosted payment page, API, callback sender. Unsigned callback fields are untrusted |
| P7 | Network attacker | Untrusted | Reads or changes traffic without TLS; DNS tricks against outbound calls |
| P8 | Malicious or vulnerable plugin | Untrusted code in the same process | See RR-CORE-1 |
| P9 | Attacker with a database copy | Untrusted | Reads order meta; reads the encrypted secrets without the key |
| P10 | Attacker who knows the public test credentials | Untrusted | The test merchant and test key are public [S44] |
| P11 | Page cache, CDN or reverse proxy | Semi-trusted infrastructure | Can cache or replay responses of the callback, the fallback page or the status endpoint |

## 3. Data-flow diagram

```mermaid
flowchart LR
    subgraph ZB["Trust zone: browser"]
        SB[Shopper browser]
        AB[Admin / shop manager browser]
    end
    subgraph ZS["Trust zone: WordPress site"]
        CO[Classic checkout / Store API]
        GW[Gateway process_payment]
        FB[Fallback form page]
        CB[Callback handler wc-api]
        RP[Order-received page + status endpoint]
        RF[process_refund]
        CS[CHECK_STATUS: admin action + scheduled job]
        SET[Core settings REST + secrets]
        BOX[Order box, module screen, notes]
        LOG[Core log]
        PRIV[Privacy exporter / eraser, uninstall]
    end
    subgraph ZD["Trust zone: storage"]
        DB[(Orders, order meta, options, secrets)]
    end
    subgraph ZX["Trust zone: WayForPay"]
        PAY[secure.wayforpay.com/pay]
        API[api.wayforpay.com/api]
        HPP[Hosted payment page]
    end
    SB -- "1. place order" --> CO
    CO -- "1. order" --> GW
    GW -- "2. Purchase behavior=offline (signed, HTTPS)" --> PAY
    PAY -- "2. {url}" --> GW
    GW -- "3. redirect to url / fallback page" --> SB
    SB -- "3. order key" --> FB
    FB -- "3. auto-submit POST (signed fields)" --> PAY
    SB -- "4. card data (never on the site)" --> HPP
    API -- "5. serviceUrl callback (JSON, signed)" --> CB
    CB -- "5. verified status" --> DB
    CB -- "6. answer accept (signed)" --> API
    HPP -- "7. returnUrl" --> SB
    SB -- "7. order key, poll" --> RP
    AB -- "8. refund (nonce)" --> RF
    RF -- "8. REFUND (signed, HTTPS)" --> API
    AB -- "9. check status (nonce)" --> CS
    CS -- "9. CHECK_STATUS (signed, HTTPS)" --> API
    AB -- "10. credentials, test mode (REST, nonce)" --> SET
    SET -- "10. encrypted secrets" --> DB
    DB -- "11. stored values" --> BOX
    BOX -- "11. escaped HTML" --> AB
    CB -- "12. redacted lines" --> LOG
    RF -- "12. redacted lines" --> LOG
    PRIV -- "13. export / erase / delete own data" --> DB
```

Flow list:

| # | Flow | Initiator | Crosses boundary |
|---|---|---|---|
| 1 | Shopper places an order with the gateway (classic POST or Store API) | P3, P4, P5 | Browser → site |
| 2 | Purchase request with `behavior=offline` and the JSON answer with `url` [S40] | site | Site → WayForPay; WayForPay → site |
| 3 | Redirect of the shopper to `url`, or to the fallback page that auto-submits a signed form to `https://secure.wayforpay.com/pay` | site, P3, P4 | Site → browser → WayForPay |
| 4 | Card entry on the hosted page | P3, P4 | Browser → WayForPay only (out of site scope, PCI note) |
| 5 | serviceUrl callback to `?wc-api=dextora_wayforpay` [S40] | P6 (or P5 forging it) | WayForPay → site |
| 6 | Signed `accept` answer to the callback | site | Site → WayForPay |
| 7 | Return to the order-received page; status endpoint polled with the order key | P3, P4, P5 | Browser → site |
| 8 | Refund from the WooCommerce refund UI → REFUND API [S42] | P1, P2 | WP admin → site → WayForPay |
| 9 | CHECK_STATUS on admin click and by a scheduled job [S43] | P1, P2, site | WP admin → site → WayForPay |
| 10 | Credentials, test mode and gateway settings save | P1 (P2 only for non-credential fields) | WP admin → site (REST) |
| 11 | Render of stored values: order box, orders list, module screen "last 10 callbacks", notes, e-mails | site | Site → browser |
| 12 | Log and order note writes, debug log | site | Site → storage |
| 13 | Privacy export and erase; uninstall | P1, WP-CLI | WP admin → site → storage |

## 4. Trust boundaries

| Boundary | Crossed by flows | Controls |
|---|---|---|
| Browser → site (checkout, fallback page, status endpoint) | 1, 3, 7 | WooCommerce checkout nonce and Store API rules; amounts from the server-side order only; fallback page and status endpoint need the order key and compare it with `hash_equals`; rate limit on failures; `Cache-Control: no-store`; `Referrer-Policy: no-referrer` |
| Provider → callback | 5 | Raw body ≤ 64 KB; JSON with a depth limit; `merchantAccount` equals the configured account of the order's mode; HMAC-MD5 check with `hash_equals` [S40][S88]; only signed fields drive decisions; amount and currency check in minor units; order lock; idempotency; final states never move back; rate limit on invalid requests; `no-store` |
| Site → provider (outbound) | 2, 6, 8, 9 | Fixed provider URLs as constants; core HTTP client (HTTPS, certificate check, timeout, size limit, no redirects) [S102]; signature; redacted log; no automatic retry of REFUND |
| Provider answer → browser (redirect) | 2, 3 | `url` from the Purchase answer must be `https` and its host must be in the WayForPay host allowlist (TODO(spec) W-2) |
| WP admin → site (REST, AJAX, admin-post) | 8, 9, 10 | Capability + nonce; credentials section `manage_options` with `audit` (SR-CORE-45); refund and check status need `edit_shop_orders` + nonce |
| Site → storage | 5, 10, 12, 13 | `WC_Order` CRUD only (HPOS); secrets encrypted (SR-CORE-08); `recToken` never stored; log redaction |
| Site → screens and e-mails | 11 | Late escaping by context; callback strings treated as untrusted text |

## 5. STRIDE per flow

Columns: Imp = impact, Lik = likelihood (scale in [core.md](core.md)).

### Flow 1 — Place order

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 1-S | Spoofing | n/a: checkout identity is WooCommerce's control | — | — | — | — | — |
| 1-T | Tampering | Client sends a total, currency or product price to change the signed Purchase amount | H | M | `process_payment()` reads amount, currency and lines only from the stored `WC_Order`; no request value goes into the Purchase fields | §9 rule 6; T-WFP-01 | L |
| 1-T2 | Tampering | Order in an unsupported currency reaches the gateway by a direct Store API call | M | M | `is_available()` hides the gateway, and `process_payment()` rejects the order again on the server (supported currency list: open question 2) | T-WFP-02 | L |
| 1-R | Repudiation | n/a: WooCommerce order history | — | — | — | — | — |
| 1-I | Information disclosure | Error text echoes provider details or input | L | M | Generic text + request id (SR-CORE-36) | T-WFP-03 | L |
| 1-D | Denial of service | Bot creates many orders, each makes an outbound Purchase call | M | M | One Purchase call per attempt; WooCommerce checkout limits; rate limit per IP on `process_payment()` failures (proposal: 10 per 10 min) | T-WFP-04 | M (WooCommerce has no built-in checkout throttle; UNVERIFIED) |
| 1-E | Elevation of privilege | n/a: no capability involved | — | — | — | — | — |

### Flow 2 — Purchase request and answer

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 2-S | Spoofing | DNS or network attacker answers instead of WayForPay | H | L | Fixed host constants; HTTPS with certificate check (SR-CORE-29) | T-CORE-33, T-WFP-05 | L |
| 2-T | Tampering | Field separator `;` or control characters inside product names change the meaning of the signed string; a too long name breaks the request | M | M | Product names: strip `;`, CR, LF and control characters; cut to a fixed length (exact provider limit TODO(spec) W-5); fallback to one line "Order #N" when the line sum differs from the total (spec §7.1.1) | T-WFP-06 | L |
| 2-T2 | Tampering | `orderReference` collides with another order or contains `;` | H | L | Format `<order number>-<attempt>` with digits and `-` only, checked by a pattern before the call; order numbers from custom-number plugins pass the same pattern or the module uses the order id (proposal) | T-WFP-07 | L |
| 2-R | Repudiation | Shop denies a payment attempt | L | L | Attempt counter and reference in order meta; order note per attempt | T-WFP-08 | L |
| 2-I | Information disclosure | Secret or signature in the log; personal data over the minimum | H | M | Core log redaction (SR-CORE-09); only fields of spec §7.1 are sent; optional client fields follow the readme disclosure (spec §10) | T-WFP-09 (G2 log redaction) | L |
| 2-D | Denial of service | Slow provider blocks checkout | M | M | Timeout (MODULE-API.md §8); on a network error the fallback page is used (spec §4.1) | T-WFP-10 | L |
| 2-E | Elevation of privilege | n/a | — | — | — | — | — |

### Flow 3 — Redirect and fallback form page

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 3-S | Spoofing | Open redirect: a changed or forged `url` in the Purchase answer sends the shopper to a phishing page | H | L | `url` must be `https` and its host must be in the allowlist of WayForPay hosts (TODO(spec) W-2); else use the fallback page | §9 rule 12; T-WFP-11 | L |
| 3-S2 | Spoofing | Guest guesses `?dextora-wayforpay-pay=<value>` to read another order's form (name, e-mail, phone, amount) | M | M | The value is the WooCommerce order key; lookup by key, compare with `hash_equals`; only orders with this gateway and status `pending` or `failed`; rate limit failures per IP | T-WFP-12 | L |
| 3-T | Tampering | Fallback form for an order whose total changed after the first attempt | M | L | The page builds a new attempt reference and signs the current order values | T-WFP-13 | L |
| 3-R | Repudiation | n/a | — | — | — | — | — |
| 3-I | Information disclosure | Order key leaks through the `Referer` header to WayForPay or analytics; page cached by a proxy | M | M | `Referrer-Policy: no-referrer`; `Cache-Control: no-store, private`; `X-Robots-Tag: noindex`; no third-party scripts on the page; the page holds the signature, never the key (spec §11) | T-WFP-14 | L |
| 3-D | Denial of service | n/a beyond the rate limit | — | — | — | — | — |
| 3-E | Elevation of privilege | Reflected XSS through order data in the auto-submit form | M | L | Every value printed with `esc_attr()`; no request value printed | T-WFP-15 | L |

### Flow 4 — Card entry on the hosted page

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 4-S | Spoofing | A script on the shop page fakes a card form | H | L | No card fields on the site; no WayForPay widget in v1; full redirect only (spec §2, §11) [S60][S61] | T-WFP-16 (e2e: checkout HTML has no input named like card, PAN, CVV) | L |
| 4-T | Tampering | n/a: outside the site | — | — | — | — | — |
| 4-R | Repudiation | n/a: WayForPay records | — | — | — | — | — |
| 4-I | Information disclosure | Card data reaches the site | H | L | Redirect model; the module stores only the masked PAN that the callback sends | T-WFP-16, T-WFP-09 | L |
| 4-D | Denial of service | n/a | — | — | — | — | — |
| 4-E | Elevation of privilege | n/a | — | — | — | — | — |

### Flow 5 — serviceUrl callback

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 5-S | Spoofing | Forged callback marks an unpaid order as paid (AC-1) | H | H | HMAC-MD5 over the 8 signed fields with the key of the order's mode; compare with `hash_equals( $known, $received )` [S40][S88]; no field is read for a decision before the check; missing signature = invalid | §9 rule 7; T-WFP-17 | L |
| 5-S2 | Spoofing | Callback signed with the **public test key** while the shop takes real orders in test mode (AC-WFP-03) | H | H | Test-mode orders get `_dextora_wfp_mode = test`; a callback with the test account can change only such an order; in test mode the gateway is visible only to users with `manage_woocommerce` (proposal; owner decides); test orders never complete automatically without the note "TEST"; persistent admin banner while test mode is on | T-WFP-18 | M (an admin can still force test mode for all shoppers: RR-WFP-2) |
| 5-S3 | Spoofing | Callback for another merchant account | M | M | `merchantAccount` must equal the configured live or test account and match the order's mode | T-WFP-19 | L |
| 5-T | Tampering | Valid callback with a lower amount or another currency (AC-3) | H | M | Parse `amount` with a strict pattern (`^\d{1,10}(\.\d{1,2})?$`, UNVERIFIED provider format) to integer minor units; compare with the order total in minor units and the currency code; mismatch → On hold, note "amount mismatch", admin e-mail, no `payment_complete()` | §9 rule 6; T-WFP-21 | L |
| 5-T2 | Tampering | Unsigned fields (`email`, `phone`, `reason`, `fee`, `paymentSystem`, `issuerBankName`, `cardType`, `recToken`) changed in transit or by a replay with edits | M | M | Unsigned fields never drive a decision and never overwrite order data; they are stored only as display text after sanitising and length limits; `recToken` is dropped | T-WFP-22 | L |
| 5-T3 | Tampering | Race: callback, CHECK_STATUS job and a second callback change the same order at once | H | M | Core order lock; re-read the order after the lock; apply the status map once; unlock in `finally` | T-WFP-20 | L |
| 5-T4 | Tampering | Callback with a reference of order A changes order B | H | L | Lookup by exact stored reference (`_dextora_wfp_reference` or the attempt history of the same order), HPOS-safe query; reference pattern check first | T-WFP-23 | L |
| 5-R | Repudiation | Shop or provider disputes what the callback said | M | M | History entry per callback (status, reason code, time, request id; max 20) and an order note; log line with the signature result (no signature value) | T-WFP-24 | L |
| 5-R2 | Repudiation | Replay of an old valid callback (AC-2): no timestamp or nonce is signed [S40] | H | H | Idempotency: same status on the same order → no change; a final status never moves back (spec §6); an old-attempt reference adds only a note; `Approved` after `Failed` follows the "late payment" rule only with a matching amount | T-WFP-25 | L |
| 5-I | Information disclosure | Error answer leaks details; callback body with e-mail, phone, `recToken` in the debug log | M | M | Answer bodies are fixed; debug log stores the body after redaction (e-mail, phone, `recToken`, `cardPan` masked, signature removed) | T-WFP-09, T-WFP-26 | L |
| 5-D | Denial of service | Flood of invalid callbacks; huge or deep JSON | M | M | Body ≤ 64 KB before parse; `json_decode` depth limit; invalid requests counted per IP, HTTP 429 after the limit; the HMAC check runs before any database query; valid signed callbacks are never blocked | §9 rule 11; T-WFP-27 | L |
| 5-D2 | Denial of service | Page cache or CDN caches the callback URL; callbacks never reach PHP | H | M | `Cache-Control: no-store`; `DONOTCACHEPAGE` constant (UNVERIFIED for every cache plugin); diagnostics test that posts a probe to the URL and expects the module's own answer | T-WFP-28 | M (host-level caches: RR-WFP-4) |
| 5-E | Elevation of privilege | Callback handler runs with a user context (logged-in cookie sent by a forged browser request) | M | L | The handler ignores the current user; it needs no capability and grants none; it changes only payment state | T-WFP-29 | L |

### Flow 6 — Callback answer

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 6-S | Spoofing | n/a: WayForPay checks our signature | — | — | — | — | — |
| 6-T | Tampering | `accept` sent for an invalid callback stops the retries of the real one | H | L | `accept` only after a valid signature; invalid signature → HTTP 400 and no `accept` (spec §8); unknown reference → open question 6 | T-WFP-17, T-WFP-30 | L |
| 6-R | Repudiation | n/a | — | — | — | — | — |
| 6-I | Information disclosure | Answer reveals the secret | H | L | The answer holds only the HMAC of `orderReference;accept;time` [S40] | T-WFP-31 | L |
| 6-D | Denial of service | An answer without `accept` after a successful update makes WayForPay retry for 4 days [S40] | L | M | Idempotent handler (5-R2); answer `accept` for a duplicate | T-WFP-25 | L |
| 6-E | Elevation of privilege | n/a | — | — | — | — | — |

### Flow 7 — Return page and status endpoint

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 7-S | Spoofing | Shopper or attacker posts fake result fields to `returnUrl` | H | M | The return page never changes the order status (spec §4.3); it ignores every posted field | T-WFP-32 | L |
| 7-T | Tampering | n/a beyond 7-S | — | — | — | — | — |
| 7-R | Repudiation | n/a | — | — | — | — | — |
| 7-I | Information disclosure | Status endpoint used to enumerate orders or read their status | M | M | Needs order id + order key (`hash_equals`); returns only a status enum (`pending`, `paid`, `failed`); no personal data; `no-store` | T-WFP-33 | L |
| 7-D | Denial of service | Polling storm from many tabs or bots | L | M | Client polls every 3 s for ≤ 60 s (proposal); server rate limit per IP; the endpoint reads only the order status (no outbound call) | T-WFP-34 | L |
| 7-E | Elevation of privilege | n/a | — | — | — | — | — |

### Flow 8 — Refund

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 8-S | Spoofing | CSRF or a customer calls the WooCommerce refund action (AC-4) | H | M | WooCommerce refund AJAX checks nonce and `edit_shop_orders` (UNVERIFIED, no source id; the module test proves it); `process_refund()` checks `current_user_can( 'edit_shop_orders' )` again | T-WFP-35 | L |
| 8-T | Tampering | Refund amount over the paid amount or in another currency | H | L | WooCommerce checks the remaining amount (UNVERIFIED); the module also checks: amount > 0, ≤ paid − refunded in minor units, currency = order currency | T-WFP-36 | L |
| 8-T2 | Tampering | Double refund: timeout, double click or two tabs send REFUND twice; WayForPay documents no idempotency key [S42] | H | M | Order lock during the refund call; no automatic retry; on timeout return `WP_Error` "Unknown result, check status before retry" (spec §7.2) and block a new refund until a CHECK_STATUS shows `refundAmount` [S43] | T-WFP-37 | M (provider has no idempotency: RR-WFP-3) |
| 8-T3 | Tampering | Refund response status in another case (`refunded`) is misread [S42] | M | M | Case-insensitive compare against a fixed list; unknown status → `WP_Error`, no WooCommerce refund | T-WFP-38 | L |
| 8-R | Repudiation | Shop manager denies a refund | M | L | Order note with user id, amount, reason; log line with request id | T-WFP-39 | L |
| 8-I | Information disclosure | Refund reason text from the admin sent to the provider contains personal data | L | L | `comment` = sanitised reason, max length (UNVERIFIED limit), default "Refund for order #N" | T-WFP-38 | L |
| 8-D | Denial of service | n/a | — | — | — | — | — |
| 8-E | Elevation of privilege | Shop manager (insider) refunds to drain the merchant balance | H | L | WayForPay refunds go back to the paying card only (UNVERIFIED; not stated in [S42]); audit note; optional setting "Refunds need `manage_options`" (proposal) | T-WFP-39 | M (RR-WFP-5) |

### Flow 9 — CHECK_STATUS

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 9-S | Spoofing | CSRF on "Check status" | L | M | Nonce + `edit_shop_orders` | T-WFP-40 | L |
| 9-T | Tampering | Status answer with a wrong amount marks the order paid | H | L | The answer passes the same signature check (callback field order [S43]) when it has `merchantSignature`, and the same amount, currency and status rules as a callback | T-WFP-41 | L |
| 9-R | Repudiation | n/a: history entry and note as for callbacks | — | — | — | T-WFP-24 | L |
| 9-I | Information disclosure | n/a: the answer holds the same data as a callback; same redaction | — | — | — | T-WFP-09 | L |
| 9-D | Denial of service | Scheduled job storm: many pending orders, failed calls rescheduled without end | M | M | One job per order; schedule `status_check_after` then at most 3 checks with growing delay (proposal: 30 min, 2 h, 24 h); batch size limit per run; no job for orders older than 7 days | T-WFP-42 | L |
| 9-E | Elevation of privilege | n/a | — | — | — | — | — |

### Flow 10 — Settings and secrets

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 10-S | Spoofing | CSRF changes the merchant account or the key | H | M | Core settings route: nonce + capability (SR-CORE-02) | T-CORE-02; T-WFP-43 | L |
| 10-T | Tampering | Shop manager changes `merchant_account`, `secret_key`, `test_mode` or `merchant_domain` | H | M | Section "credentials" with `capability` = `manage_options` and `audit` = `true` (SR-CORE-45); change → log line + e-mail to the site admin address; turning test mode on needs a confirmation | T-WFP-44 | L |
| 10-R | Repudiation | Who switched test mode on | M | M | Audit log line with user id (SR-CORE-06) | T-WFP-44 | L |
| 10-I | Information disclosure | Secret in REST, page source, support report or `localize_script` data | H | L | Core masking (SR-CORE-07); the block integration `get_payment_method_data()` returns only title, description, supports | T-WFP-45 | L |
| 10-D | Denial of service | Wrong key saved → every callback fails | M | M | Diagnostics: count of signature failures in 24 h; "Test credentials" button calls CHECK_STATUS for a fake reference and reports the signature result (UNVERIFIED provider answer for an unknown reference) | T-WFP-46 | L |
| 10-E | Elevation of privilege | n/a beyond 10-T | — | — | — | — | — |

### Flow 11 — Render of stored values

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 11-S | Spoofing | n/a | — | — | — | — | — |
| 11-T | Tampering | Stored XSS through callback text (`reason`, `issuerBankName`, `paymentSystem`, `cardType`) in the order box, notes, module screen | H | M | Sanitise on input (text, length 255), escape on output by context; module screen list built as text | §9 rule 2; T-WFP-47 | L |
| 11-R | Repudiation | n/a | — | — | — | — | — |
| 11-I | Information disclosure | Customer sees the payment box or notes of another order | M | L | WooCommerce order access rules; customer-facing notes contain no card data | T-WFP-48 | L |
| 11-D | Denial of service | n/a | — | — | — | — | — |
| 11-E | Elevation of privilege | n/a beyond 11-T | — | — | — | — | — |

### Flow 12 — Logs and notes

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 12-S | Spoofing | n/a | — | — | — | — | — |
| 12-T | Tampering | Log injection through callback strings (newlines, very long text) | L | M | Core log strips control characters and limits size (SR-CORE-20) | T-CORE-26 | L |
| 12-R | Repudiation | n/a | — | — | — | — | — |
| 12-I | Information disclosure | Secret, signature, full e-mail, phone or `recToken` in logs or notes (AC-5) | H | M | Core redaction (SR-CORE-09) plus a module redaction list: `merchantSignature`, `signature`, `recToken`, `email`, `phone`, `clientEmail`, `clientPhone`; debug auto-off after 24 h | T-WFP-09, T-WFP-26 | L |
| 12-D | Denial of service | Debug log grows from callback floods | L | M | Throttled lines for invalid callbacks (SR-CORE-21) | T-WFP-27 | L |
| 12-E | Elevation of privilege | n/a | — | — | — | — | — |

### Flow 13 — Privacy and uninstall

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 13-S | Spoofing | Direct request to `uninstall.php` | M | M | `WP_UNINSTALL_PLUGIN` check | T-WFP-49 | L |
| 13-T | Tampering | Uninstall deletes payment meta needed for accounting and refunds | M | L | Order meta kept (MODULE-API.md §13); options, secrets and scheduled jobs deleted | T-WFP-49 | L |
| 13-R | Repudiation | n/a | — | — | — | — | — |
| 13-I | Information disclosure | Exporter misses the masked PAN and payment system; secrets stay after uninstall | L | L | Exporter lists `_dextora_wfp_card_mask`, `_dextora_wfp_payment_system`; eraser follows the WooCommerce order data setting; secrets deleted on uninstall | T-WFP-50 | L |
| 13-D | Denial of service | n/a | — | — | — | — | — |
| 13-E | Elevation of privilege | n/a | — | — | — | — | — |

## 6. Abuse cases

Template cases AC-1 … AC-5 map to the module cases: AC-1 → AC-WFP-01, AC-2 → AC-WFP-02, AC-3 → AC-WFP-04, AC-4 → AC-WFP-10, AC-5 → AC-WFP-14.

| Id | Abuse case | Expected result | Test id |
|---|---|---|---|
| AC-WFP-01 | Forged callback `transactionStatus=Approved` with a wrong or missing signature | HTTP 400, no `accept`, order unchanged, log line; 429 after the limit | T-WFP-17, T-WFP-27 |
| AC-WFP-02 | Replay of a valid `Approved` callback; replay of an old `Declined` after `Approved` | First: no second state change, `accept`. Second: order stays paid, note only | T-WFP-25 |
| AC-WFP-03 | Attacker signs `Approved` with the public test key for a live order | Rejected: test account does not match a live order; order unchanged | T-WFP-18 |
| AC-WFP-04 | Valid callback with a lower `amount` or another `currency` | Order On hold, note "amount mismatch", admin e-mail, no payment completion | T-WFP-21 |
| AC-WFP-05 | Valid callback with a reference of another order or an unknown reference | No change to any order; answer per open question 6 | T-WFP-23, T-WFP-30 |
| AC-WFP-06 | Callback with a valid signature but edited unsigned fields (`email`, `phone`, `reason` with `<script>`) | Billing data unchanged; text stored sanitised and printed escaped | T-WFP-22, T-WFP-47 |
| AC-WFP-07 | 1 MB body, 512-level nested JSON, form body with junk | 400 before parse or after a safe parse; no PHP warning | T-WFP-27 |
| AC-WFP-08 | Callback and CHECK_STATUS job for the same order at the same time | One state change, one note | T-WFP-20 |
| AC-WFP-09 | Shopper posts `transactionStatus=Approved` to the order-received page | Order unchanged | T-WFP-32 |
| AC-WFP-10 | Customer or subscriber calls refund, check status, or the settings route | 403, no state change, no outbound call | T-WFP-35, T-WFP-40, T-WFP-43 |
| AC-WFP-11 | Double click on "Refund", or a timeout followed by a second refund | One REFUND call; the second is blocked until CHECK_STATUS | T-WFP-37 |
| AC-WFP-12 | Purchase answer `url` points to `https://evil.example/` or `http://` | No redirect to it; fallback page used; log line | T-WFP-11 |
| AC-WFP-13 | Guest iterates `?dextora-wayforpay-pay=` values or status endpoint ids | 403 / 404; 429 after the limit; no personal data | T-WFP-12, T-WFP-33 |
| AC-WFP-14 | SecretKey, signature, `recToken`, full e-mail or phone in a log, note, REST response, page source or support report | Never | T-WFP-09, T-WFP-26, T-WFP-45 |
| AC-WFP-15 | Shop manager changes the merchant account or switches test mode on | 403; an admin change writes an audit line and sends the admin e-mail | T-WFP-44 |
| AC-WFP-16 | Product name with `;`, CR, LF or 10,000 characters | Characters removed, length cut; signature still valid in the sandbox | T-WFP-06 |
| AC-WFP-17 | Page cache serves a stored answer for the callback URL | Diagnostics "fail" with the fix text | T-WFP-28 |
| AC-WFP-18 | Second `Approved` with a new reference on an already paid order (two tabs) | Order stays paid; note "duplicate payment, refund manually"; admin e-mail | T-WFP-51 |

## 7. Residual risks

| Id | Risk | Why it stays | Proposed acceptance |
|---|---|---|---|
| RR-WFP-1 | HMAC-MD5 is an old MAC; RFC 6151 advises against it in new designs [S62] | Provider scheme; no practical MAC attack is known [S62] | Strong secret, server-side only; owner accepts; revisit if WayForPay offers another scheme |
| RR-WFP-2 | The test key is public [S44]; an admin can expose test mode to all shoppers | Test mode is a needed feature | Gateway visible only to staff in test mode (proposal), mode-bound callbacks, banner; owner decides the default |
| RR-WFP-3 | REFUND has no documented idempotency key [S42] | Provider API | No automatic retry, lock, check status first; owner accepts |
| RR-WFP-4 | Host-level caches or WAFs can block or cache the callback | Outside the plugin | Diagnostics probe and docs; owner accepts |
| RR-WFP-5 | A shop manager can refund | WooCommerce role model | Audit note; optional admin-only refunds; owner decides |
| RR-WFP-6 | Callback fields outside the signature are untrusted | Provider scheme | They never drive a decision; owner accepts |
| RR-WFP-7 | No time window on callbacks: an old valid callback stays valid for its reference | No signed timestamp [S40] | Idempotency and no-move-back rules; owner accepts |

## 8. Review record

| Item | Value |
|---|---|
| Approval | Owner, 2026-12-15 (G0). Defaults marked "proposal" accepted; recorded in [../modules/wayforpay.md §14](../modules/wayforpay.md#14-owner-decisions-2026-12-15) |
| Pull request | #8 (model), code: `feat/wayforpay` |
| G0 status | Approved by the owner on 2026-12-15 (defaults marked "proposal" accepted) |
| Spec changes made for this model | Spec §16 lists the open TODO(spec) items that block code |
| Next review | Before code of §2.1 features (AUTH, recurring, widget); when a flow or an endpoint changes; before 1.0 (G4 external review) |

## 9. Security requirements for phase 2 code

| Id | Requirement | Test | Layer | Gate |
|---|---|---|---|---|
| SR-WFP-01 | Purchase amount, currency and product lines come only from the stored `WC_Order`; no request value enters a signed field. | T-WFP-01 | I | G1 |
| SR-WFP-02 | The gateway is hidden and `process_payment()` refuses orders in an unsupported currency. | T-WFP-02 | I | G1 |
| SR-WFP-03 | Signature builders for Purchase, callback, answer, refund and check status follow the field orders of [S40][S42][S43], join with `;`, use UTF-8, and use `hash_hmac( 'md5', … )`. Known-answer vectors come from a WayForPay-confirmed source (TODO(spec) W-1). | T-WFP-05 (U, vectors), T-WFP-52 (sandbox call with the test merchant accepts our Purchase signature) | U, E | G1 |
| SR-WFP-04 | Product names are stripped of `;`, CR, LF and control characters and cut to the provider limit; one total line is sent when the line sum differs from the total. | T-WFP-06 | U | G1 |
| SR-WFP-05 | `orderReference` matches `^[0-9]+-[0-9]+$` and is unique per attempt. | T-WFP-07 | U | G1 |
| SR-WFP-06 | The Purchase answer `url` is used only when it is `https` and its host is in the WayForPay allowlist; else the fallback page is used. | T-WFP-11 | U, I | G1 |
| SR-WFP-07 | The fallback page and the status endpoint need the order key (compared with `hash_equals`), serve only orders of this gateway, send `no-store`, `no-referrer`, `noindex`, and count failures per IP. | T-WFP-12, T-WFP-14, T-WFP-33 | I | G1 |
| SR-WFP-08 | No checkout or admin page of the module contains a card input; v1 has no widget or iframe. | T-WFP-16 (e2e HTML scan) | E | G2 |
| SR-WFP-09 | The callback handler reads at most 64 KB of raw body, parses JSON with a depth limit, never calls `unserialize()`, and rejects other bodies with HTTP 400. | T-WFP-27 | I | G1 |
| SR-WFP-10 | The callback handler checks `merchantAccount`, then the HMAC-MD5 signature over the 8 callback fields with `hash_equals`, before it reads any other field for a decision or queries the database. A missing or invalid signature → HTTP 400, no `accept`, log line. | T-WFP-17, T-WFP-19 | U, I | G1, G2 |
| SR-WFP-11 | Each order stores its mode (`live` or `test`). A callback or status answer verified with the test key changes only a test order; one verified with the live key changes only a live order. | T-WFP-18 | I | G1, G2 |
| SR-WFP-12 | In test mode the gateway is available only to users with `manage_woocommerce` (proposal; owner may change the default) and every admin screen shows a test-mode banner. | T-WFP-18 | I, E | G1 |
| SR-WFP-13 | The callback amount is parsed by a strict pattern into integer minor units and compared with the order total and currency. A mismatch sets On hold, adds a note and sends an admin e-mail; it never calls `payment_complete()`. | T-WFP-21 | U, I | G1, G2 |
| SR-WFP-14 | Unsigned callback fields never change order status, billing data or amounts. `recToken` is never stored. Display fields are sanitised and limited to 255 characters. | T-WFP-22 | I | G1 |
| SR-WFP-15 | The order is found by an exact match of the stored reference (current or a previous attempt of the same order) through the HPOS-safe order query. | T-WFP-23 | I | G1 |
| SR-WFP-16 | Status changes run under the core order lock with a re-read of the order; one change per event. | T-WFP-20 | I | G1 |
| SR-WFP-17 | Duplicate callbacks cause no second state change and get `accept`. A final status never moves back. An old-attempt reference adds only a note. A second `Approved` on a paid order adds the note "duplicate payment" and an admin e-mail. | T-WFP-25, T-WFP-51 | I | G1, G2 |
| SR-WFP-18 | The answer is `{"orderReference","status":"accept","time","signature"}` signed over `orderReference;status;time` and is sent only after a valid signature. | T-WFP-30, T-WFP-31 | U, I | G1 |
| SR-WFP-19 | Invalid callbacks are counted per IP (SR-CORE-34); after the limit HTTP 429; valid signed callbacks are never blocked. | T-WFP-27 | I | G2 |
| SR-WFP-20 | Callback, fallback page and status endpoint responses send `Cache-Control: no-store`; diagnostics probe the callback URL and fail when a cached answer comes back. | T-WFP-28 | I | G1 |
| SR-WFP-21 | The callback handler ignores the logged-in user and grants no capability. | T-WFP-29 | I | G1 |
| SR-WFP-22 | The order-received page never changes the order status and ignores posted fields. | T-WFP-32 | I, E | G1 |
| SR-WFP-23 | Refund and check-status actions need `edit_shop_orders` and a valid nonce; `process_refund()` checks the capability again. | T-WFP-35, T-WFP-40 (G1 negative tests) | I | G1 |
| SR-WFP-24 | Refund amount is > 0, ≤ paid − already refunded (minor units), in the order currency. | T-WFP-36 | U, I | G1 |
| SR-WFP-25 | A refund runs under the order lock and is never retried automatically. A timeout returns `WP_Error` and blocks a new refund until a CHECK_STATUS result is stored. | T-WFP-37 | I | G1 |
| SR-WFP-26 | Refund and status answers: statuses are compared case-insensitively against a fixed list; an unknown status gives `WP_Error` and no WooCommerce refund; a signature in the answer, when present, is verified. | T-WFP-38, T-WFP-41 | U | G1 |
| SR-WFP-27 | Every callback, refund and status check writes a history entry (max 20) and an order note with status, reason code, request id and, for admin actions, the user id. | T-WFP-24, T-WFP-39 | I | G1 |
| SR-WFP-28 | Scheduled status checks: one job per order, at most 3 attempts with growing delay, batch limit per run, none for orders older than 7 days. | T-WFP-42 | I | G1 |
| SR-WFP-29 | The credentials section (`merchant_account`, `secret_key`, `test_merchant_account`, `test_secret_key`, `test_mode`, `merchant_domain`) has `capability` = `manage_options` and `audit` = `true`; a change logs the user and sends an e-mail to the site admin address. | T-WFP-43, T-WFP-44 | I | G1 |
| SR-WFP-30 | Secrets are never in REST responses, block payment method data, HTML, JS or support reports. | T-WFP-45 (crawl with a known secret) | I, E | G1 |
| SR-WFP-31 | Logs, notes and the "last 10 callbacks" list never contain the secret, any signature value, `recToken`, a full e-mail or phone, or a full PAN. | T-WFP-09, T-WFP-26 (G2 log redaction) | I | G2 |
| SR-WFP-32 | All callback-derived text is escaped by context on output (order box, notes, module screen, e-mails). | T-WFP-47 (E with XSS payloads) + PHPCS `EscapeOutput` | E | G1 |
| SR-WFP-33 | All outbound calls use fixed WayForPay URL constants through the core HTTP client (HTTPS, certificate check, timeout, size limit, no redirects). | T-WFP-05, T-CORE-33 | U | G1 |
| SR-WFP-34 | Diagnostics shows the count of signature failures in 24 h and the cache probe result; the secret is never shown. | T-WFP-46 | I | G1 |
| SR-WFP-35 | The privacy exporter lists the masked PAN and payment system; uninstall deletes options, secrets and scheduled jobs and keeps order meta. | T-WFP-49, T-WFP-50 | I | G1 |
| SR-WFP-36 | readme.txt and docs state the full-redirect model (no card data on the site) and do not claim PCI compliance for the merchant [S60][S61]. | T-WFP-53 (docs check in review) | — | G4 |

## 10. Open TODO(spec) items that block code

These items are listed in [../modules/wayforpay.md §16](../modules/wayforpay.md#16-todospec-items-status-after-the-sandbox-check-2026-12-15). Status 2026-12-15: W-1 and W-7 closed; W-2, W-4, W-5, W-6 partly closed by the public sandbox; W-3 open. Each open part has a fail-closed default in the spec §16.

| Id | Item | Blocks |
|---|---|---|
| W-1 | Known-answer signature vector: the docs example does not reproduce its published value. Get a confirmed vector from WayForPay support or confirm our builder against the sandbox with the test merchant [S44]. | SR-WFP-03 unit vectors |
| W-2 | Hosts that the Purchase `url` can point to (allowlist). | SR-WFP-06 |
| W-3 | Callback content type (JSON body vs form body) and the source IP list, if any. | SR-WFP-09 parser fallback |
| W-4 | Format of `amount` in callbacks and status answers (decimals, separator) and of `time` in the answer. | SR-WFP-13, SR-WFP-18 |
| W-5 | Max length of `productName` and `comment`. | SR-WFP-04, refund comment |
| W-6 | Refund rules: partial and multiple refunds, idempotency, whether the refund response is signed. | SR-WFP-24 … SR-WFP-26 |
| W-7 | Owner decisions: open questions 2 (currencies), 5 (RefundInProcessing), 6 (unknown reference answer), 8 (expired orders), and the test-mode visibility default (SR-WFP-12). | Status map, SR-WFP-12 |

G0 status: approved by the owner on 2026-12-15
