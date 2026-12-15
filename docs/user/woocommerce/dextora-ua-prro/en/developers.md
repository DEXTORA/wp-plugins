---
title: "DEXTORA PRRO for WooCommerce: developer reference"
nav_title: "Developers"
description: "Order and product data keys, the settings route, the requests to Checkbox and Vchasno.Kasa, and the rule that prevents duplicate receipts."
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
| `dextora/v1/modules/ua-prro/settings` | The core route that reads and saves the module settings. |

Manual actions (create a receipt, close a shift) need the capability `manage_woocommerce`, a nonce and a confirmation.

## Data keys

| Where | Key | Content |
|---|---|---|
| Order meta | `_dextora_prro_receipt_id`, `_dextora_prro_fiscal_code`, `_dextora_prro_fiscal_date`, `_dextora_prro_url`, `_dextora_prro_status` | Sale receipt |
| Order meta | `_dextora_prro_return_*` | Return receipts (list) |
| Product meta | `_dextora_prro_uktzed`, `_dextora_prro_tax`, `_dextora_prro_excise` | Product fiscal data |
| Secrets | `dextora_ua_prro_secrets` | License key, cashier password or PIN, token, Vchasno proxy token |
| Transient | Cashier access token | Until it expires |

The keys hold no personal data.

## Requests to the providers

| Provider | How the module sends requests |
|---|---|
| Checkbox | API `https://api.checkbox.ua`. The module sends the headers `X-Client-Name: DEXTORA PRRO` and `X-Client-Version`. The module reads tax codes from `GET /api/v1/tax` and does not hard-code them. |
| Vchasno.Kasa | The cloud proxy `https://kasa.vchasno.ua/ws/ap/dm-proxy` with the header `X-AP-DM-PROXY-TOKEN`. The provider returns errors as HTTP 200 with a `res` code. |

The first version polls the receipt status. It does not use the callback (`callback_url`) and opens no public endpoint on the site.

## Duplicate protection

- Checkbox: the module creates the receipt UUID and stores it before the request.
- Vchasno.Kasa: the module sends a `tag` and reads the result of the earlier task with `type: 0`.
- After an unknown result, the module first checks the status by the stored ID. The module never retries a sale request with a new ID.
