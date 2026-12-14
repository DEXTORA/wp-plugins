---
title: "Confirm a bank transfer payment"
nav_title: "Confirm a payment"
description: "Find the bank transfer in your bank, then move the invoice order from On hold to Processing in WooCommerce."
order: 30
updated: "2026-12-14"
applies_to: "unreleased"
draft: true
---

An order with the payment method "Invoice for bank transfer" stays "On hold" until a shop manager confirms the payment. Version 1.0 does not read bank statements.

## Order statuses

| Event | WooCommerce status | Order note |
|---|---|---|
| Checkout with the invoice payment method | On hold | "Invoice №X generated" |
| The manager confirms the payment | Processing | Standard status note |
| The manager cancels the order, or the hold stock time ends | Cancelled | Standard status note |

## Confirm the payment

1. Open the statement of your bank account.
2. Find the payment with the invoice number in the payment purpose.
3. Make sure that the amount is the same as the order total.
4. In wp-admin, go to WooCommerce > Orders.
5. Open the order.
6. Change the status from "On hold" to "Processing".
7. Click "Update".

WooCommerce sends its standard e-mail to the customer.

> [!WARNING]
> Do not confirm an order before the money is on your account. The module does not check the payment.

## Cancel an unpaid order

1. Open the order.
2. Change the status to "Cancelled".
3. Click "Update".

WooCommerce can also cancel unpaid "On hold" orders when the hold stock time ends. This is a WooCommerce setting.

## Related pages

- [Regenerate an invoice](regenerate-invoice.md)
- [Setup](../setup.md)
