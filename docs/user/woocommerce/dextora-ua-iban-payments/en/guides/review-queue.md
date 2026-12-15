---
title: "Review unmatched payments"
nav_title: "Review queue"
description: "See how the module matches bank payments to orders, and assign, split or ignore the payments in the review queue."
order: 50
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

Do this task when the review queue has payments. The module puts a payment into the queue when it cannot match the payment safely.

## How the module matches payments

The module uses only posted incoming payments in UAH. It compares amounts in kopiyky.

| Case | What the module does |
|---|---|
| Reference found, amount equals the order total, order "On hold" | Marks the order as paid. Adds a note with the bank, the time and the payer. |
| Reference found, amount is lower | The order stays "On hold". Adds the note "partial payment X of Y". The payment goes to the queue. |
| Reference found, amount is higher | Marks the order as paid. Adds the note "overpayment" and shows a warning. |
| Amount matches, no reference | The payment goes to the queue. The module never marks such an order as paid automatically by default. |
| One payment matches two orders | The payment goes to the queue. |
| The payment is already linked | The module ignores it. |
| The order is already paid or cancelled | Adds an order note. The payment goes to the queue. |
| The bank reversed or rejected the payment | Unlinks the payment. The order goes back to "On hold". Shows a warning. |

## Before you start

- The WordPress capability for the review queue: TODO(spec).

## Assign a payment to an order

1. Open the module screen.
2. Open the review queue.
3. Find the payment. Compare the amount, the payer and the purpose with the order.
4. Click **Assign to order**.
5. Select the order.

## Assign one payment to several orders

1. Find the payment in the review queue.
2. Click **Split**.
3. Select the orders. The sum of the orders must equal the payment amount.

## Ignore a payment

1. Find the payment in the review queue.
2. Click **Ignore**.

## Confirm or unlink a payment on the order screen

The order screen has a box with the reference, the expected amount and the matched payment.

- Click **Mark paid manually** when the money arrived but the module did not match it.
- Click **Unlink transaction** when the module linked the wrong payment.

## Result

The assigned orders are paid. The payment leaves the review queue. The matching log shows each decision.

> [!WARNING]
> Do not assign a payment only by the amount. First check the payer and the purpose, because two orders can have the same total.

## Related pages

- [Setup](../setup.md)
- [Troubleshooting](../troubleshooting.md)
