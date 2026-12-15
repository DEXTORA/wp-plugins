---
title: "DEXTORA Delivery for WooCommerce: overview"
nav_title: "Overview"
description: "Planned functions of the delivery module: Nova Poshta, Nova Global, Rozetka Delivery and Meest in WooCommerce, waybills, labels, tracking and statuses."
order: 1
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

> [!NOTE]
> This module is planned. It is not released, and it is not on wordpress.org. This page describes the planned functions from the module specification.

## The problem

Ukrainian stores ship most orders with Nova Poshta, and also with Rozetka Delivery and Meest. The shopper must select a branch, a parcel locker or an address. The store manager must create a waybill, print a label and monitor the delivery.

## Carriers

| Carrier | What is planned |
|---|---|
| Nova Poshta | The full function set. All functions are free. |
| Nova Global | International delivery of Nova Poshta. Function set: TODO(spec). |
| Rozetka Delivery | Delivery to a branch. |
| Meest | Delivery to a branch, a parcel locker or an address. |

## What the module does

| Function | Nova Poshta | Rozetka Delivery | Meest |
|---|---|---|---|
| Shipping methods in WooCommerce shipping zones | branch, parcel locker, address | branch | branch, parcel locker, address |
| City and point selection at checkout (classic and block) | yes | yes | yes |
| Daily update of the city and point directory | yes | yes | yes |
| Shipping price | carrier API, flat rate or table | flat rate or table | carrier API, flat rate or table |
| Free shipping over an order amount | yes | yes | yes |
| Waybill from the order and bulk waybills | yes | yes | yes |
| Cash on delivery | yes, also "payment control" | yes | yes |
| Label and waybill print | yes | yes | yes |
| Registers (scan sheets) | yes | yes | yes |
| Tracking and automatic order statuses | yes | yes | yes |
| Waybill number in customer emails and My Account | yes | yes | yes |

Nova Global functions: TODO(spec).

## Requirements

- The DEXTORA core plugin ([install the core](../../dextora/en/install.md)).
- WordPress 6.5 or later.
- WooCommerce 9.9 or later.
- PHP 7.4 or later.
- Carrier access data. The store gets it from the carrier. See [Setup](setup.md).

## Limits

- The module does not support Ukrposhta.
- The module does not book a courier pickup.
- The module does not create returns from the store side.
- The module does not select a box for packing.
- Nova Poshta Cargo is not part of the module.
- The carriers do not send statuses to the site. The module requests the statuses at intervals.
- The Rozetka Delivery and Meest parts depend on confirmed access to the carrier API: TODO(spec).
- All functions are free. There is no Pro version.

## Next steps

1. [Install the module](install.md).
2. [Set up the module](setup.md).
3. [Create a waybill for an order](guides/create-waybill.md).
