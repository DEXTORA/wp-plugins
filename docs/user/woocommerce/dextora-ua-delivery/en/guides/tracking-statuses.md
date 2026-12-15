---
title: "Tracking and order statuses"
nav_title: "Tracking and statuses"
description: "How the module gets delivery statuses from the carrier and how to map carrier statuses to WooCommerce order statuses."
order: 50
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

The module requests the status of each waybill from the carrier at intervals. The carriers do not send statuses to the site.

## How the status map works

Proposed default map:

- Shipment received: the module sets the order to "Completed".
- Other statuses: the module adds a note to the order.
- "Refused", "deleted" and "storage stopped": the module also shows a warning to the administrator.
- The module never moves an order back from "Completed", "Refunded" or "Cancelled" automatically.

The specification will set the final default map for each carrier: TODO(spec).

## Change the status map

1. Open the module screen in the **DEXTORA** menu.
2. Find the **Status map** table.
3. For a carrier status, select a WooCommerce order status or "Note only".
4. Save the settings.

## Result

New carrier statuses change the orders by your map. The shopper sees the last status in the emails and in My Account.

## Related pages

- [Setup](../setup.md)
- [Create a waybill for an order](create-waybill.md)
