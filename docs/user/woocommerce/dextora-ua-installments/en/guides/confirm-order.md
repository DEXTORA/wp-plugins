---
title: "Confirm or reject an installment order"
nav_title: "Confirm or reject an order"
description: "Confirm or reject an installment order that waits for the shop decision. The bank then concludes the contract or cancels the order."
order: 30
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

Do this task when the bank approved the shopper and waits for the shop decision. These orders have the status "On hold".

## Order statuses

| Bank state | WooCommerce status |
|---|---|
| The shopper has not finished at the bank | "Pending payment", with an order note |
| The bank waits for the shop: PrivatBank `LOCKED`, monobank `WAITING_FOR_STORE_CONFIRM` | "On hold" |
| The bank completed the payment | The status from the setting **Order status after bank approval** |
| The bank or the shopper cancelled, or the bank rejected | "Failed", with the bank reason in an order note |

## When to issue the goods

| Bank | Order of actions |
|---|---|
| PrivatBank | Confirm first. Ship the goods only after a successful confirm. A hold is not a concluded contract. Confirm or cancel within 14 days. |
| monobank | Issue the goods first. Then confirm. The confirm time limit: TODO(spec). |

## Before you start

- You have the WordPress capability `edit_shop_orders`. A shop manager has it.

## Confirm an order

1. Go to **WooCommerce > Orders**.
2. Select the filter **Awaiting bank confirmation**.
3. Open the order.
4. In the installments box, click **Check status**.
5. Make sure that the bank state still waits for the shop.
6. Click **Confirm (goods issued)**.
7. Click **OK** in the confirm dialog.

## Reject an order

1. Open the order.
2. In the installments box, click **Reject**.
3. Click **OK** in the confirm dialog.

## Result

The module sends your decision to the bank. It adds an order note with your user ID. After a confirm, the order gets the status from **Order status after bank approval**. After a reject, the bank cancels the order.

> [!WARNING]
> Do not let the time limit pass. When the time limit passes, the bank cancels the order and the order status changes to "Failed".

## Related pages

- [Setup](../setup.md)
- [Troubleshooting](../troubleshooting.md)
