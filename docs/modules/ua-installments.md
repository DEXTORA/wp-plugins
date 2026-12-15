# Module: DEXTORA Installments for Ukraine (`dextora-ua-installments`)

| Item | Value |
|---|---|
| Module id | `ua-installments` |
| Slug / name (ADR 0010) | `dextora-ua-installments` / DEXTORA Installments for Ukraine |
| Requires Plugins | `dextora`, `woocommerce` |
| Markets | `ua` |
| Core API | `1.0` minimum (+ minor additions if needed) |
| Roadmap phase | 4 (ADR 0015) |
| Supports DEXTORA service | Payment integration: https://dextora.agency/en/services/integrations/payment-integration/ ([../handbook/BUSINESS-FIT.md](../handbook/BUSINESS-FIT.md)) |
| Threat model (G0) | [../threat-models/ua-installments.md](../threat-models/ua-installments.md) (draft, awaiting owner approval) |
| Status | Draft |

Source ids `[Sx]` point to [../SOURCES.md](../SOURCES.md).

## 1. Purpose

Ukrainian banks offer "pay in parts" products for online shops. The module gives one gateway per bank, one product page widget with the monthly payment, and one admin flow for the bank confirmations. Providers:

| Provider | Product | Public API docs |
|---|---|---|
| PrivatBank | "Оплата частинами" (PP), "Миттєва розстрочка" (II) | Yes, in a Google Doc linked from the bank pages; the old GitBook link now returns 404 [S50] |
| monobank | "Покупка частинами" | Yes, public page + Swagger [S52] |
| A-Bank | installments for online shops | **No public docs found** (§7.3) |

Prior art on wordpress.org: one independent plugin covers the three banks (`catcode-instalments-for-woocommerce`); monobank publishes `mono-checkout` (includes "Покупка частинами") [S45]. Our plugin must differ by quality, security gates, HPOS and blocks, and the shared DEXTORA admin.

## 2. Scope v1

| Feature | Description |
|---|---|
| Gateways | One WooCommerce gateway per provider, each with its own enable switch. Classic and block checkout. |
| Parts selector | The shopper selects the number of parts (allowed range per provider and per product). |
| Product page widget | "From X ₴ / month" per provider, with a selector of parts; calculated locally from the price and the parts count (no API call). |
| Eligibility rules | Min and max order amount, allowed categories or products, max parts per product. |
| Hold and confirm | For flows where the bank waits for the shop (PrivatBank hold, monobank `WAITING_FOR_STORE_CONFIRM`): the admin confirms or rejects from the order screen. |
| Status updates | Callbacks with signature check, plus a scheduled status poll (some states have no callback, §7.2). |
| Refunds | Full and partial refunds where the API supports them. |

### 2.1 Not in v1

- Bank-side commission display or price markup (owner gives the rules later; no prices in docs).
- "Instant installment" products of other banks.
- QR-cart flows of monobank (`/api/v1/qr/cart`).

### 2.2 Monthly payment display

The widget shows `ceil( price / parts )` in UAH as "from X ₴ × N". It does not show interest or fees, because the bank and the programme define them. The text says "Final terms in the bank app". Owner and banks confirm the wording (open question 3).

## 3. Settings

Per provider (section per provider):

| Id | Type | Notes |
|---|---|---|
| `<p>_enabled` | toggle | |
| `<p>_mode` | select: test / live | |
| `<p>_store_id` | text | PrivatBank `storeId`, monobank `store-id` |
| `<p>_secret` | secret | PrivatBank password, monobank store secret |
| `<p>_parts_min`, `<p>_parts_max` | number | within provider limits (PrivatBank 1–25 [S51], monobank from the programme) |
| `<p>_amount_min`, `<p>_amount_max` | money | within provider limits |
| `<p>_categories`, `<p>_exclude_products` | multiselect | eligibility |
| `<p>_merchant_type` | select: PP / II | PrivatBank only [S51] |
| `<p>_confirm_mode` | select: manual / on status "Completed" | when the shop confirms a held order |

Common: widget on/off, widget position (after price / after add-to-cart), order status after bank approval (default Processing).

## 4. Front behaviour

### 4.1 Classic checkout

- Each provider is a gateway. Its payment fields show a parts selector (select, accessible label) and the monthly amount.
- monobank needs the client phone in `+380…` format [S52]. The gateway reads the billing phone, normalises it with the core validator and shows an error when it is not a Ukrainian mobile number.

### 4.2 Block checkout

- One `AbstractPaymentMethodType` integration per provider [S7].
- The parts selector is a React component in the payment method `content`. The value goes to the server with the payment data (`paymentMethodData` in the Store API checkout request). Server-side checks repeat all rules.

### 4.3 Product page and cart

- Widget as a block (for block themes) and as a hook output `woocommerce_single_product_summary` (classic themes). A shortcode for page builders.
- No external script, no bank logo hotlinking: logos ship in the zip with the bank's permission (open question 4).

## 5. Admin behaviour

- Order screen box: provider, parts, bank order id, state and sub-state, buttons "Check status", "Confirm (goods issued)", "Reject", depending on state.
- Orders list filter "Awaiting bank confirmation".
- Module screen: one tab per provider, callback URLs, test mode banners.

## 6. Order flow and statuses

### 6.1 PrivatBank

```mermaid
sequenceDiagram
    participant W as Shop
    participant B as PrivatBank
    W->>B: payment/create (or payment/hold), signed
    B-->>W: {state: SUCCESS, token}
    W-->>W: redirect shopper to payment?token=...
    B->>W: callback {paymentState}
    alt hold flow and LOCKED
        W->>B: payment/confirm or payment/cancel (within 14 days)
    end
```

| `paymentState` [S51] | WooCommerce |
|---|---|
| `CREATED`, `CLIENT_WAIT`, `OTP_WAITING`, `PP_CREATION`, `WAIT_LIQPAY` | Pending (note) |
| `LOCKED` (hold confirmed by client, waits for shop) | On hold, admin must confirm or cancel within 14 days [S51] |
| `SUCCESS` | `payment_complete()` |
| `CANCELED`, `FAIL` | Failed (note with `message`) |

The doc says that a successful hold is not a concluded contract; the shop ships only after a successful confirm [S51].

### 6.2 monobank

| `state` / `order_sub_state` [S52] | WooCommerce |
|---|---|
| `IN_PROCESS` / `WAITING_FOR_CLIENT` | Pending |
| `IN_PROCESS` / `WAITING_FOR_STORE_CONFIRM` | On hold; the shop issues the goods, then calls `confirm` |
| `SUCCESS` / `ACTIVE`, `DONE` | `payment_complete()` (at `ACTIVE`) |
| `SUCCESS` / `RETURNED` | Refunded (full) or note |
| `FAIL` / any (e.g. `REJECTED_BY_CLIENT`, `CLIENT_NOT_FOUND`, `EXCEEDED_SUM_LIMIT`, `CONFIRM_TIME_EXPIRED`) | Failed, note with sub-state |

monobank sends callbacks only for `IN_PROCESS/WAITING_FOR_STORE_CONFIRM` and for `FAIL/*`; other states need a poll of `/api/order/state` [S52]. The module schedules polls (Action Scheduler) for open orders: every 5 minutes for 1 hour, then hourly for 24 hours, then daily until a final state or 15 days (proposal).

### 6.3 A-Bank

Unknown until the bank gives the API (§7.3).

## 7. External API

### 7.1 PrivatBank "Оплата частинами" [S50][S51]

Base: `https://payparts2.privatbank.ua/ipp/v2/`. All calls POST JSON, headers `Accept: application/json`, `Accept-Encoding: UTF-8`, `Content-Type: application/json; charset=UTF-8`.
Signature: `base64( sha1_binary( password + <fields> + password ) )`. In PHP: `base64_encode( sha1( $s, true ) )`.

| Call | Endpoint | Signed fields (between password … password) |
|---|---|---|
| Create | `payment/create` | `storeId, orderId, amount×100, partsCount, merchantType, responseUrl, redirectUrl, products_string` |
| Create with hold | `payment/hold` (partsCount ≥ 2) | same as create |
| Redirect shopper | GET `payment?token=…` | — |
| Confirm hold | `payment/confirm` | `storeId, orderId` |
| Cancel hold | `payment/cancel` | `storeId, orderId` |
| Refund | `payment/decline` (`amount`, optional `recipientId`) | `storeId, orderId, amount×100` |
| Cancel unfinished | `payment/reject` (only `CREATED`, `CLIENT_WAIT`) | `storeId, orderId` |
| State | `payment/state` (optional `showRefund`, `showAmount`, `showInfo`) | `storeId, orderId` |

`products_string` = for each product: `name + count + price×100` (concatenated). `amount×100` = amount in kopiyky without a separator (301.00 → `30100`) [S51].

Create request fields [S51]: `storeId` (≤20), `orderId` (≤50), `amount` (min 300, max 5 000 000), `partsCount` (1–25), `merchantType` (`II` or `PP`), `products[]` {`name` ≤128, `count` ≥1, `price` ≥0.01}, `responseUrl`, `redirectUrl`, `signature`; optional `sendPhone`, `advancePaymentDisabled`, `deliveryType`, `delivery`.
Create response: `{state: "SUCCESS", storeId, orderId, token, signature}` with signature over `state+storeId+orderId+token`; error `{state: "FAIL", …, message, signature}` with signature over `state+storeId+orderId+message`.
Callback to `responseUrl`: POST `{storeId, orderId, paymentState, message, signature}`, optional `iban`, `info{…}`, `advanceAmount`, `creditAmount`; signature over `storeId+orderId+paymentState+message`. The bank lists the source network `217.117.76.0/24` for firewall rules [S51]; the module does not rely on IP checks (signature is the control), but documents the range.

UNVERIFIED: the programme list and limits. A third-party plugin names programmes IA and PB and a 50 000 UAH limit; the doc shows only II/PP and 5 000 000. Confirm with the bank (open question 2). The doc ownership by the bank is likely but not proven [S50].

Test store data and test cards are in the doc [S51]. We do not copy them into this repo; tests read them from CI secrets or from the doc at setup.

### 7.2 monobank "Покупка частинами" [S52][S53]

Hosts: production `https://u2.monobank.com.ua`, sandbox `https://u2-demo-ext.mono.st4g3.com` [S52].
Auth headers: `store-id`, `signature` = `base64( hmac_sha256( raw UTF-8 body, store secret ) )`. Callback: the bank sends the `signature` header; verify the same way over the raw body [S52].

| Call | Endpoint (POST) | Main fields |
|---|---|---|
| Create | `/api/order/create` | `store_order_id` (1–64, idempotent), `client_phone`, `total_sum`, `invoice{date, number, point_id, source: INTERNET}`, `available_programs[{available_parts_count[], type: "payment_installments"}]`, `products[{name ≤500, count, sum}]`, `result_callback`; optional `additional_params` |
| State | `/api/order/state` | `order_id` → `{order_id, state, order_sub_state, message}` |
| Confirm (goods issued) | `/api/order/confirm` | `order_id` |
| Reject (goods not issued) | `/api/order/reject` | `order_id` |
| Return | `/api/order/return` | `order_id`, `return_money_to_card`, `store_return_id` (unique per return), `sum` |
| Paid check | `/api/order/check/paid` | → `{fully_paid, bank_can_return_money_to_card}` |
| Client check | `/api/v2/client/validate` | `{phone}` → `{found}` |

Create response: `{order_id}`, HTTP 201; a repeat with the same `store_order_id` returns the existing order (409 with the same body) [S53]. Minimum `total_sum` differs between the page (≥2) and the Swagger (≥1): use the page value and confirm with the bank.
Sandbox test data (store id, secret, test phone endings) are on the doc page [S52]; not copied here.
plata by mono (acquiring) is a separate product with ECDSA webhooks [S54]; not in this module.

### 7.3 A-Bank — docs not public

No public API documentation was found [S55]. A third-party plugin text suggests a flow like monobank (approval in the bank app, then shop confirmation), a store id and secret from the contract, and a test host; this is UNVERIFIED. An aggregator (Tranzzo) lists A-Bank installments as a method [S56]; using an aggregator is a different integration.

Request from A-Bank:

1. API specification: endpoints, request and response schemas.
2. Signature algorithm and headers.
3. Production and test base URLs, test credentials, test phones.
4. Callback format and how to verify it.
5. Status and sub-status list.
6. Confirm, reject, return and refund calls.
7. Programme types, parts range, amount limits.
8. IP allowlist needs.
9. Brand and legal rules for the widget and checkout text.
10. Permission to publish an integration in a public GPL plugin.

Until these arrive, A-Bank is not in v1 (ROADMAP phase 4 exit criterion 1).

## 8. Callbacks

| Provider | URL | Verify | Answer |
|---|---|---|---|
| PrivatBank | `?wc-api=dextora_inst_privatbank` | SHA1 signature (§7.1), `storeId` equals setting | HTTP 200 (answer format UNVERIFIED; confirm with bank) |
| monobank | `?wc-api=dextora_inst_monobank` | HMAC-SHA256 over the raw body from the `signature` header | HTTP 200 |

Common handler rules (same as WayForPay §8): raw body, size limit, JSON only, `hash_equals`, order lookup by stored bank order id, amount check where the callback has an amount, order lock, idempotency, final states never move back, rate limit on invalid signatures. After a callback, the module calls `state` to confirm the status (defence in depth, both providers have a state call).

## 9. Data stored

| Where | Key | What |
|---|---|---|
| Order meta | `_dextora_inst_provider`, `_dextora_inst_parts` | provider, parts |
| Order meta | `_dextora_inst_bank_order_id` | PrivatBank `orderId` / monobank `order_id` |
| Order meta | `_dextora_inst_state`, `_dextora_inst_sub_state` | last state |
| Order meta | `_dextora_inst_history` | last 20 events |
| Order meta | `_dextora_inst_return_ids` | monobank `store_return_id` list |
| Secrets | `dextora_ua_installments_secrets` | per provider |

## 10. External services disclosure (readme.txt)

- PrivatBank: order id, amount, parts, product names, counts and prices, return and callback URLs, optional phone; on create, confirm, cancel, refund, state.
- monobank: order id, client phone, amount, invoice number and date, product names, counts and sums, callback URL; on create, state, confirm, reject, return.
- A-Bank: when added.
Links to each bank's terms and privacy policy: owner confirms the URLs.

## 11. Security notes

- No card data on the site: the shopper confirms in the bank app or page.
- SHA1 and the password-wrapped signature are PrivatBank's scheme; keep the password server-side.
- Confirm and reject are money-relevant admin actions: capability `edit_shop_orders` + nonce + confirm dialog + audit note with user id.
- Polling jobs use the HTTP client with timeouts; no unbounded retries.
- Threat model (G0) covers: forged callback, replay, confirm by a low-privilege user, poll storms, phone enumeration via `client/validate` (call it only during checkout for the current phone, rate limited).

## 12. Edge cases

- Order amount outside provider limits → gateway hidden; widget hidden.
- Cart with excluded products → gateway hidden; message in the widget.
- Order total in other currency than UAH → gateway hidden.
- Hold not confirmed in time (PrivatBank 14 days, monobank `CONFIRM_TIME_EXPIRED`) → reminders to the admin at day 7 and day 12 (proposal); final state → Failed.
- Partial refund: PrivatBank `decline` with amount; monobank `return` with `sum` and a new `store_return_id`.
- Shopper closes the bank page → poll finds the final state.
- The shopper changes the phone after create → a new bank order is needed (new attempt id).

## 13. Test plan

- Unit: signature builders with vectors from the bank docs; `products_string`; kopiyky conversion; status maps; monthly amount; eligibility rules.
- Integration: callback fixtures (valid, bad signature, replay, unknown order, out-of-order); poll scheduler; confirm and reject flows.
- E2E: classic and block checkout per provider in sandbox (PrivatBank test store, monobank sandbox phone endings); product widget on classic and block themes; accessibility of the parts selector (axe).
- Security: negative tests for callbacks and admin actions (SECURITY.md G1/G2).

## 14. Open questions for the owner

1. Merchant agreements and test credentials with PrivatBank, monobank, A-Bank (who contacts the banks?).
2. PrivatBank programmes and limits (II, PP, others?) for our use case.
3. Widget wording and logos: need bank approval?
4. Permission to use bank logos in a public plugin.
5. Default confirm mode for held orders: manual, or automatic on "Completed"?
6. Ship v1 without A-Bank if the bank gives no API?

## 15. Sources

S1, S7, S45, S50–S56 in [../SOURCES.md](../SOURCES.md).

## 16. Open TODO(spec) items that block code

Source: threat model [../threat-models/ua-installments.md §10](../threat-models/ua-installments.md#10-open-items-todospec-that-block-code). Code of the affected part waits until the item is closed with a source in [../SOURCES.md](../SOURCES.md).

| Id | TODO(spec) | Blocks |
|---|---|---|
| I-1 | PrivatBank: callback answer (status code, body) and retry policy. Not in [S51]. | Callback handler |
| I-2 | monobank: callback answer and retry policy; whether `SUCCESS/ACTIVE` sends a callback (the page contradicts itself [S52]). | Callback handler, poll plan |
| I-3 | Signature test vectors. PrivatBank examples show empty request signatures and 32-hex response signatures that do not match base64 SHA-1 [S51]. Get one real pair per call from each bank or sandbox. | Signature builders |
| I-4 | monobank `total_sum` and product `sum` format (units, decimals) and the minimum (page ≥ 2 vs Swagger ≥ 1 [S52][S53]). | Create request |
| I-5 | monobank `/api/v2/client/validate`: terms of use and limits; owner decides whether to call it. | Phone check at checkout |
| I-6 | Widget and checkout wording approved by the owner and each bank (§14 question 3). | Widget |
| I-7 | Permission to ship bank logos and names in a public GPL plugin (§14 question 4). | Widget, gateway titles |
| I-8 | Default confirm mode: manual or on "Completed" (§14 question 5). Threat model default: manual. | Hold confirm flow |
| I-9 | monobank `return`: is a repeat with the same `store_return_id` safe; partial return rules. | Refund retry |
| I-10 | A-Bank: all 10 items of §7.3. No A-Bank code until version 2 of the threat model is approved. | All A-Bank code |
| I-11 | PrivatBank programmes and limits (II, PP, others) and confirmation that the Google Doc [S51] is the bank's current spec [S50]. | Settings limits |
| I-12 | Merchant agreements and private test credentials for both banks (§14 question 1). | E2E tests |

Spec changes that the threat model proposes (apply after owner approval of G0):

- Store the amount sent to the bank (minor units) and the mode (test or live) on the order.
- Treat a callback only as a trigger. The `state` call (PrivatBank with `showAmount=true`) decides the status, because the PrivatBank callback signature does not cover the amount and the monobank callback has no amount [S51][S52].
- Do not store the PrivatBank callback fields `iban` and `info{}`.
- No standalone `client/validate` endpoint; no PrivatBank `sendPhone` push in v1.

