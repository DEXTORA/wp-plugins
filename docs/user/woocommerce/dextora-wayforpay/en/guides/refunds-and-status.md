---
title: "Refund a WayForPay payment and check its status"
nav_title: "Refunds and status"
description: "Refund all or part of a WayForPay payment from the order screen, and check the payment status when a refund result is unknown."
order: 40
updated: "2026-12-15"
applies_to: ">=0.1.0"
---

## Refund a payment

1. Open the paid order in wp-admin.
2. Click **Refund**.
3. Enter the refund amount and, if you want, the reason. WayForPay gets the reason as the refund comment.
4. Click **Refund … via WayForPay (DEXTORA)**.

| WayForPay answer | Result |
|---|---|
| Refunded or voided | WooCommerce creates the refund. The order note says "Refunded X via WayForPay" with your user id. |
| Refund in processing | WooCommerce creates the refund. The note says that the refund is in processing: the shop balance at WayForPay is too low. Check the refund in the merchant cabinet. |
| Declined | WooCommerce does not create the refund. The error shows the WayForPay reason code. |
| No answer (timeout) | WooCommerce does not create the refund. The error says "Unknown result, check status before retry." |

> [!WARNING]
> Do not repeat a refund after a timeout before a status check. WayForPay can process the first request later, and a second request can refund the money two times.

## Check the status

1. Open the order.
2. In the **WayForPay** box, click **Check status**.
3. Read the message at the top of the screen and the new order note.

After a refund timeout, the status check removes the block on new refunds. The module also runs a status check 5 minutes after a timeout.

## Refunds made in the WayForPay cabinet

When you refund in the WayForPay cabinet, WayForPay sends a callback. The module adds a note and runs a status check. When the status check shows the full amount as refunded, the order moves to "Refunded". A partial refund from the cabinet adds a note only. Create the matching refund in WooCommerce manually, without **Refund … via WayForPay (DEXTORA)**.
