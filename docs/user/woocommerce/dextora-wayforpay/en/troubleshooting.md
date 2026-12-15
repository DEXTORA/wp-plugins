---
title: "Troubleshooting DEXTORA WayForPay for WooCommerce"
nav_title: "Troubleshooting"
description: "Fix a hidden payment method, orders that stay unpaid, signature failures, cached callbacks, amount mismatches and refund errors."
order: 85
updated: "2026-12-15"
applies_to: ">=0.1.0"
---

Before you start, open **DEXTORA > Log and diagnostics** (or **Tools > Site Health**) and look at the checks of the module. Click **Run remote checks** for the checks that call WayForPay or your own callback URL.

## Diagnostics checks

| Check | Fail or warning means | Fix |
|---|---|---|
| Merchant account and secret key are set | The login or the key of the current mode is missing. | Enter both in **Merchant account** ([Setup](setup.md)). |
| Live mode is on | Test mode is on. | Turn off **Test mode** after a [test payment](guides/test-payment.md). |
| Store currency is supported | The store currency is not in **Currencies**. | Add the currency, when your WayForPay account accepts it. |
| Callback signatures in the last 24 hours | Callbacks with a wrong signature came. | Copy the secret key again from the WayForPay cabinet. |
| WayForPay accepts the signature of this shop (remote) | WayForPay answered "Invalid signature", or did not answer. | Check the merchant login and the secret key. |
| The callback URL is not cached (remote) | The callback URL did not give the module answer. | Exclude the URL with `wc-api=dextora_wayforpay` from caches and firewall rules. |

## The payment method is not at checkout

1. Check that test mode is off, or log in as a shop manager to see it in test mode.
2. Check the credentials of the current mode.
3. Check that the store currency is in **Currencies**.
4. Check that **WayForPay (DEXTORA)** is on in **WooCommerce > Settings > Payments**.

## The customer paid, but the order is "Pending payment"

The callback did not reach the site, or the site answered with an error.

1. Open the order and click **Check status** in the **WayForPay** box.
2. Look at **Last callbacks** in **WooCommerce > Settings > Payments > WayForPay (DEXTORA)**.
3. When no callback came, run the remote check "The callback URL is not cached".
4. Ask your host to allow POST requests from WayForPay to `/?wc-api=dextora_wayforpay`.

## The order is "On hold" with the note "amount mismatch"

The paid amount or currency differs from the order total. The module does not confirm such a payment and sends an e-mail to the site admin.

1. Compare the payment in the WayForPay cabinet with the order.
2. When the payment is correct, change the order status manually.
3. When it is not correct, refund the payment in the WayForPay cabinet.

## The note "duplicate payment" or "payment for an earlier payment attempt"

The customer paid two times, or paid on an older payment page of the same order. The module does not change a paid order and sends an e-mail to the site admin. Check both payments in the WayForPay cabinet and refund the extra payment.

## A refund fails

| Message | Fix |
|---|---|
| "Unknown result, check status before retry." | Click **Check status**. Then refund again only when the status shows that the money was not refunded. |
| "The result of an earlier refund is unknown." | Click **Check status** first. |
| "WayForPay declined the refund: code …" | Read the code in the WayForPay documentation of reason codes. A common cause is a refund amount above the remaining payment. |
| "You do not have permission to refund this order." | The setting **Only administrators can refund through WayForPay** is on. Ask an administrator. |

## Where to see the details

- **DEXTORA > Log and diagnostics**, module "wayforpay": every request to WayForPay (path, status, time) and every rejected callback. The log has no secret key, no signature and no full e-mail or phone.
- The order notes and the **WayForPay** box of the order.
