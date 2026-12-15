---
title: "Refund an installment order"
nav_title: "Refund an order"
description: "Make a full or a partial refund of an installment order from the WooCommerce order screen. The module sends the refund to the bank."
order: 50
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

Do this task when the shopper returns the goods or a part of the goods.

## How each bank refunds

| Bank | Full refund | Partial refund |
|---|---|---|
| PrivatBank | Yes | Yes, with the refund amount |
| monobank | Yes | Yes, with the refund amount. Each refund gets its own refund ID. |

## Before you start

- The bank completed the payment for the order.
- You have the WordPress capability `edit_shop_orders`.

## Steps

1. Go to **WooCommerce > Orders**.
2. Open the order.
3. Click **Refund**.
4. Enter the refund amount or the quantities.
5. Click the refund button of the installments payment method.

## Result

The module sends the refund to the bank. The order notes show the result. After a full monobank return, the order status changes to "Refunded".

> [!WARNING]
> Do not repeat a refund when the result is not clear. First click **Check status** in the installments box, because a repeated request can refund the money twice.

## Related pages

- [Troubleshooting](../troubleshooting.md)
