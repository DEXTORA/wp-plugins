---
title: "Create a waybill for an order"
nav_title: "Waybill for an order"
description: "Create a waybill from the order screen, print the label and check the delivery status of one order."
order: 30
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

Do these steps when an order is ready for dispatch.

## Before you start

- The module is set up: [Setup](../setup.md).
- The shopper selected a shipping method of the module at checkout.

## Steps

1. Open the order in wp-admin.
2. Find the delivery box of the module on the order screen.
3. Check the carrier and the point or address.
4. Check the weight and the dimensions. Change them if necessary.
5. Check the cash on delivery and the delivery payer.
6. Click **Create waybill**.
7. Click **Print label**.

## Result

The order has a waybill number. The shopper sees the waybill number and the tracking link in the emails and in My Account.

## Other actions in the delivery box

| Button | What it does |
|---|---|
| **Delete waybill** | Deletes the waybill at the carrier. |
| **Refresh status** | Requests the current status from the carrier. |

> [!NOTE]
> The module turns off cash on delivery when the shopper already paid the order online.

## Related pages

- [Create waybills for many orders](bulk-waybills.md)
- [Tracking and order statuses](tracking-statuses.md)
