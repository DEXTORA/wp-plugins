---
title: "Confirm a bank transfer payment"
nav_title: "Confirm a payment"
description: "Find the bank transfer in your bank, then move the invoice order from On hold to Processing in WooCommerce."
order: 30
updated: "2026-12-15"
applies_to: ">=0.1.0"
---

Do this task when the money for an invoice order is on your bank account. The module does not read bank statements.

## Order statuses

| Event | WooCommerce status | Order note |
|---|---|---|
| Checkout with the invoice payment method | "On hold" (default) or "Pending payment" | "Awaiting payment by invoice." and "Invoice №X generated." |
| The manager confirms the payment | "Processing" | "Invoice payment confirmed by user #N." |
| The manager cancels the order | "Cancelled" | Standard WooCommerce note |

The status after checkout is the setting **Order status after checkout** of the payment method.

## Before you start

- You can edit shop orders. A shop manager can.

## Confirm the payment

1. Open the statement of your bank account.
2. Find the payment with the invoice number in the payment purpose.
3. Make sure that the amount is the same as the order total.
4. In wp-admin, go to **WooCommerce > Orders**.
5. Open the order.
6. Change the status from "On hold" (or "Pending payment") to "Processing".
7. Click **Update**.

## Result

The order is "Processing". The module adds the order note "Invoice payment confirmed by user #N.". WooCommerce sends its standard e-mail to the customer.

> [!WARNING]
> Do not confirm an order before the money is on your account. The module does not check the payment.

## Cancel an unpaid order

1. Open the order.
2. Change the status to "Cancelled".
3. Click **Update**.

## Related pages

- [Regenerate an invoice](regenerate-invoice.md)
- [Setup](../setup.md)
