---
title: "DEXTORA Delivery for WooCommerce: developer reference"
nav_title: "Developers"
description: "Data keys, directory tables, the settings route and the external requests of the planned DEXTORA delivery module for WooCommerce."
order: 90
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

> [!NOTE]
> This module is planned. The final names come with the module code. The specification in the repository: `docs/modules/ua-delivery.md`.

## Module

| Item | Value |
|---|---|
| Module id | `ua-delivery` |
| Slug | `dextora-ua-delivery` |
| Required plugins | `dextora`, `woocommerce` |

## Hooks and filters

TODO(spec)

## Settings REST route

| Route | Purpose |
|---|---|
| `dextora/v1/modules/ua-delivery/settings` | The core route that reads and saves the module settings. |

## Data keys

| Where | Key | Content |
|---|---|---|
| Table | `{prefix}dextora_ua_delivery_points` | Carrier points. |
| Table | `{prefix}dextora_ua_delivery_cities` | Carrier cities. |
| Order meta | `_dextora_dlv_carrier`, `_dextora_dlv_point`, `_dextora_dlv_city` | The shopper selection. |
| Order meta | `_dextora_dlv_waybill`, `_dextora_dlv_waybill_ref` | The waybill number and the carrier reference. |
| Order meta | `_dextora_dlv_status`, `_dextora_dlv_history` | The last status and the last 20 events. |
| Option | `dextora_ua_delivery_settings` | The module settings. |
| Option | `dextora_ua_delivery_secrets` | Carrier keys, passwords and tokens, encrypted. |

On uninstall, the module deletes the directory tables. The order meta stays.

## External requests

- The module calls the APIs of Nova Poshta, Rozetka Delivery and Meest. Nova Global requests: TODO(spec).
- The module sends the recipient name, phone, city, point or address, the parcel data, the declared value and the cash on delivery amount to the carrier.
- The Rozetka Delivery directory requests contain no personal data.
- There are no webhooks. The module updates statuses with scheduled jobs.
