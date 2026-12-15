# Module: DEXTORA WayForPay for WooCommerce (`dextora-wayforpay`)

| Item | Value |
|---|---|
| Module id | `wayforpay` |
| Slug / name (ADR 0010) | `dextora-wayforpay` / DEXTORA WayForPay for WooCommerce (owner decision 2026-12-15) |
| Requires Plugins | `dextora`, `woocommerce` |
| Markets | `ua` (provider-named slug, ADR 0010) |
| Core API | `1.0` minimum |
| Roadmap phase | 3 (ADR 0015) |
| Supports DEXTORA service | Payment integration: https://dextora.agency/en/services/integrations/payment-integration/ ([../handbook/BUSINESS-FIT.md](../handbook/BUSINESS-FIT.md)) |
| Threat model (G0) | [../threat-models/wayforpay.md](../threat-models/wayforpay.md) (approved by the owner on 2026-12-15) |
| Status | Approved; 0.1.0 (test release) in development. G4 external review before 1.0 |

Source ids `[Sx]` point to [../SOURCES.md](../SOURCES.md). All API facts come from the WayForPay wiki [S40]–[S44].

## 1. Purpose

A WooCommerce payment gateway for WayForPay. The shopper pays on the WayForPay hosted payment page. The shop gets the final status by the server-to-server callback (serviceUrl). The module supports HPOS, the block checkout and refunds from the order screen.

Prior art on wordpress.org: an independent plugin exists (`catcode-card-payments-with-wayforpay-for-woocommerce`); WayForPay publishes its own module on GitHub only, not on wordpress.org [S45]. Our plugin must differ by quality, security gates, HPOS and blocks support, and the shared DEXTORA admin.

## 2. Scope v1

| Feature | Description |
|---|---|
| Hosted payment page | Redirect to WayForPay. No card data on the site (PCI note, §11). |
| Classic + block checkout | Same gateway, block integration with `AbstractPaymentMethodType` [S7]. |
| Callback | serviceUrl handler with signature check, amount and currency check, idempotency. |
| Status mapping | WayForPay `transactionStatus` → WooCommerce status (§6). |
| Refunds | Full and partial refunds from the order screen (REFUND API). |
| Status check | CHECK_STATUS on admin click and by a scheduled job for orders without a final status. |
| Test mode | Uses the test merchant from the WayForPay docs [S44]. Live and test credentials are separate settings. |
| Language | Payment page language from the site or order language (`UA`, `EN`, else `AUTO`) [S40]. |
| Order notes | Every status change with the request id, status, reason code. No card data except the masked PAN that WayForPay sends. |

### 2.1 Not in v1

- Hold / two-step payments (`merchantTransactionType=AUTH` and settle). Possible later.
- Recurring payments (`regular*` fields), saved cards (`recToken`).
- Payment widget (popup) on the site.
- WayForPay invoices, P2P, payouts.

## 3. Settings

| Id | Type | Default | Notes |
|---|---|---|---|
| `merchant_account` | text | — | Live merchant login. |
| `secret_key` | secret | — | Live SecretKey. wp-config override `DEXTORA_WAYFORPAY_SECRET_KEY`. |
| `test_mode` | toggle | on (until live credentials exist) | Uses test credentials. Test orders get a "TEST" note. |
| `test_merchant_account`, `test_secret_key` | text, secret | empty | Not pre-filled: SECURITY.md §9 rule 14 (public test credentials are referenced by link, not copied). The help text points to [S44]. wp-config override `DEXTORA_WAYFORPAY_TEST_SECRET_KEY`. |
| `merchant_domain` | text | host of `home_url()` | `merchantDomainName`. |
| `order_lifetime` | number (seconds) | empty | `orderLifetime`; empty = WayForPay default (not given in docs [S40]). |
| `status_after_payment` | order_status | `wc-processing` | `wc-processing` or `wc-completed` only. For virtual-only orders WooCommerce may move to completed. |
| `currencies` | multiselect: UAH, USD, EUR | UAH | Open question 2 (§14). The gateway is hidden for other currencies. |
| `refunds_admin_only` | toggle | off | Threat model 8-E proposal: on = refunds need `manage_options`. |
| `send_items` | toggle | on | Send product lines; see §7.1 rounding rule. |
| `language_mode` | select: site / fixed UA / fixed EN / AUTO | site | |
| `status_check_after` | number (minutes) | 30 | Scheduled CHECK_STATUS for pending orders. |
| `debug` | — | — | Not a module setting: the core debug mode (ADR 0013 decision 7, 24 h) covers all modules. |
| `callback_url` | readonly | — | Shown with a copy button (to paste into the WayForPay merchant cabinet if needed). |

The section `credentials` (`merchant_account`, `secret_key`, `test_mode`, `test_merchant_account`, `test_secret_key`, `merchant_domain`) has `capability` = `manage_options` and `audit` = `true` (SR-WFP-29).

Gateway settings in WooCommerce > Settings > Payments: enable, title, description, order button text.

## 4. Front behaviour

### 4.1 Classic checkout

1. `process_payment( $order_id )` builds the Purchase request (§7.1).
2. The module calls the Purchase endpoint with `behavior=offline`. WayForPay returns JSON with a `url` field [S40]. The module returns `array( 'result' => 'success', 'redirect' => $url )`.
3. Fallback when the offline call fails with a network error: return a redirect to a site page `/?dextora-wayforpay-pay=<order key>` that renders an auto-submit POST form to `https://secure.wayforpay.com/pay` (with a visible "Continue" button for users without JS).

### 4.2 Block checkout

- Integration class extends `AbstractPaymentMethodType`, registered on `woocommerce_blocks_payment_method_type_registration` [S7].
- `get_payment_method_data()` returns title, description, supports (`products`, `refunds`).
- No input fields in the payment method content. The legacy `process_payment()` runs for block orders too [S7]; the redirect works the same.
- Declare `cart_checkout_blocks` and `custom_order_tables` compatibility on `before_woocommerce_init` [S7].

### 4.3 Return page

- `returnUrl` = the WooCommerce order-received URL.
- The return page never changes the order status. Reason: the browser return is not signed. Only the callback or CHECK_STATUS changes the status.
- When the order is still pending on the return page, the page shows "Payment is processing" and polls a small status endpoint (order key required) for up to 60 s. After that it shows the text "We will confirm by e-mail".

## 5. Admin behaviour

- Order screen box: WayForPay `orderReference`, last `transactionStatus`, `reasonCode` + text, masked card, payment system, fee (if sent), buttons "Check status" and "Open log".
- Refund through the standard WooCommerce refund UI ("Refund via WayForPay").
- Module screen: credentials, test mode banner, callback URL, last 10 callbacks (time, order, status, signature ok/fail).

## 6. Order flow and statuses

```mermaid
sequenceDiagram
    participant S as Shopper
    participant W as WooCommerce site
    participant P as WayForPay
    S->>W: Place order
    W->>P: Purchase (behavior=offline), signed
    P-->>W: {url}
    W-->>S: redirect to url
    S->>P: pays on hosted page
    P->>W: serviceUrl callback (JSON, signed)
    W->>W: verify, lock order, map status
    W-->>P: {orderReference, status: accept, time, signature}
    P-->>S: redirect to returnUrl
    S->>W: order-received page (no status change)
```

Status map (statuses from [S41]):

| `transactionStatus` | WooCommerce action | Note |
|---|---|---|
| `Approved` | `$order->payment_complete( $orderReference )` | Only when amount and currency match. |
| `InProcessing` | keep Pending | note |
| `Pending` (anti-fraud check) | On hold | note "anti-fraud check" |
| `WaitingAuthComplete` | On hold | not expected in v1 (no AUTH); note + admin warning |
| `Declined` | Failed | note with `reasonCode` and `reason` |
| `Expired` | Failed (owner default, §14 question 8) | note |
| `Refunded`, `Voided` | Refunded only when a CHECK_STATUS answer shows `refundAmount` ≥ total; a callback adds a note and schedules a CHECK_STATUS | refund created by the admin action is not duplicated |
| `RefundInProcessing` | note only | shop balance too low [S41]; a REFUND answer with this status counts as done (§14 question 5) |
| unknown value | note + warning log, no status change | |

Rules:

- A final status (`processing`, `completed`, `refunded`) is never moved back by a later callback with a non-final status.
- `Approved` after `Failed` (late success) moves the order to paid and adds a note "late payment".
- Every callback is stored as a short history entry in order meta (status, time, request id), max 20 entries.

## 7. External API

Endpoints [S40]–[S43]:

| Call | URL | Method |
|---|---|---|
| Purchase | `https://secure.wayforpay.com/pay` (`?behavior=offline` for JSON answer) | POST form |
| Refund | `https://api.wayforpay.com/api`, `transactionType=REFUND` | POST JSON |
| Check status | `https://api.wayforpay.com/api`, `transactionType=CHECK_STATUS` | POST JSON |

Signature: `merchantSignature = HMAC_MD5( SecretKey, UTF-8 string of fields joined with ";" )` [S40]. In PHP: `hash_hmac( 'md5', implode( ';', $fields ), $secret )`. Compare with `hash_equals()`.

### 7.1 Purchase

Fields sent by the module [S40]:

| Field | Value |
|---|---|
| `merchantAccount` | setting |
| `merchantDomainName` | setting |
| `merchantTransactionSecureType` | `AUTO` |
| `merchantSignature` | see order below |
| `orderReference` | `<order id>-<attempt number>`; the attempt number is the Unix time of the attempt and always higher than the previous one (stored in order meta). Reason: WayForPay refuses a reference that it saw before (reason code 1112 "Duplicate Order ID", sandbox 2026-12-15); a plain counter repeats on staging copies and on the shared test merchant. The order id, not the order number, keeps the format `^[0-9]+-[0-9]+$` (threat model 2-T2 proposal). On 1112 the module makes one new attempt. |
| `orderDate` | order creation time, Unix seconds |
| `amount` | order total, 2 decimals, `.` separator |
| `currency` | order currency (supported list: open question 2) |
| `productName[]`, `productPrice[]`, `productCount[]` | order lines (§7.1.1) |
| `returnUrl` | order-received URL |
| `serviceUrl` | callback URL (§8) |
| `language` | `UA`, `EN` or `AUTO` |
| `clientFirstName`, `clientLastName`, `clientEmail`, `clientPhone` | billing data (optional fields [S40]) |
| `orderLifetime` | setting, when set |
| `apiVersion` | `1` (open question 4 for v2) |

Signature order for Purchase [S40]: `merchantAccount;merchantDomainName;orderReference;orderDate;amount;currency;productName[0..n];productCount[0..n];productPrice[0..n]`. The arrays are not interleaved: all names, then all counts, then all prices. Docs example: the string `test_merchant;www.market.ua;DH783023;1415379863;1547.36;UAH;<name 1>;<name 2>;1;1;1000;547.36` with the sample key on that page is shown with the result `b95932786cbe243a76b014846b63fe92` [S40]. A local check on 2026-12-14 does not give this value, so the docs value is not a known-answer test. W-1 is closed (§16): the builder makes exactly the docs string, and the public sandbox with the test merchant [S44] accepted signatures of this builder on 2026-12-15 (Purchase `behavior=offline` → `url`; a wrong key → reason code 1113 "Invalid signature"). Unit known-answer vectors use a made-up key, with values computed outside PHP.

#### 7.1.1 Product lines

- One line per order item: name (plain text, max 255 characters: sandbox answer "Each elements from productName must have length from 1 to 255 chars", reason code 1109, 2026-12-15), unit price, quantity.
- Shipping and fees as extra lines.
- The sandbox accepted a Purchase with `Σ price × count ≠ amount` (2026-12-15), so the sum is not checked at Purchase. The module still sends one line "Order #<number>" with the total and count 1 when the sum of lines differs from the total (discounts, rounding, taxes) or a line is not a whole number of minor units per unit, so the payment page never shows wrong prices.

### 7.2 Refund

Request [S42]: `transactionType=REFUND`, `merchantAccount`, `orderReference`, `amount`, `currency`, `comment` (refund reason or "Refund for order #N"), `merchantSignature`, `apiVersion` (optional).
Signature order: `merchantAccount;orderReference;amount;currency`.
Response: `merchantAccount`, `orderReference`, `transactionStatus` (`Refunded`, `Voided`, `Declined`; the doc example uses lower case), `reason`, `reasonCode`. The sandbox answer (2026-12-15, unknown reference) has `merchantSignature` over `merchantAccount;orderReference;transactionStatus;reasonCode` [S42]; the module requires it: an answer without a valid signature counts as an unknown result. Compare statuses case-insensitively.

`process_refund()` result:

| Response | Return | Note |
|---|---|---|
| `Refunded` / `Voided` | `true` | "Refunded X via WayForPay" |
| `RefundInProcessing` | `true` | "Refund accepted, in processing (shop balance)" + admin warning (open question 5) |
| `Declined` or error | `WP_Error` with `reason` | WooCommerce does not create the refund |

Refund HTTP call is not retried automatically (not idempotent). A timeout returns `WP_Error` "Unknown result, check status before retry"; the admin uses "Check status".

### 7.3 Check status

Request [S43]: `transactionType=CHECK_STATUS`, `merchantAccount`, `orderReference`, `merchantSignature`, `apiVersion`. Signature: `merchantAccount;orderReference`.
Response fields: `merchantAccount`, `orderReference`, `merchantSignature`, `amount`, `currency`, `authCode`, `createdDate`, `processingDate`, `cardPan`, `cardType`, `issuerBankCountry`, `issuerBankName`, `transactionStatus`, `reason`, `reasonCode`, `settlementDate`, `settlementAmount`, `fee`, `refundAmount`. Response signature uses the callback order (§8) [S43].
The result goes through the same status map as a callback.

## 8. Callback (serviceUrl)

- URL: `https://<site>/?wc-api=dextora_wayforpay` (WooCommerce API request hook `woocommerce_api_dextora_wayforpay`). Reason: standard for gateways, works without pretty permalinks.
- Method: POST. Body: JSON (the docs sample reads `php://input`; the content type is not stated [S40]). The handler reads the raw body and parses it as JSON whatever the content type. A form-field body is rejected (fail closed; W-3 open). A lost callback is still caught by the scheduled CHECK_STATUS.
- WayForPay sends the callback on each status change and retries for 4 days until it gets a correct answer [S40].

Fields [S40]: `merchantAccount`, `orderReference`, `merchantSignature`, `amount`, `currency`, `authCode`, `email`, `phone`, `createdDate`, `processingDate`, `cardPan`, `cardType`, `issuerBankCountry`, `issuerBankName`, `recToken`, `transactionStatus`, `reason`, `reasonCode`, `fee`, `paymentSystem`.

Verification order:

1. Rate limit per IP for invalid requests (SECURITY.md).
2. Parse JSON (`json_decode`, depth limit, max body size 64 KB). Never `unserialize`.
3. `merchantAccount` equals the configured live or test account.
4. Signature: `HMAC_MD5( merchantAccount;orderReference;amount;currency;authCode;cardPan;transactionStatus;reasonCode )` with `hash_equals()` [S40].
5. Find the order by the order id in `orderReference` (`wc_get_order`, HPOS-safe), then require an exact match with a stored reference of that order (current or an earlier attempt). Unknown → log, answer `accept` (owner default of open question 6).
6. Amount and currency: compare the callback amount with the order total in minor units (integer). Mismatch → order On hold, note "amount mismatch", admin e-mail, no payment completion.
7. Lock the order (core `orders()->lock()`), re-read the order, apply the status map, unlock.
8. Duplicate callback with the same status → no change, answer `accept`.

Answer [S40]: JSON `{"orderReference": "...", "status": "accept", "time": <unix>, "signature": HMAC_MD5( orderReference;status;time )}`. `time` = Unix seconds of the server (the docs example value 1415379863 is a Unix time). An order that another request locks gets HTTP 503 without `accept`, so WayForPay retries.
On an invalid signature: HTTP 400, no `accept` (WayForPay then retries; this protects against a lost callback after a key rotation).

## 9. Data stored

| Where | Key | What | Personal data |
|---|---|---|---|
| Order meta | `_dextora_wfp_reference` | current `orderReference` | no |
| Order meta | `_dextora_wfp_attempt` | attempt counter | no |
| Order meta | `_dextora_wfp_status`, `_dextora_wfp_reason_code` | last status | no |
| Order meta | `_dextora_wfp_card_mask`, `_dextora_wfp_payment_system` | masked PAN as sent by WayForPay | low (masked) |
| Order meta | `_dextora_wfp_history` | last 20 status events | no |
| Secrets | `dextora_wayforpay_secrets` | SecretKey (live, test) | n/a |

Not stored: `recToken`, full callback body (only in debug log, redacted).

## 10. External services disclosure (readme.txt)

WayForPay (WAYFORPAY LLC, Ukraine): the plugin sends order number, amount, currency, product names, prices and counts, customer name, e-mail and phone, the return and callback URLs, when the shopper places an order with this method, and on refund and status check. Terms and privacy links: from the WayForPay site (owner confirms the URLs).

## 11. Security notes

- PCI DSS: the shopper enters card data only on the WayForPay hosted page (redirect). This is the full-redirect model. PCI SSC FAQ 1588 says the new SAQ A script criterion does not apply to redirects [S60]. The shop's PCI scope is the merchant's own responsibility; the readme states the model, not a compliance claim.
- HMAC_MD5 is the provider's scheme. We cannot change it. Keep the secret strong and server-side only.
- The callback handler never trusts `amount`, `currency` or `transactionStatus` before the signature check.
- Secrets never go to the browser. The Purchase form fallback page contains the signature, not the key.
- See SECURITY.md G2 "payment callback test suite" and G4.

## 12. Edge cases

- Shopper pays twice for one order (two tabs) → second `Approved` on a paid order: note "duplicate payment, refund manually", admin e-mail.
- Shopper returns before the callback → §4.3.
- Order total changed by the admin after the payment link → new attempt reference; the old reference callbacks only add notes.
- Callback for a test-mode order while live mode is on → accept only with the matching account; log.
- Currency of the order not supported → gateway hidden at checkout.
- Secret key changed in the cabinet but not in the plugin → callbacks fail signature; diagnostics shows the count of signature failures in 24 h.
- Site behind a proxy or CDN → callback URL must not be cached (send `Cache-Control: no-store`, exclude from page cache).
- Clock skew → `time` in our answer uses server time; no time window check on incoming callbacks (field not signed).

## 13. Test plan

- Unit: signature builders for Purchase (docs vector), callback, answer, refund, check status; status map; amount compare in minor units; product line fallback.
- Integration: callback handler with fixtures: valid, bad signature, unknown order, wrong amount, wrong currency, replay, out-of-order (`Declined` after `Approved`), duplicate.
- E2E (Playwright, wp-env, WayForPay test merchant): classic and block checkout → hosted page → callback reaches the site through a tunnel in CI (open question 7) or a simulated callback; refund full and partial; check status button.
- Security: negative tests for the callback endpoint and admin actions (SECURITY.md G1/G2); log redaction test (no secret, no full PAN, no e-mail in clear text).
- Manual: one live payment and refund (ROADMAP phase 3).

## 14. Owner decisions (2026-12-15)

The owner approved G0 on 2026-12-15 and accepted every default marked "proposal" in the threat model, including the W-7 questions. Recorded defaults:

| # | Question | Decision (default) |
|---|---|---|
| 1 | Plugin name and slug | "DEXTORA WayForPay for WooCommerce", slug `dextora-wayforpay` |
| 2 | Currencies | Setting `currencies` (UAH, USD, EUR; default UAH). The sandbox accepted all three (2026-12-15); the merchant selects only the currencies of the own account |
| 3 | Private test merchant | Not needed for 0.1.0: the public test merchant [S44] by link; a private one is welcome later |
| 4 | `apiVersion` | 1 |
| 5 | `RefundInProcessing` | Counts as done in WooCommerce, with a warning note and a log line |
| 6 | Unknown `orderReference` in a signed callback | Answer `accept` (stop retries), log line |
| 7 | Public tunnel for e2e callbacks in CI | No tunnel: integration tests post simulated signed callbacks |
| 8 | Expired unpaid orders | Failed |
| — | Test-mode visibility (SR-WFP-12) | Only users with `manage_woocommerce` see the gateway in test mode |
| — | Checkout throttle (threat model 1-D) | 10 failed payment starts per IP in 10 minutes |
| — | Status poll (7-D) | Every 3 s for up to 60 s |
| — | Scheduled checks (9-D) | After `status_check_after` (30 min), 2 h, 24 h; max 3; not for orders older than 7 days |
| — | Refunds need `manage_options` (8-E) | Optional setting `refunds_admin_only`, default off |
| — | Order reference for custom order numbers (2-T2) | Order id |

## 15. Sources

S1, S7, S40–S45, S60–S62, S88 in [../SOURCES.md](../SOURCES.md).

## 16. TODO(spec) items: status after the sandbox check (2026-12-15)

Source: threat model [../threat-models/wayforpay.md §10](../threat-models/wayforpay.md#10-open-todospec-items-that-block-code). Checks used only the public API docs [S40]–[S44] and the public sandbox with the test merchant [S44].

| Id | TODO(spec) | Status | Result or safe default |
|---|---|---|---|
| W-1 | Known-answer signature vector | Closed | The builder makes the docs string [S40]; the sandbox accepted the Purchase and CHECK_STATUS signatures and rejected a wrong key with reason code 1113. The CHECK_STATUS and REFUND answers are signed (callback field order; `merchantAccount;orderReference;transactionStatus;reasonCode`). Unit vectors use a made-up key; the sandbox contract test (`--group sandbox`) needs the test merchant by environment variables |
| W-2 | Hosts of the Purchase `url` | Partly closed | The sandbox answer `url` is on `secure.wayforpay.com`. Allowlist = `secure.wayforpay.com` only, HTTPS, no port or user info. Any other URL → fallback page (fail closed). Open: a full host list from WayForPay |
| W-3 | Callback content type and source IPs | Open | Default: raw body parsed as JSON (any content type), other bodies → HTTP 400; no IP allowlist (the signature is the control). The scheduled CHECK_STATUS catches a lost callback |
| W-4 | `amount` format in callbacks and status answers; `time` | Partly closed | `time` = Unix seconds. The CHECK_STATUS answer gives `amount` as `""` for an unknown order; the docs example gives a JSON number. The parser accepts a number or a decimal string with max 2 decimals; anything else is an amount mismatch (On hold). The signature check also tries the 2-decimal text of a JSON number |
| W-5 | Max length of `productName` and `comment` | Partly closed | `productName`: 1–255 characters (sandbox reason code 1109). `comment`: not documented; cut to 255 characters |
| W-6 | Refund rules | Partly closed | The REFUND answer is signed (sandbox). Open: partial and repeated refunds, idempotency. Default: no automatic retry; order lock; an unknown result (timeout, no or bad signature) blocks new refunds until a CHECK_STATUS result is stored; a refund from the cabinet changes the status only when CHECK_STATUS shows `refundAmount` ≥ total |
| W-7 | Owner decisions | Closed | §14 |

## 17. Implementation notes (0.1.0)

- Core API 1.0 has no `http()`, `orders()->lock()`, `sign()`, `money()` or `rate_limit()` services (MODULE-API.md §8 lists them as planned). The module has its own small versions: `Payments\Http` (`wp_safe_remote_post`, HTTPS, 15 s timeout, 64 KB limit, no redirects, no retry), `Support\OrderLock` (one row per order, `INSERT IGNORE`, 60 s TTL), `Payments\Signature` (`hash_hmac` + `hash_equals`), `Payments\Amount` (integer minor units), `Support\RateLimiter` (transients, `REMOTE_ADDR`).
- An `Approved` event for an earlier attempt of an unpaid order never completes the payment (SR-WFP-17). It adds a note, sends the admin e-mail, and puts a pending or failed order "On hold" so that WooCommerce does not cancel it while the merchant checks the payment.
- A `Refunded` or `Voided` callback adds a note and schedules a CHECK_STATUS in 1 minute; only the CHECK_STATUS answer (`refundAmount` ≥ total) moves a paid order to "Refunded". A refund created in WooCommerce is never duplicated.
- The "last 10 callbacks" list and the signature failures are on the gateway screen (WooCommerce > Settings > Payments > WayForPay) and in diagnostics, because the core module screen renders only schema fields in core API 1.0.
- The core settings UI saves `test_mode` like other fields; there is no extra confirmation dialog. The audit log line and the admin e-mail record each change (SR-WFP-29).
- Payment module rule (MODULE-API.md §5): the main file registers a callback handler at priority 999 that answers HTTP 503 without `accept` when the module did not boot.
