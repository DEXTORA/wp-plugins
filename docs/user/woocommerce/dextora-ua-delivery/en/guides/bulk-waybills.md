---
title: "Create waybills for many orders"
nav_title: "Bulk waybills"
description: "Create waybills, print labels and add shipments to a register for many orders from the orders list."
order: 40
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

Do these steps when you ship many orders at the same time.

## Before you start

- The module is set up: [Setup](../setup.md).
- Action Scheduler works on the site. Check this in **DEXTORA > Log and diagnostics**.

## Steps

1. Open the WooCommerce orders list.
2. Select the orders.
3. In the bulk actions list, select **Create waybills**.
4. Click **Apply**.
5. Wait for the result report.
6. Select the same orders again.
7. Select the bulk action **Print labels** and click **Apply**.
8. Select the bulk action **Add to register** and click **Apply**.

## Result

The **Waybill / status** column shows the waybill number of each order. The report shows the orders that did not get a waybill, and the reason.

> [!NOTE]
> When Nova Poshta reports the daily request limit, the module moves the remaining orders to the next day. The module screen shows a notice.

## Related pages

- [Create a waybill for an order](create-waybill.md)
- [Troubleshooting](../troubleshooting.md)
