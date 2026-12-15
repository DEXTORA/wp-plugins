# Module: DEXTORA Delivery for Ukraine (`dextora-ua-delivery`)

| Item | Value |
|---|---|
| Module id | `ua-delivery` |
| Slug / name (ADR 0010) | `dextora-ua-delivery` / DEXTORA Delivery for Ukraine (slug free on 2026-12-14 [S2]) |
| Requires Plugins | `dextora`, `woocommerce` |
| Markets | `ua` |
| Core API | `1.x` minimum |
| Roadmap phase | 7 (ADR 0015) |
| Supports DEXTORA service | Online stores (order → payment → receipt → waybill → CRM): https://dextora.agency/en/services/online-stores/ ([../handbook/BUSINESS-FIT.md](../handbook/BUSINESS-FIT.md)) |
| Threat model (G0) | [../threat-models/ua-delivery.md](../threat-models/ua-delivery.md) (draft, awaiting owner approval) |
| Status | Draft |

Source ids `[Sx]` point to [../SOURCES.md](../SOURCES.md).

## 1. Purpose

Ukrainian shops ship mostly with Nova Poshta, and also with Rozetka Delivery and Meest. The module gives the shopper a branch, parcel locker or address choice at checkout, and gives the shop manager waybill (TTN) creation, bulk waybills, labels, price calculation, tracking and automatic order statuses. Everything is free.

Prior art (wordpress.org, 2026-12-14) [S110]: popular Nova Poshta plugins keep COD, automatic waybills, price by weight and size, bulk actions or automatic statuses in paid versions or paid platforms. No free plugin with Rozetka Delivery waybill creation was confirmed except one new plugin with about zero installs. The official Meest plugin exists (`meest-for-woocommerce`), tested to WP 6.7.

| Carrier | Public API docs | Webhooks | Price API |
|---|---|---|---|
| Nova Poshta (API 2.0) | Yes [S111] | None found; poll | Yes (`getDocumentPrice`) |
| Rozetka Delivery | Yes, OpenAPI at `rz-delivery.rozetka.ua/api/docs/` [S112] | None in spec | **No** (not in spec) |
| Meest (openAPI v3.0) | Partly: official Postman collection from 2020; current wiki blocks automated reading [S113] | None found | Yes (`/calculate`) |

## 2. Scope v1

| Feature | NP | Rozetka | Meest |
|---|---|---|---|
| Shipping method(s) in WooCommerce zones | branch, parcel locker, address | branch | branch, parcel locker, address |
| City + point selector at checkout (classic + blocks) | yes | yes | yes |
| Local directory sync (cities, points) | daily | daily | daily |
| Shipping price at checkout | API (`getDocumentPrice`) or flat / table | flat / table only | API (`/calculate`) or flat / table |
| Free shipping threshold | yes | yes | yes |
| Waybill (TTN) creation from the order | yes | yes | yes |
| Bulk waybills from the orders list | yes | yes | yes |
| COD (cash on delivery) and NP "payment control" | yes | yes (cost > 0) | yes |
| Labels and waybill print (server proxy) | yes | yes (base64 PDF) | yes |
| Registers (scan sheets) | yes | yes | yes |
| Tracking and automatic order statuses | poll | poll | poll |
| Tracking number in customer e-mails and My Account | yes | yes | yes |

### 2.1 Not in v1

- Ukrposhta, international shipping (Nova Post international API).
- Courier pickup booking (unless trivial in the carrier API; check in G0).
- Returns created by the shop (`/api/track/return`, NP return orders): v1.1 candidate.
- Packing optimisation (box selection).

## 3. Settings

Per carrier section:

| Id | Type | Notes |
|---|---|---|
| `np_api_key` | secret | From the NP business cabinet: Settings → Security → Create key [S111]. Never sent to the browser. |
| `np_sender_ref`, `np_contact_ref`, `np_sender_city_ref`, `np_sender_address_ref` | select (loaded from API on click) | Sender counterparty, contact, city, branch or address. |
| `np_payer_default` | select: Sender / Recipient | `PayerType` |
| `np_payment_method_default` | select: Cash / NonCash | `PaymentMethod` |
| `np_cargo_type_default` | select: Parcel / Cargo / Documents | `CargoType` |
| `np_description_template` | text | `Description` (e.g. "Товари з замовлення {order}") |
| `np_cod_mode` | select: off / money transfer / payment control | `BackwardDeliveryData` vs `AfterpaymentOnGoodsCost` [S111] |
| `rz_auth` | secret group | phone + password login, or a static partner token [S112]; token stored encrypted |
| `rz_sender_city`, `rz_sender_department` | select | |
| `meest_username`, `meest_password` | text, secret | From the Meest manager [S113] |
| `meest_contract_id` | text | `contractID` |
| `meest_sender_branch` | select | |
| `default_weight`, `default_dimensions` | number | Fallback when products have no weight or size |
| `price_mode` (per method) | select: carrier API / flat / table by weight / free over amount | |
| `status_map` | table | carrier status → WooCommerce status or note only (§6) |
| `tracking_poll` | select: off / every 2 h / every 6 h | Polling interval (proposal) |

## 4. Front behaviour

### 4.1 Classic checkout

- Shipping method rates through standard `WC_Shipping_Method` classes, one per carrier and delivery type.
- After the shipping method row: city autocomplete and point selector (search by number, street, type filter "parcel locker"). Data comes from the local directory through a site AJAX endpoint (rate limited, cached), never from the carrier directly in the browser.
- Address delivery: street autocomplete (NP `getStreet` / `searchSettlementStreets` via the local cache or server proxy), house, flat.
- Validation in `woocommerce_after_checkout_validation`. Save to order meta and to the shipping address lines (human-readable) for e-mails and other plugins.

### 4.2 Block checkout

- WooCommerce blocks have no built-in "pick a branch from a carrier list" field. The module adds a checkout inner block next to the shipping options and a Store API extension to receive and validate the selection (UNVERIFIED exact extension points; check the WooCommerce blocks extensibility docs at implementation and record the choice in an ADR).
- The Additional Checkout Fields API cannot hold a dynamic list of thousands of points as a `select` [S7]. It may hold a hidden text field with the point id as a fallback, filled by the inner block.
- Rates: the same shipping method classes; the Store API recalculates rates when the city or point changes.

### 4.3 Parcel locker rules (NP) [S111]

- Only `Parcel` and `Documents`; `Cost` ≤ 29 000 UAH; max 40×60×30 cm and 20 kg; one seat per shipment; dimensions mandatory.
- The module hides lockers when the cart breaks a rule (product dimensions and weight known), and explains why.
- Locker type refs from `getWarehouseTypes` (live data: "Поштомат", "Поштомат ПриватБанку") [S111]. Do not hard-code refs; sync them.

### 4.4 Other front parts

- E-mails and My Account: carrier, waybill number, tracking link to the carrier site, last status.

## 5. Admin behaviour

- Order screen box: carrier, point or address, weight and size (editable), COD, payer, "Create waybill", "Print label", "Delete waybill", "Refresh status".
- Orders list: column "Waybill / status"; bulk actions "Create waybills", "Print labels", "Add to register"; progress through Action Scheduler with a result report.
- Module screen: carrier credentials, sender data, defaults, directory sync status and "Sync now", status map editor.

## 6. Order flow and statuses

```mermaid
stateDiagram-v2
    [*] --> Processing: order paid or COD
    Processing --> WaybillCreated: create TTN (single or bulk)
    WaybillCreated --> InTransit: carrier status (poll)
    InTransit --> AtPoint: arrived at branch / locker
    AtPoint --> Completed: received
    AtPoint --> Returning: refused / storage ended
    Returning --> Returned
```

Nova Poshta status codes (official table) [S111], default mapping proposal:

| Codes | Meaning | Default action |
|---|---|---|
| 1 | created, not handed over | note |
| 2, 3 | deleted / not found | note + admin warning |
| 4, 41, 5, 6, 101 | in transit | note (optional custom status "Shipped") |
| 7, 8 | at branch / in locker | note + optional customer e-mail |
| 9, 10, 11 | received | Completed |
| 102, 103, 111 | refused / failed delivery | note + admin warning |
| 104, 112 | address or date changed | note |
| 105 | storage stopped | note + admin warning |
| 106 | received, return delivery created | Completed + note |
| 12, 15, 107 | packing / international / moved | note |
| 124 | destroyed by an enemy attack | note + admin warning |

Rozetka statuses come from `GET /api/track-status` (codes such as 60025/60030 delivered, 40050 refused, 60040 returned) [S112]. The module syncs the list and uses `status-group` for mapping. Meest tracking codes are UNVERIFIED (2020 collection text is unclear) [S113]; map them after the carrier confirms the list.

Rules: the admin can edit the map. A final WooCommerce status (Completed, Refunded, Cancelled) never moves back automatically. Polling stops at a final carrier status or after 60 days (proposal).

## 7. External API

### 7.1 Nova Poshta API 2.0 [S111]

- Endpoint: `https://api.novaposhta.ua/v2.0/json/`. Body: `{"apiKey", "modelName", "calledMethod", "methodProperties": {}}`.
- The response is HTTP 200 also for logic errors: always check `success`, `errors`, `errorCodes`, `warnings`.
- Rate limits: no numbers in the docs; error codes exist for daily limit, attempt limit and IP brute-force limit. The module uses a local directory and backs off on these codes.
- `getWarehouses` can answer with HTTP 303 to a cached file; follow the redirect only to `novaposhta.ua` hosts. Max 500 per page. UNVERIFIED: the current official portal does not document the 303 answer [S115]; TODO(spec) D-2.

| Purpose | Model.method | Main properties |
|---|---|---|
| Settlements | `Address.searchSettlements` | `CityName`, `Limit`, `Page` → `DeliveryCity` = city ref for waybills |
| Cities | `Address.getCities` | `Ref`, `FindByString`, `Page`, `Limit` |
| Points | `Address.getWarehouses` | `CityRef`, `SettlementRef`, `TypeOfWarehouseRef`, `Page`, `Limit`, `Language` |
| Point types | `Address.getWarehouseTypes` | — |
| Streets | `Address.getStreet` | `CityRef`, `FindByString`, `Page`, `Limit` |
| Price | `InternetDocument.getDocumentPrice` | `CitySender`, `CityRecipient`, `Weight`, `ServiceType`, `Cost`, `CargoType`, `SeatsAmount`; optional `RedeliveryCalculate`, `OptionsSeat` |
| Delivery date | `InternetDocument.getDocumentDeliveryDate` | `ServiceType`, `CitySender`, `CityRecipient`, `DateTime` |
| Create waybill | `InternetDocument.save` | `PayerType`, `PaymentMethod`, `CargoType`, `Weight`, `ServiceType`, `SeatsAmount`, `Description`, `Cost`, `CitySender`, `Sender`, `SenderAddress`, `ContactSender`, `SendersPhone`, `CityRecipient`, `Recipient`, `RecipientAddress`, `ContactRecipient`, `RecipientsPhone`, `DateTime`, `VolumeGeneral` or `OptionsSeat[]`; COD: `BackwardDeliveryData` or `AfterpaymentOnGoodsCost` |
| Create recipient | `Counterparty.save` | `FirstName`, `MiddleName`, `LastName`, `Phone`, `CounterpartyType=PrivatePerson`, `CounterpartyProperty=Recipient` (Ukrainian text only) |
| Delete / update | `InternetDocument.delete` / `update` | `DocumentRefs` |
| List | `InternetDocument.getDocumentList` | date range, `Page` (100 per page) |
| Register | `ScanSheet.insertDocuments` | `DocumentRefs[]`, `Ref` or `Date`; same sender for all documents [S111] |
| Tracking | `TrackingDocument.getStatusDocuments` | `Documents[{DocumentNumber, Phone}]`, max 100 per request |

Recipient approach: v1 uses `Counterparty.save` + contact person (documented, stable). The "string address" variant (`NewAddress=1`) marks `EDRPOU` as required also for private persons in the schema; test with a real key before use (UNVERIFIED) [S111].

Printing: NP print URLs contain the API key in the path (`my.novaposhta.ua/orders/printDocument/…/apiKey/{KEY}`, `printMarking100x100`, `printMarking85x85`, `scanSheet/printScanSheet`) [S111]. UNVERIFIED: the current official portal does not document these URLs [S115]; TODO(spec) D-1. The module never sends these URLs to the browser. A server endpoint (capability `edit_shop_orders` + nonce) fetches the PDF and streams it.

### 7.2 Rozetka Delivery [S112]

- Base: `https://rz-delivery.rozetka.ua`. Auth: `POST /api/auth/login {phone, password}` → `access_token`, `refresh_token`; `Authorization: Bearer`; token active 72 h after the last use; `PUT /api/auth/refresh`; partner static tokens via `/api/partner/static-token`. Prefer a static token (no stored password) when Rozetka issues one to the merchant (open question).
- No auth: `GET /api/city`, `GET /api/department`, `GET /api/track-status`, `GET /api/carrier`, `GET /api/track/status-group`, `GET /api/track/estimated-delivery-date`.
- Create: `POST /api/track` with `type` (`dept-dept` etc.), `places`, `delivery_payer`, `cost` (COD when > 0), `insurance_cost` (> 0), `params{weight, length, width, height}`, `sender{city, first_name, last_name, phone[], department}`, `recipient{…}`; optional `visible_id` (order number), `description`, `carrier`.
- Other: `GET /api/track/status?id[]=`, `GET /api/track/label?id[]=` (base64 PDF), `PATCH`/`DELETE /api/track`, registers `/api/reception/*`.
- Access requires a logistics contract with the carrier (legal entity or ФОП groups II–III) and, for COD, a contract with the payment partner, signed with a qualified e-signature [S114].
- Not in the spec: price calculation, webhooks, rate limits, sandbox.

### 7.3 Meest openAPI v3.0 [S113]

All facts come from the official 2020 Postman collection and the current official plugin code; confirm with Meest before the build.

- Base: `https://api.meest.com/v3.0/openAPI`. Auth: `POST /auth {username, password}` → `token`, `refreshToken`, `expiresIn` (86400 s); header `token`. Limit: 100 requests per minute per user (from the collection).
- Search: `citySearch`, `branchTypes`, `branchSearch`, `branchSearchGeo`, `addressSearch`, `zipCodeSearch/{zip}`.
- Parcel: `POST /parcel` with `payType`, `receiverPay`, `sender`, `receiver` (`service` Branch or Door, `branchID` or `addressID`/`cityId` + `building`), `placesItems[]` (`quantity`, `weight`, `volume`, `insurance`, `length`, `width`, `height`); optional `contractID`, `COD`, `sendingDate`, `notation`. Lockers use `service: "Branch"` with the locker `branchID`.
- Calculate: `POST /calculate`. Registers: `registerBranch`, `registersList/{date}`. Print: `/print/sticker100/{id}`, `/print/declaration/…`. Tracking: `GET /tracking/{trackNumber}`, `parcelInfoTracking/{parcelID}`.

Request from Meest: current v3.0 docs access, test environment, `contractID` per merchant, COD payout rules, current tracking status list, current rate limit, permission for a public plugin.

## 8. Callbacks and webhooks

None. All three carriers: no webhooks found [S111][S112][S113]. Status updates come from polling jobs.

## 9. Data stored

| Where | Key / table | What | Personal data |
|---|---|---|---|
| Table | `{prefix}dextora_ua_delivery_points` | carrier points (id, carrier, city ref, number, type, address, limits, updated) | no |
| Table | `{prefix}dextora_ua_delivery_cities` | carrier cities | no |
| Order meta | `_dextora_dlv_carrier`, `_dextora_dlv_point`, `_dextora_dlv_city` | selection | address: yes |
| Order meta | `_dextora_dlv_waybill`, `_dextora_dlv_waybill_ref` | waybill number and carrier ref | no |
| Order meta | `_dextora_dlv_status`, `_dextora_dlv_history` | last status, last 20 events | no |
| Secrets | `dextora_ua_delivery_secrets` | NP key, Rozetka token, Meest password/token | n/a |

Directory tables are dropped on uninstall. Order meta stays.

## 10. External services disclosure (readme.txt)

- Nova Poshta: recipient name, phone, city, branch or address, parcel data, declared value, COD amount; on price calculation (city refs, weight, value), waybill creation, tracking (waybill number, phone).
- Rozetka Delivery: same data set for `POST /api/track`; directory calls carry no personal data.
- Meest: same data set for `POST /parcel` and `/calculate`.
- Terms and privacy URLs per carrier: owner confirms.

## 11. Security notes

- NP API key in print URLs → server proxy only (§7.1).
- Directory AJAX endpoints are public: rate limit, return only directory fields, no carrier proxying of arbitrary methods.
- Redirect following (NP 303) only to carrier hosts; response size limit.
- Bulk actions are long jobs: capability + nonce at start; jobs re-check that the order still qualifies.
- Personal data in carrier calls is the minimum the API needs.

## 12. Edge cases

- Product without weight or size → module defaults; admin warning on the waybill form.
- Cart exceeds locker limits → lockers hidden.
- City has no points of the chosen carrier → method hidden for that city.
- Directory sync fails → keep the last good copy; diagnostics warning after 48 h.
- NP daily limit reached → queue the rest of a bulk job for the next day; admin notice on the module screen.
- Order edited after the waybill → "Waybill may be outdated" flag; update via `InternetDocument.update` where allowed.
- COD with an online-paid order → COD disabled automatically.
- Recipient name in Latin letters → NP requires Ukrainian text for recipients [S111]: show an error on the waybill form, not at checkout.

## 13. Test plan

- Unit: request builders per carrier, status maps, price modes, locker rules, phone normalisation.
- Integration: directory sync with recorded fixtures (including NP 303 answer), polling scheduler, bulk job with partial failures.
- E2E: classic and block checkout with city and point selection per carrier; waybill creation with a carrier test key (NP has no sandbox in the docs: use a real key with test waybills deleted after the test, owner approval needed).
- Security: negative tests for directory, print proxy and bulk endpoints; NP key never in HTML or JS (scan the rendered pages).

## 14. Open questions for the owner

1. Plugin name and slug (`dextora-ua-delivery`).
2. NP: may CI create and delete real test waybills with a DEXTORA key?
3. Rozetka: who signs the logistics contract for tests; static partner token available?
4. Rozetka: tariff table for price calculation (no API).
5. Meest: request current docs and a test account.
6. Default status map (custom "Shipped" status or notes only?).
7. Courier pickup and returns in v1 or v1.1?

## 15. Sources

S7, S102, S110–S115 in [../SOURCES.md](../SOURCES.md).

## 16. Open TODO(spec) items that block code

Source: threat model [../threat-models/ua-delivery.md §10](../threat-models/ua-delivery.md#10-open-items-todospec-that-block-code). Code of the affected part waits until the item is closed with a source in [../SOURCES.md](../SOURCES.md).

| Id | TODO(spec) | Blocks |
|---|---|---|
| D-1 | Nova Poshta print forms: the current official portal does not document the print-form URLs or whether the API key is in the path [S115]. Confirm the mechanism, the content type and the max documents per print. | NP print proxy |
| D-2 | Nova Poshta: does `getWarehouses` answer with HTTP 303, to which hosts; error codes for daily limit, attempt limit and IP block (not in [S115]). | NP directory sync, back-off rules |
| D-3 | Nova Poshta key scope and rotation: a key with limited rights, or more than one key per account. | Key rotation steps (G4) |
| D-4 | Nova Poshta: which field of `InternetDocument.getDocumentList` carries the shop order number (reconcile after a timeout). | Duplicate-waybill guard (SR-DLV-18) |
| D-5 | Rozetka static token: lifetime, scope, revocation; can a merchant get one without the module storing the password. The same bearer token also reaches billing endpoints [S112]. | Rozetka auth |
| D-6 | Rozetka rate limits, error format and a test environment (not in [S112]). | Back-off rules, e2e tests |
| D-7 | Rozetka: idempotency of `POST /api/track`; list filter by `visible_id`. | SR-DLV-18 for Rozetka |
| D-8 | Meest current v3.0 docs: auth, endpoints, tracking status list, rate limit, print answer type, test account, permission for a public plugin [S113]. | All Meest code |
| D-9 | Block checkout extension points for the point selector and Store API validation (§4.2; ADR first). | Block checkout code |
| D-10 | Owner decision: may CI create and delete real NP test waybills (§14 question 2). | Waybill e2e suite (G2), not code |
| D-11 | Carrier terms and privacy URLs for readme.txt (§10). | Release (G3), not code |

