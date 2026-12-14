# Module: DEXTORA PRRO for Checkbox and Vchasno.Kasa (`dextora-prro`)

| Item | Value |
|---|---|
| Module id | `prro` |
| Proposed slug / name | `dextora-prro` / DEXTORA PRRO for Checkbox and Vchasno.Kasa (owner confirms) |
| Requires Plugins | `dextora`, `woocommerce` |
| Core API | `1.x` minimum |
| Roadmap phase | 8 (ADR 0008) |
| Supports DEXTORA service | Payment integration: https://dextora.agency/en/services/integrations/payment-integration/ ; ERP and accounting integration: https://dextora.agency/en/services/integrations/erp-accounting-integration/ |
| Threat model (G0) | `docs/modules/prro-threat-model.md` (to write before code) |
| Status | Draft |

Source ids `[Sx]` point to [../SOURCES.md](../SOURCES.md).

## 1. Purpose

Ukrainian online shops that take card or cash payments must issue fiscal receipts through a software cash register (PRRO). The leading free plugins keep UKTZED codes and other fiscal essentials in paid versions [S110a]. The module issues receipts through Checkbox or Vchasno.Kasa, with all fiscal fields free. The module does not become PRRO software itself: the provider signs and sends receipts to the tax service (state PRRO direct is skipped, MODULES-REGISTRY.md).

## 2. Scope v1

| Feature | Checkbox | Vchasno.Kasa |
|---|---|---|
| Provider connection and test mode | yes | yes (test PRRO) |
| Shift open (auto on first receipt or by schedule) and close (schedule or button) | yes | yes (tasks 0 and 11) |
| Sell receipt on order event (configurable: payment complete, status) | yes | yes (task 1) |
| Return receipt on refund | yes (`is_return` goods) | yes (task 2) |
| Payment type mapping per WooCommerce gateway (cash / cashless; card details where available) | yes | yes |
| Tax codes per product / category / default | from `GET /api/v1/tax` | `taxgrp` from the cabinet |
| UKTZED code per product (free) | `uktzed` | `code2` |
| Excise marks per order line (for excise goods) | `excise_barcodes` | `code_a` |
| Receipt delivery to the buyer (e-mail; SMS/Viber where the provider enables it) | yes | via `userinfo` (UNVERIFIED detail) |
| Receipt link and fiscal number in the order, e-mails and My Account | `tax_url`, `fiscal_code` | fiscal number from the result |
| Retry queue and status polling | yes | yes (`type: 0` with the same `tag`) |

### 2.1 Not in v1

- Cash in / cash out and X-reports from WordPress (do them in the provider app).
- Offline mode handling beyond the provider's own (Checkbox has its own offline mode up to 36 h [S130]).
- Other PRRO providers.

## 3. Settings

| Id | Type | Notes |
|---|---|---|
| `provider` | select: Checkbox / Vchasno.Kasa | |
| `cb_license_key` | secret | `X-License-Key` (cash register) |
| `cb_login`, `cb_password` or `cb_pin` | text, secret | Cashier sign-in (login/password or PIN with license key) [S130] |
| `vk_proxy_token` | secret | `X-AP-DM-PROXY-TOKEN` from the cabinet page "Адміністрування DM" [S131] |
| `vk_device` | text | Device name in Device Manager |
| `trigger` | select: payment complete / status X | When to issue the sell receipt |
| `gateway_map` | table: gateway → payment type | e.g. COD → cash, card gateways → cashless |
| `tax_default`, `tax_by_category` | select (loaded from provider) | |
| `uktzed_default` | text | Also per product and per category |
| `shift_mode` | select: auto-open on first receipt / scheduled open | |
| `shift_close_time` | time (Kyiv) | Scheduled close (Z-report) |
| `send_receipt_email` | toggle | |
| `test_mode` | toggle | Checkbox test cashier on the same host; Vchasno test PRRO |

## 4. Front behaviour

### 4.1 Classic checkout
No fields. Receipts are created after the order event.

### 4.2 Block checkout
No fields (same reason).

### 4.3 Other front parts
Thank-you page, e-mails and My Account show "Fiscal receipt" with the link (Checkbox `tax_url` or the module's receipt view) once it is DONE.

## 5. Admin behaviour

- Product and variation fields: UKTZED code, tax code override, "excise goods" flag.
- Order box: receipt status, fiscal number, link, "Create receipt", "Create return receipt", error text with the request id.
- Module screen: connection test, shift status with "Open shift" / "Close shift", queue of pending and failed receipts.

## 6. Order flow and statuses

```mermaid
sequenceDiagram
    participant W as WooCommerce
    participant M as Module queue
    participant P as Provider (Checkbox / Vchasno)
    W->>M: order paid (trigger)
    M->>P: ensure shift opened
    M->>P: sell receipt (idempotent id / tag)
    P-->>M: accepted (status CREATED)
    M->>P: poll status
    P-->>M: DONE + fiscal code (or ERROR)
    M->>W: order note + meta + e-mail
```

| Provider result | Module action |
|---|---|
| Checkbox `DONE` | Store `fiscal_code`, `fiscal_date`, `tax_url`; note |
| Checkbox `ERROR` | Admin warning; retry only after a fix (no automatic duplicate) |
| Checkbox `CANCELLATION`/`CANCELLED` | Note |
| Vchasno `res` = 0 | Store fiscal data; note |
| Vchasno `res` ≠ 0 (HTTP 200) | Admin warning with the code (e.g. 1151 UKTZED, 1091 device not found) [S131] |

Idempotency: Checkbox receipt `id` (UUID made by the module and stored before the call) [S130]; Vchasno `tag` and `type: 0` to read the result of an earlier task [S131]. A retry never creates a second receipt for the same order event.

## 7. External API

### 7.1 Checkbox [S130]

- Base `https://api.checkbox.ua` (one address for test and fiscal work; test registers have fiscal numbers like `TEST…`; `api.checkbox.in.ua` is legacy).
- Auth: `POST /api/v1/cashier/signin` `{login, password}` or `POST /api/v1/cashier/signinPinCode` `{pin_code}` with `X-License-Key` → `{type, token_type, access_token}`; then `Authorization: Bearer`. `POST /api/v1/cashier/signout`, `GET /api/v1/cashier/shift`.
- Headers: `X-Client-Name`, `X-Client-Version` (send `DEXTORA PRRO` and the version); `X-License-Key` on `POST /api/v1/shifts`, `GET /api/v1/tax`, PIN sign-in.
- Shifts: `POST /api/v1/shifts` (open), `GET /api/v1/shifts/{id}` (status `CREATED`, `OPENING`, `OPENED`, `CLOSING`, `CLOSED`), `POST /api/v1/shifts/close`.
- Sell: `POST /api/v1/receipts/sell` with `id` (UUID), `goods[]` (`good{code, name, price (kopiyky per 1000 units), tax[], uktzed, excise_barcodes[]}`, `quantity` (1 pc = 1000), `is_return`, `discounts[]`), `payments[]` (`CASH` or `CASHLESS` with `value` in kopiyky and card fields), `delivery{emails[], phone}`, `discounts[]`, `order_id`.
- Status: `GET /api/v1/receipts/{id}` → `status`, `fiscal_code`, `fiscal_date`, `tax_url`, `is_sent_dps`, `total_sum`. Outputs: `/html`, `/pdf`, `/text`, `/png`, `/qrcode`.
- Taxes: `GET /api/v1/tax` → `{code, label, symbol, rate, extra_rate, included, no_vat, type}`. Tax codes are per organisation: read them, never hard-code.

### 7.2 Vchasno.Kasa [S131]

- There is no direct cloud receipt REST API. The API runs through the local Device Manager (DM), port 3939. For a web shop the module uses the cloud proxy: `POST https://kasa.vchasno.ua/ws/ap/dm-proxy`, headers `Content-Type: application/json`, `X-AP-DM-PROXY-TOKEN`; body `{method, url: "/dm/execute", body: {…DM JSON…}}`. DM must be online.
- DM JSON: `{source: "API", device, tag, type: 1, fiscal: {task, receipt}}`. Tasks: 0 open shift, 1 sell, 2 return, 10 X-report, 11 Z-report, 18 status, 22/23 get receipt.
- Receipt rows: `code`, `code1` (barcode), `code2` (UKTZED), `code_a` (excise mark), `name` (≤ 200), `cnt`, `price` (UAH with 2 decimals, not kopiyky), `cost`, `taxgrp`. Payments `pays[]` with `type` (0 cash and 2 card in examples; full list UNVERIFIED), `sum`.
- Errors come as HTTP 200 with a `res` code.
- Request from Vchasno: full `pays.type` list, proxy rate limits, whether DM must run on a shop-controlled computer for cloud use (operational need for merchants).

### 7.3 UKTZED rule

Law No. 265/95-ВР, art. 3 item 11 requires the UKTZED subcategory code on receipts for excise goods; MinFin Order No. 13 of 21.01.2016 lists it as a required receipt detail "where the law requires it" [S132]. The module makes the field available for all goods and required for products flagged "excise". The exact current law text is UNVERIFIED (official sites blocked automated reading); check before publishing user docs.

## 8. Callbacks and webhooks

Checkbox `callback_url` exists on the sell request [S130]; v1 uses polling only (simpler, no public endpoint). Vchasno: none.

## 9. Data stored

| Where | Key | What | Personal data |
|---|---|---|---|
| Order meta | `_dextora_prro_receipt_id`, `_dextora_prro_fiscal_code`, `_dextora_prro_fiscal_date`, `_dextora_prro_url`, `_dextora_prro_status` | sell receipt | no |
| Order meta | `_dextora_prro_return_*` | return receipts (list) | no |
| Product meta | `_dextora_prro_uktzed`, `_dextora_prro_tax`, `_dextora_prro_excise` | fiscal data | no |
| Secrets | `dextora_prro_secrets` | license key, cashier password or PIN, token, Vchasno proxy token | n/a |
| Transient | cashier access token | until expiry | n/a |

## 10. External services disclosure (readme.txt)

- Checkbox: order lines (names, codes, prices, quantities, taxes), payment types and card details from the gateway (masked), buyer e-mail or phone for receipt delivery when enabled; on each receipt, shift and status call.
- Vchasno.Kasa: the same data set through the cloud proxy.

## 11. Security notes

- Cashier credentials can issue fiscal documents: G4 applies (encrypted, wp-config override, masked).
- Never retry a sell request with a new id after an unknown result: poll by the stored id or tag first (duplicate receipts are a tax problem).
- Admin actions (create receipt, close shift) need `manage_woocommerce` + nonce + confirmation.

## 12. Edge cases

- Shift not open and auto-open fails (KEP problem) → queue holds receipts; admin warning.
- Order total with discounts and fees → per-line distribution must match the provider's sum rules; validate with `POST /api/v1/receipts/validate` (Checkbox) before sending [S130].
- Partial refund → return receipt only for the refunded lines and amounts.
- Order paid twice → one sell receipt per payment event, with admin warning.
- Gift cards or store credit → mapping is an open question.

## 13. Test plan

- Unit: goods and payments builders (kopiyky and ×1000 quantities for Checkbox; UAH decimals for Vchasno), tax mapping, discount distribution.
- Integration: recorded provider responses; idempotent retry; shift state machine.
- E2E: Checkbox test cashier and Vchasno test PRRO (OPEN-QUESTIONS.md D13), classic and block checkout orders → receipts DONE.
- Security: negative tests for admin actions; secrets never in logs.

## 14. Open questions for the owner

1. Test cashiers: Checkbox test license key and cashier; Vchasno test PRRO with a KEP key (D13).
2. Default trigger: payment complete, or status "Completed" (for COD after delivery)?
3. COD receipts: who issues them (carrier or shop)? Affects default mapping.
4. Gift cards and store credit mapping.

## 15. Sources

S110a, S130–S132 in [../SOURCES.md](../SOURCES.md).
