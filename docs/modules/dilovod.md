# Module: DEXTORA Sync for Dilovod (`dextora-dilovod`)

| Item | Value |
|---|---|
| Module id | `dilovod` |
| Slug / name (ADR 0010) | `dextora-dilovod` / DEXTORA Sync for Dilovod |
| Requires Plugins | `dextora`, `woocommerce` |
| Markets | `ua` (provider-named slug, ADR 0010) |
| Core API | `1.x` minimum |
| Roadmap phase | 9 (ADR 0008) |
| Supports DEXTORA service | ERP and accounting integration: https://dextora.agency/en/services/integrations/erp-accounting-integration/ |
| Threat model (G0) | `docs/modules/dilovod-threat-model.md` (to write before code) |
| Status | Draft |

Source ids `[Sx]` point to [../SOURCES.md](../SOURCES.md).

## 1. Purpose

Dilovod is a Ukrainian cloud accounting service with a public API [S123]. Shops want products, stock and prices from Dilovod on the site, and site orders in Dilovod. No plugin exists on wordpress.org; the known integration is paid and off wordpress.org [S110b]. The module gives this sync for free.

## 2. Scope v1

| Direction | Data | Mode |
|---|---|---|
| Dilovod → WooCommerce | Products (name, SKU/code, unit), prices (price type chosen by the admin), stock (warehouses chosen by the admin) | Scheduled + manual; Dilovod webhooks as triggers for user changes |
| WooCommerce → Dilovod | Orders as `documents.saleOrder` (buyer, lines, delivery, payment), buyers as `catalogs.persons` | On order event (configurable) |
| Mapping | WooCommerce SKU ↔ Dilovod good id; categories optional | Admin mapping screen with auto-match by code |

### 2.1 Not in v1

- Invoices, sale documents (`documents.saleInvoice`) and payments in Dilovod (v1.1 candidate).
- Creating new WooCommerce products from Dilovod with images and descriptions (v1 updates existing mapped products and can create simple drafts; owner decides).
- Multi-currency price types.

## 3. Settings

| Id | Type | Notes |
|---|---|---|
| `api_url` | url | Default `https://api.dilovod.ua` (or the shop's own Dilovod VPS) [S123] |
| `api_key` | secret | From Сервіс → Підключення до API Dilovod → new node; the admin must grant the node role rights [S123] |
| `price_type` | select (loaded) | Which Dilovod price list to use |
| `warehouses` | multiselect (loaded) | Sum of stock |
| `order_trigger` | select: on create / on paid / on status | |
| `order_firm`, `order_storage`, `order_manager` | select (loaded) | Defaults for `documents.saleOrder` |
| `sync_schedule` | select: hourly / every 6 h / daily | |
| `create_missing_products` | toggle | off |

## 4. Front behaviour

### 4.1 Classic checkout
None.
### 4.2 Block checkout
None.
### 4.3 Other front parts
Stock and prices on the site follow the sync.

## 5. Admin behaviour

- Mapping screen: table of WooCommerce products and Dilovod goods, auto-match by code, manual match, unmatched list.
- Order box: Dilovod document id and link, sync status, "Send again".
- Module screen: connection test (`listMetadata`), last sync report, queue.

## 6. Order flow and statuses

```mermaid
sequenceDiagram
    participant W as WooCommerce
    participant Q as Module queue (single worker)
    participant D as Dilovod API
    W->>Q: order event
    Q->>D: find or create buyer (catalogs.persons)
    Q->>D: saleOrderCreate / saveObject documents.saleOrder
    D-->>Q: document id
    Q->>W: order meta + note
```

Status back-sync from Dilovod is not in v1 (Dilovod webhooks fire only on user changes [S123]; a v1.1 candidate with polling).

## 7. External API [S123]

- Transport: `POST https://api.dilovod.ua`, `Content-Type: application/x-www-form-urlencoded`, form field `packet` = JSON `{version, key, action, params}`, UTF-8.
- Actions: `getObject`, `saveObject`, `setDelMark`, `request`, `listMetadata`, `getMetadata`, `call` (for example `saleOrderCreate`).
- Object ids (examples from the docs): `catalogs.goods`, `catalogs.persons`, `catalogs.units`, `documents.saleOrder`, `documents.saleOrder.tpGoods`, `documents.saleInvoice`, `informationRegisters.goodsPrices`, `informationRegisters.currencyRates`. The full list and fields come from `listMetadata` / `getMetadata` at run time; the module does not assume field names that it has not read from the metadata.
- Limits: no parallel calls ("звернення в декілька потоків заборонене"); no numeric rate limit published; the docs recommend a client queue. The module uses one worker with a database lock.
- Webhooks: per node, URL + object list; Dilovod sends a GET with a `packet` JSON (for example `{"action": "objectChanged", "params": {"objectName": "documents.saleOrder", "id": "…"}}`). Changes made through the API do not fire webhooks.
- Tariffs: API access is listed from the "ПРОФІ +" plan and higher; trial 7 days [S123].
- Request from Dilovod: error format specification, a test database, rate numbers.

## 8. Callbacks and webhooks

| Source | URL | Check | Use |
|---|---|---|---|
| Dilovod GET webhook | `?wc-api=dextora_dilovod&t=<secret>` | secret path token (the webhook has no documented signature, UNVERIFIED); `packet` JSON size limit | Trigger only: the module re-reads the object with `getObject` before it changes anything |

## 9. Data stored

| Where | Key / table | What | Personal data |
|---|---|---|---|
| Product meta | `_dextora_dilovod_id` | mapped good id | no |
| Order meta | `_dextora_dilovod_doc_id`, `_dextora_dilovod_status` | sale order id, sync status | no |
| User/customer meta | `_dextora_dilovod_person_id` | mapped buyer | no (id only) |
| Table | `{prefix}dextora_dilovod_queue` | jobs and results | buyer data in payload until sent, then removed |
| Secrets | `dextora_dilovod_secrets` | API key, webhook secret | n/a |

## 10. External services disclosure (readme.txt)

Dilovod: buyer name, phone, e-mail, address, order lines and totals when an order is sent; product, price and stock reads on schedule.

## 11. Security notes

- The API key can write accounting data: G4 applies. Recommend a dedicated Dilovod node with minimal role rights (docs say access is closed by default [S123]).
- Webhook is a trigger only (§8).
- Stock and price writes are bulk changes: safety limit (stop when more than N % of products would change in one run, admin confirms).

## 12. Edge cases

- Product without a code in Dilovod → unmatched list.
- Variable products → variations map to goods by code.
- Dilovod down or plan without API → queue holds jobs; diagnostics warning.
- Order edited after sending → note "Dilovod document may be outdated"; "Send again" updates with `saveObject`.

## 13. Test plan

- Unit: packet builder, metadata-driven field mapping, queue lock.
- Integration: recorded responses (trial account), webhook trigger, safety limit.
- E2E: classic and block checkout order → Dilovod sale order (trial account).
- Security: forged webhook cannot change data; key never in logs.

## 14. Open questions for the owner

1. Test account on a plan with API (OPEN-QUESTIONS.md D14).
2. Create new WooCommerce products from Dilovod in v1, or update mapped products only?
3. Send sale invoices and payments in v1.1?

## 15. Sources

S110b, S123 in [../SOURCES.md](../SOURCES.md).
