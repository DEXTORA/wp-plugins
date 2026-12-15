---
title: "Check the order receipt and create a return receipt"
nav_title: "Order receipts"
description: "Where you see the fiscal receipt status in an order, how to create a receipt manually and how to create a return receipt after a refund."
order: 50
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

The module creates the sale receipt automatically after the selected order event. This page describes the manual actions.

## What the order shows

The receipt box on the order screen shows:

- the receipt status;
- the fiscal number;
- the receipt link;
- the error text and the request ID, if the provider returned an error.

After the provider accepts the receipt, the module adds an order note. The customer sees "Fiscal receipt" with the link on the thank-you page, in e-mails and in My Account.

## Create a sale receipt manually

1. Open the order.
2. In the receipt box, click **Create receipt**.
3. Confirm the action.

## Create a return receipt

1. Refund the order in WooCommerce.
2. In the receipt box, click **Create return receipt**.
3. Confirm the action.

For a partial refund, the module adds only the refunded lines and amounts to the return receipt.

## Result

The receipt box shows the new receipt and its status. The queue on the module screen shows pending receipts and receipts with errors.

> [!WARNING]
> Do not create the receipt again in the provider app while the receipt is in the module queue. The module first checks the status of the sent receipt, so that it does not create a duplicate.

## Related pages

- [Troubleshooting](../troubleshooting.md)
- [Shifts](shifts.md)
