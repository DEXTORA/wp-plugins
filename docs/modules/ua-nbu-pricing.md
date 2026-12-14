# Module: DEXTORA NBU Pricing for Ukraine (`dextora-ua-nbu-pricing`)

| Item | Value |
|---|---|
| Module id | `ua-nbu-pricing` |
| Slug / name (ADR 0010) | `dextora-ua-nbu-pricing` / DEXTORA NBU Pricing for Ukraine |
| Requires Plugins | `dextora`, `woocommerce` |
| Markets | `ua` |
| Core API | `1.x` minimum |
| Roadmap phase | 10 (ADR 0008) |
| Supports DEXTORA service | Online stores: https://dextora.agency/en/services/online-stores/ |
| Threat model (G0) | `docs/modules/ua-nbu-pricing-threat-model.md` (to write before code) |
| Status | Draft |

Source ids `[Sx]` point to [../SOURCES.md](../SOURCES.md).

## 1. Purpose

Many Ukrainian shops buy goods in USD or EUR and sell in UAH. They update prices by hand when the rate changes. The module stores a base price in USD or EUR per product, takes the official NBU rate, adds a margin and rounding, and writes the UAH price to WooCommerce on a schedule. No plugin on wordpress.org does this for WooCommerce prices [S110a].

## 2. Scope v1

| Feature | Description |
|---|---|
| Base price per product and variation | Fields "Base price" and "Base currency" (USD, EUR; list from settings). Products without a base price keep their normal UAH price. |
| NBU rate | Official rate from the NBU open API [S122]. Scheduled daily fetch plus "Update now". |
| Rate adjustment | Optional fixed rate override or percent added to the NBU rate (shop setting). |
| Margin | Percent per shop, per category, per product (most specific wins). |
| Rounding | Rules: none, to whole hryvnia, to 5 or 10, "psychological" ending (e.g. …99), round up / nearest / down. |
| Write-back | Writes `regular_price` and `sale_price` (when a base sale price exists) in UAH through the `WC_Product` CRUD API, in batches (Action Scheduler). Search, filters, feeds and other plugins see normal UAH prices. |
| History | Table of fetched rates (date, currency, rate) and of each price run (time, rate, products changed, errors). |
| Safety limits | Skip the run when the new rate differs from the last one by more than a threshold (setting, e.g. 10 %) until an admin confirms. |
| Admin columns | Base price, base currency, last recalculation time in the products list. |
| Bulk edit and CSV | Base price and currency in WooCommerce bulk edit and in the WooCommerce product CSV import/export. |

### 2.1 Not in v1

- Multi-currency storefront (showing USD to visitors).
- Commercial bank rates or interbank rates.
- Rates for currencies other than those the NBU publishes.

## 3. Settings

| Id | Type | Default | Notes |
|---|---|---|---|
| `currencies` | multiselect | USD, EUR | Codes from the NBU list |
| `rate_source` | select: NBU / NBU + percent / fixed | NBU | |
| `rate_percent` | number | 0 | Added to the NBU rate |
| `fixed_rates` | map currency → number | — | For `fixed` |
| `margin_default` | number (%) | 0 | |
| `margin_by_category` | table | — | |
| `rounding` | select + parameters | whole hryvnia, nearest | |
| `schedule_time` | time (Kyiv) | 00:15 | Explicit `date` rule, §7.2 |
| `max_rate_jump` | number (%) | 10 | Safety stop |
| `update_sale_prices` | toggle | on | |

## 4. Front behaviour

### 4.1 Classic checkout
No change. Prices are stored in UAH, so the cart and checkout use standard prices.

### 4.2 Block checkout
No change (same reason).

### 4.3 Other front parts
Optional text on the product page: "Price in UAH at the NBU rate of {date}" (off by default).

## 5. Admin behaviour

- Product edit (simple and variation): base price, base sale price, base currency, margin override, "Recalculate now".
- Module screen: current rates, last run report, history table, manual run, safety-stop confirmation.

## 6. Order flow and statuses

None. The module changes product prices only. Existing orders keep their prices.

## 7. External API

NBU open data API [S122]. Key-less. JSON with `&json` (the default format is XML).

| Call | URL |
|---|---|
| All currencies for a date | `https://bank.gov.ua/NBUStatService/v1/statdirectory/exchange?date=YYYYMMDD&json` |
| One currency for a date | `https://bank.gov.ua/NBUStatService/v1/statdirectory/exchange?valcode=EUR&date=YYYYMMDD&json` |
| Date range (history backfill) | `https://bank.gov.ua/NBU_Exchange/exchange_site?start=YYYYMMDD&end=YYYYMMDD&valcode=usd&sort=exchangedate&order=desc&json` |

### 7.1 Response

Fields [S122]: `r030` (numeric ISO code), `txt` (Ukrainian name), `rate`, `cc` (letter code), `exchangedate` (`dd.mm.yyyy`), `special` (added 21.01.2026: `Y` = USD rate set under special conditions, `N` = normal). The range call also returns `enname`, `units`, `rate_per_unit`, `group`, `calcdate`.

Sample (fetched 2026-12-14): `{"r030":978,"txt":"Євро","rate":48.9931,"cc":"EUR","exchangedate":"14.12.2026","special":null}`.

### 7.2 Publication time and date rule

The NBU page says: "До 15:30 – на ПОТОЧНИЙ робочий день. Після 15:30 – на НАСТУПНИЙ робочий день" [S122]. A call without `date` after that time already returns the rate for the next day. Rule: the module always passes an explicit `date` = the current date in Kyiv time. The daily job runs shortly after midnight Kyiv time and also retries during the morning. Weekend records repeat the last working-day rate (`calcdate`).

### 7.3 Robustness

- Use `units` / `rate_per_unit` where present; do not assume 1 unit.
- The NBU announced a change of the anchor currency for rate setting (news headline 03.12.2026, not read in full). Read `cc` and `special`; do not assume a USD anchor.
- Do not parse `txt` for logic.

## 8. Callbacks and webhooks

None.

## 9. Data stored

| Where | Key / table | What |
|---|---|---|
| Product meta | `_dextora_nbu_base_price`, `_dextora_nbu_base_sale_price`, `_dextora_nbu_base_currency`, `_dextora_nbu_margin` | base data |
| Table | `{prefix}dextora_nbu_rates` | date, currency, rate, fetched at |
| Table | `{prefix}dextora_nbu_runs` | run time, rates used, counts, errors |

No personal data.

## 10. External services disclosure (readme.txt)

National Bank of Ukraine open data API: the plugin requests the official exchange rates once a day and on "Update now". It sends no shop data.

## 11. Security notes

- Rate data is untrusted input: numeric check, range check against the last rate, safety stop (§2).
- Price runs are long jobs: capability `manage_woocommerce` + nonce to start; idempotent batches.
- Money: rates and prices as decimal strings with fixed scale (BCMath when available, else integer minor units); no float compare.

## 12. Edge cases

- NBU API down → keep the last rate; diagnostics warning after 48 h; no price change.
- Weekend or holiday → use the rate the NBU set for that date.
- Product with a manual UAH price and no base price → never changed.
- Variable products → per variation; parent price range refreshed after the batch.
- A sale scheduled in WooCommerce → base sale price follows the same dates.
- Another plugin changes the UAH price → the next run overwrites it only for products with a base price (documented).

## 13. Test plan

- Unit: margin precedence, rounding rules, rate jump stop, decimal arithmetic.
- Integration: batch write-back with HPOS on and off (products are not orders, but check caches and lookup tables), variable products, CSV import/export columns.
- Contract: recorded NBU responses; live key-less smoke test in nightly CI.
- E2E: classic and block checkout show the recalculated price.

## 14. Open questions for the owner

1. Default schedule time (after the NBU publication).
2. Show the "Price at the NBU rate" text on the product page by default?
3. Which currencies by default (USD, EUR, PLN)?

## 15. Sources

S110a, S122 in [../SOURCES.md](../SOURCES.md).
