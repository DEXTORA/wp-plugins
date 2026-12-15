---
title: "DEXTORA NBU Pricing for WooCommerce: developer reference"
nav_title: "Developers"
description: "Product data keys, the rate and run tables, the settings route, the NBU API requests and the money rules of the module."
order: 90
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

> [!NOTE]
> This module is planned. The names below come from the specification. The final names come with the module code.

## Hooks and filters

TODO(spec)

## REST route for settings

| Route | Purpose |
|---|---|
| `dextora/v1/modules/ua-nbu-pricing/settings` | The core route that reads and saves the module settings. |

A manual price run needs the capability `manage_woocommerce` and a nonce.

## Data keys

| Where | Key or table | Content |
|---|---|---|
| Product meta | `_dextora_nbu_base_price`, `_dextora_nbu_base_sale_price`, `_dextora_nbu_base_currency`, `_dextora_nbu_margin` | Base product data |
| Table | `{prefix}dextora_nbu_rates` | Date, currency, rate, fetch time |
| Table | `{prefix}dextora_nbu_runs` | Run time, rates used, counts, errors |

The module stores no personal data.

## Price write

The module writes `regular_price` and `sale_price` through the `WC_Product` CRUD API. It does this in batches through Action Scheduler. A batch that runs again gives the same result.

## NBU API requests

The API needs no key. The module adds `&json`, because the default response format is XML.

```text
https://bank.gov.ua/NBUStatService/v1/statdirectory/exchange?date=YYYYMMDD&json
https://bank.gov.ua/NBUStatService/v1/statdirectory/exchange?valcode=EUR&date=YYYYMMDD&json
https://bank.gov.ua/NBU_Exchange/exchange_site?start=YYYYMMDD&end=YYYYMMDD&valcode=usd&sort=exchangedate&order=desc&json
```

- The module always sends `date` as the current date in Kyiv time. Without `date`, the API returns the rate for the next working day after 15:30.
- The module reads `units` and `rate_per_unit` when they are present. It does not assume that a rate is for 1 unit.
- The module does not use the `txt` field for logic.

## Money rules

- Rates and prices are decimal strings with a fixed scale. The module uses BCMath when it is available, else integer minor units.
- The module does not compare floating-point numbers.
- The module checks that the rate is a number and compares it with the last rate before a price run.
