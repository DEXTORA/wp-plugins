---
title: "Set up DEXTORA Delivery for WooCommerce"
nav_title: "Setup"
description: "Enter the carrier access data, the sender data, the shipment defaults, the shipping price mode and the status map."
order: 20
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

The module settings are on the module screen in the **DEXTORA** menu. The field names below are the planned labels.

## Carrier access data

The module keeps keys, passwords and tokens in the encrypted secrets store of the core. The module never sends them to the browser.

| Carrier | What you need |
|---|---|
| Nova Poshta | An API key from the Nova Poshta business account (the security section of the account settings). |
| Nova Global | TODO(spec) |
| Rozetka Delivery | A phone and password login or a static partner token. Access requires a logistics contract with the carrier. Cash on delivery also requires a contract with the payment partner. |
| Meest | A user name, a password and a contract number from the Meest manager. Final set of access data: TODO(spec). |

## Sender data

| Field | What it sets |
|---|---|
| **Sender** | The Nova Poshta sender counterparty. The list loads from the API when you click it. |
| **Contact person** | The Nova Poshta sender contact. |
| **Sender city** | The city that you ship from. |
| **Sender branch or address** | The point or address of dispatch for each carrier. |

## Shipment defaults

| Field | Values |
|---|---|
| **Delivery payer** | Sender or recipient. |
| **Payment method** | Cash or non-cash. |
| **Cargo type** | Parcel, cargo or documents. |
| **Shipment description** | A text template, for example "Goods from order {order}". |
| **Cash on delivery** | Off, money transfer or "payment control". |
| **Default weight** and **Default dimensions** | The module uses these values when a product has no weight or size. |

## Shipping price

For each shipping method, select a **Price mode**:

- **Carrier API**: Nova Poshta and Meest.
- **Flat rate**.
- **Table by weight**.
- **Free over amount**.

Rozetka Delivery has no API for price calculation. For Rozetka Delivery, select a flat rate or a table.

## Statuses and tracking

- **Status map**: a table "carrier status → WooCommerce order status or note only". See [Tracking and order statuses](guides/tracking-statuses.md).
- **Status check**: off, or the interval of the requests to the carrier. Interval values: TODO(spec).

## City and point directory

The module updates the directory every day. The module screen shows the update state. Click **Sync now** to update the directory immediately.

## Next steps

- [Create a waybill for an order](guides/create-waybill.md)
- [Create waybills for many orders](guides/bulk-waybills.md)
