# Module: DEXTORA CRM Bridge for Ukraine (`dextora-ua-crm-bridge`)

| Item | Value |
|---|---|
| Module id | `ua-crm-bridge` |
| Slug / name (ADR 0010) | `dextora-ua-crm-bridge` / DEXTORA CRM Bridge for Ukraine |
| Requires Plugins | `dextora` (WooCommerce optional: order sync needs it; form leads do not) |
| Markets | `ua` |
| Core API | `1.x` minimum |
| Roadmap phase | 7 (ADR 0008) |
| Supports DEXTORA service | CRM integration: https://dextora.agency/en/services/integrations/crm-integration/ ; Lead routing: https://dextora.agency/en/services/performance-marketing/lead-routing/ |
| Threat model (G0) | `docs/modules/ua-crm-bridge-threat-model.md` (to write before code) |
| Status | Draft |

Source ids `[Sx]` point to [../SOURCES.md](../SOURCES.md).

## 1. Purpose

Ukrainian shops and service companies keep orders and leads in KeyCRM, SalesDrive or LP-CRM, and track calls with Binotel or Ringostat. SalesDrive, LP-CRM, Binotel and Ringostat have no wordpress.org plugin; KeyCRM plugins have 0–10 installs; the market uses paid no-code connectors [S110a][S110b]. The module sends WooCommerce orders and website form leads to these services, with UTM and analytics client ids, and brings order statuses back.

## 2. Scope v1

| Feature | KeyCRM | SalesDrive | LP-CRM | Ringostat | Binotel |
|---|---|---|---|---|---|
| WooCommerce order → CRM order | yes | yes | yes | — | — |
| Form lead → CRM lead/order | yes (pipeline card) | yes (order/lead) | yes (order) | callback request | callback request (UNVERIFIED method set) |
| Status back-sync to WooCommerce | webhook (automation trigger) + polling | webhook | polling | — | — |
| UTM + GA client id | yes | yes | yes (UTM) | yes | — |
| Stock back-sync | KeyCRM stock webhook (optional) | — | — | — | — |

Forms supported: Contact Form 7, WPForms, Gravity Forms, Elementor Forms, WooCommerce (order). Each through its "after submit" hook. Field mapping per form.

### 2.1 Not in v1

- Product catalog sync to CRMs (except the optional KeyCRM stock webhook).
- Call records or call statistics in WordPress.
- Other CRMs (adapter interface allows later additions).

## 3. Settings

| Id | Type | Notes |
|---|---|---|
| `targets` | multiselect | Active connectors |
| `keycrm_key` | secret | Bearer API key [S140] |
| `keycrm_source_id`, `keycrm_pipeline_id` | select (loaded) | `GET /order/source`, `GET /pipelines` |
| `salesdrive_account`, `salesdrive_key` | text, secret | `https://{account}.salesdrive.me`, `X-Api-Key` [S141] |
| `lpcrm_cabinet`, `lpcrm_key_in`, `lpcrm_key_out` | text, secret, secret | Inbound key adds orders; outbound key reads [S142] |
| `lpcrm_product_map` | table | WooCommerce product → LP-CRM `product_id` (required by LP-CRM) |
| `ringostat_key`, `ringostat_project`, `ringostat_extension` | secret, text, text | `Auth-key`, `projectId` [S143] |
| `binotel_key`, `binotel_secret`, `binotel_internal_number` | secret, secret, text | From Binotel support [S144] |
| `status_map` | table per CRM | CRM status → WooCommerce status or note |
| `form_map` | per form | form field → CRM field; target; pipeline |
| `order_trigger` | select: on create / on paid | |

## 4. Front behaviour

### 4.1 Classic checkout
No fields. Hidden capture of UTM parameters and the GA client id (`_ga` cookie) into the order meta at checkout (first-party cookie set by the module only after the site's consent banner allows it, see §11).

### 4.2 Block checkout
Same capture through the Store API order meta (UNVERIFIED extension point; choose at implementation, record in an ADR).

### 4.3 Other front parts
Form submit hooks run on the server. Ringostat front hook `window.ringostatAPI.sendFormDataToRingostat()` is an option when the site already loads the Ringostat script [S143]; the module never loads remote scripts itself.

## 5. Admin behaviour

- Order box: CRM, CRM order id, link, sync status, "Send again".
- Module screen: connection tests, queue (pending, failed, retried), mapping editors, last webhooks.

## 6. Order flow and statuses

```mermaid
sequenceDiagram
    participant W as WooCommerce / form
    participant Q as Queue (per target, throttled)
    participant C as CRM
    W->>Q: order or lead event
    Q->>C: create (idempotency key)
    C-->>Q: CRM id
    C-->>W: status webhook (SalesDrive, KeyCRM) or poll (LP-CRM)
    W->>W: map status → order status / note
```

Idempotency keys: KeyCRM `source_uuid` (filterable on `GET /order`) [S140]; SalesDrive `externalId` (update by external id exists) [S141]; LP-CRM has no client key: it rejects duplicates with 409 `duplicate_order` (same phone + product while the old order is "New") [S142]. The module stores the CRM id before it marks a job done and checks by key before a retry.

Throttle per target: KeyCRM 20 requests/min per key [S140]; SalesDrive order list 10/min, 100/h, 1000/day (create limit not published; limit errors come as HTTP 400 "API limit reached" per third-party code, UNVERIFIED) [S141]; LP-CRM writes 3/s, reads 1/s [S142].

## 7. External API

### 7.1 KeyCRM [S140]

- Base `https://openapi.keycrm.app/v1`, `Authorization: Bearer <key>`, 20 requests/min per key, times in UTC, `limit` max 50.
- `POST /order`: required `source_id`, `buyer{full_name, email, phone}`; optional `source_uuid`, `buyer_comment`, `manager_comment`, `discount_amount`, `shipping_price`, `ordered_at`, `shipping{…, recipient_full_name, recipient_phone, warehouse_ref}`, `marketing{utm_source, utm_medium, utm_campaign, utm_term, utm_content}`, `products[]{sku, price, quantity, name, …}`, `payments[]{payment_method_id, amount, status}`, `custom_fields[]{uuid, value}`.
- `GET /order` with `filter[source_uuid]`, `filter[updated_between]`, `include=…`; `PUT /order/{id}`; `GET /order/status`.
- Leads: `POST /pipelines/cards` (`title`, `source_id`, `pipeline_id`, `contact{full_name, email, phone}`, flat `utm_*`, `custom_fields[]`); returns 400 "Leads are not enabled" when the module is off in KeyCRM.
- Webhooks: stock webhook (POST array `[{offer_id, sku, in_stock, in_reserve}]`) and order-status automation "Send Webhook" [S140]. The automation payload format is UNVERIFIED: capture it with a test account before coding.

### 7.2 SalesDrive [S141]

- Base `https://{account}.salesdrive.me`, header `X-Api-Key` (per-key rights).
- `POST /api/orders` (legacy `/handler/` still works): contact `fName`, `lName`, `mName`, `phone`, `email`; `products[]{id, name, costPerItem, amount, discount, sku}`; `payment_method`, `shipping_method`, `shipping_address`, `comment`, `externalId`, `sajt`; carrier blocks (`novaposhta{…}`, `ukrposhta{…}`, `meest{…}`, `rozetka_delivery{…}`); `utmSource`, `utmMedium`, `utmCampaign`, `utmContent`, `utmTerm`, `utmPage`, `gaClientId`. Custom fields are account-specific (the spec points to the cabinet).
- `PUT /api/orders/by-external-id/{externalId}`; `GET /api/statuses`, `/api/payment-methods`, `/api/shipping-methods`.
- Webhook: POST JSON `{info{webhookType: "order", webhookEvent: new_order | status_change | …, account}, data{id, externalId, statusId, …}}`.

### 7.3 LP-CRM [S142]

- `POST https://{cabinet}.lp-crm.biz/api/v2/<method>`, JSON body (max 1 MB), `Authorization: Bearer <key>` (query `?key=` refused).
- `addNewOrder` (success HTTP 201): required `phone`, `site`; optional `bayer_name`, `email`, `country`, `ip`, `products[]{product_id, price, count}`, `delivery`, `delivery_adress`, `payment`, `comment`, `utm_*`, `additional_1..4`.
- Reads: `getStatuses`, `getOrdersIdByStatus`, `getOrdersByID` (≤ 100 ids).
- Errors: 401, 403 `ip_blocked`, 409 `duplicate_order`, 422, 429 `rate_limited`. No webhooks: status sync by polling.
- The legacy API used PHP `serialize()` for products: the module uses only API v2 (no `serialize`, SECURITY.md §9).

### 7.4 Ringostat [S143]

- Header `Auth-key` (Settings → Integrations → Ringostat API); call from the server only.
- Extended callback: `POST https://api.ringostat.net/a/v2`, JSON-RPC `{"jsonrpc": "2.0", "id": N, "method": "Api\\V2\\Callback.external", "params": {callee_type, caller_type, caller, callee, direction, manager_dst, projectId, clientIp, utmSource, utmMedium, utmCampaign, utmTerm, utmContent, clientId, clientUserAgent}}`.
- Simple callback: `POST https://api.ringostat.net/callback/outward_call` (form: `extension`, `destination`).
- No server-side "create form lead" API is documented; rate limits UNVERIFIED.

### 7.5 Binotel [S144]

Official docs did not answer during research; facts come from Binotel's own sample code mirrored in a third-party repository (3P).

- `POST https://api.binotel.com/api/4.0/<section>/<method>.json`, JSON body with `key` and `secret`; response `status: success | error`.
- Callback method: `calls/internal-number-to-external-number` (`internalNumber`, `externalNumber`) → `generalCallID` (3P).
- No lead/form ingest method found for the "Get Call" widget (UNVERIFIED).
- Request from Binotel: current API 4.0 docs, rate limits, a form/lead method, push payload schemas, test credentials. Binotel stays out of 1.0 until the docs are confirmed.

## 8. Callbacks and webhooks

| Source | URL | Check |
|---|---|---|
| SalesDrive webhook | `?wc-api=dextora_crm_salesdrive&t=<secret>` | secret path token (no documented signature, UNVERIFIED); `info.account` equals setting; trigger only → re-read order by id |
| KeyCRM automation / stock webhook | `?wc-api=dextora_crm_keycrm&t=<secret>` | secret path token; trigger only → re-read by API |

Webhooks never change an order directly. They enqueue a verified read.

## 9. Data stored

| Where | Key / table | What | Personal data |
|---|---|---|---|
| Order meta | `_dextora_crm_<target>_id`, `_dextora_crm_<target>_status` | CRM ids and status | no |
| Order meta | `_dextora_crm_utm`, `_dextora_crm_ga_cid` | attribution | pseudonymous |
| Table | `{prefix}dextora_crm_queue` | jobs (form leads and orders) until sent, then payload removed; result kept 30 days | yes until sent |
| Secrets | `dextora_ua_crm_bridge_secrets` | API keys, webhook secrets | n/a |

## 10. External services disclosure (readme.txt)

Per target: name, phone, e-mail, address, order lines, comments, UTM parameters, GA client id, IP (LP-CRM `ip`, Ringostat `clientIp`), when an order or form is submitted. Terms and privacy URLs per service: owner confirms.

## 11. Security notes

- Personal data leaves the site to third parties: G4 applies; readme disclosure; site privacy policy text from the module `privacy` manifest.
- Attribution cookies and IP forwarding respect the site's consent state (filter `dextora_crm_tracking_allowed`, default true only when no consent plugin is detected — owner decides).
- Form endpoints are the form plugins' own; the module adds no public endpoint except webhooks.
- Queue payloads hold personal data only until the send succeeds; then the module deletes the payload and keeps the result. Encryption of pending payloads is open question 4.
- Spam: send leads only after the form plugin's own spam check passed.

## 12. Edge cases

- CRM down → queue with back-off; admin warning after N failures.
- LP-CRM product without mapping → order with a comment line listing the items; admin warning.
- Duplicate lead (LP-CRM 409) → mark as duplicate, no retry.
- KeyCRM "Leads are not enabled" → connection test shows the fix.
- Order refunded → status note in CRM where the API allows (`PUT /order/{id}` status).

## 13. Test plan

- Unit: mappers per target, throttle, idempotency logic, status maps.
- Integration: recorded responses; webhook triggers; queue retry rules.
- E2E: CF7 / WPForms form → target (test accounts); classic and block checkout order → CRM.
- Security: forged webhooks change nothing; keys never in logs; no remote scripts loaded.

## 14. Open questions for the owner

1. Test accounts: KeyCRM, SalesDrive, LP-CRM (D11); Ringostat project and Binotel account (D12).
2. Binotel in 1.0 only after official docs arrive?
3. Default attribution behaviour when no consent plugin is present.
4. Queue payload retention and encryption.
5. Which form plugins are a must for v1 (CF7, WPForms, Gravity, Elementor)?

## 15. Sources

S110a, S110b, S140–S144 in [../SOURCES.md](../SOURCES.md).
