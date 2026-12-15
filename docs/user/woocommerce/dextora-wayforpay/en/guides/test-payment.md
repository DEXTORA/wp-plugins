---
title: "Make a test payment with WayForPay"
nav_title: "Test payment"
description: "Check the full payment flow in test mode: checkout, WayForPay payment page, callback, order status and the WayForPay box on the order screen."
order: 30
updated: "2026-12-15"
applies_to: ">=0.1.0"
---

Do this task before you turn off test mode. In test mode only shop staff see the payment method, so customers do not pay to the test merchant.

## Steps

1. Make sure that **Test mode** is on and the test credentials are set ([Setup](../setup.md)).
2. Log in as an administrator or a shop manager.
3. Add a product to the cart and open the checkout.
4. Select **WayForPay** and place the order.
5. On the WayForPay payment page, pay with a test card from the WayForPay documentation.
6. Wait for the return to the order-received page. The page shows "Payment is processing" and then "Payment confirmed".
7. In wp-admin, open the order.

## Expected result

| Where | What you see |
|---|---|
| Order status | "Processing" (or "Completed") |
| Order notes | "TEST: WayForPay payment started…" and "TEST: WayForPay: payment approved…" |
| **WayForPay** box | Mode "Test", status "Approved", the masked card number |
| **WooCommerce > Settings > Payments > WayForPay (DEXTORA)** | The callback in the list **Last callbacks** with the signature "valid" |

## When the order stays "Pending payment"

The callback did not reach your site. Click **Check status** in the **WayForPay** box. Then read [Troubleshooting](../troubleshooting.md).
