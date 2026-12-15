---
title: "DEXTORA IBAN Payments for WooCommerce: troubleshooting"
nav_title: "Troubleshooting"
description: "Fix common problems of the IBAN payments module: unpaid orders after a transfer, connection errors, a disabled webhook and early cancels."
order: 85
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

Start with the bank connections on the module screen and with **DEXTORA > Log and diagnostics**. See also [Troubleshooting of the core](../../dextora/en/troubleshooting.md).

## The buyer paid, but the order is still "On hold"

**Cause:** one of these:

- The bank has not posted the payment yet, for example on a bank holiday.
- The purpose has no reference, or the amount is different. The payment is in the review queue.
- The next scheduled check has not run yet.

**Fix:**

1. Open the review queue. If the payment is there, assign it. See [Review unmatched payments](guides/review-queue.md).
2. If the payment is not there, wait for the next check.
3. If the money arrived, but the module does not find it, click **Mark paid manually** on the order screen.

## The connection status is "error"

**Cause:** the bank token is revoked or wrong. The module sends an e-mail to the admin once per day.

**Fix:**

1. Get a new token from the bank.
2. Enter the new token in the module settings.
3. Save the settings.

Manual confirmation works during the error.

## The diagnostics show "webhook off"

**Cause:** monobank turned off the webhook after three failed deliveries. The scheduled check still works.

**Fix:**

1. Make sure that the site answers requests from the internet.
2. Click **Re-register** on the module screen.

## The monobank account list is empty

**Cause:** monobank accepts one request in 60 seconds.

**Fix:** wait 60 seconds. Open the settings again.

## PrivatBank does not return payments

**Cause:** the bank service is not ready, or the token has an IP allowlist without your server address.

**Fix:**

1. Wait. The module tries again later.
2. In Privat24 for Business, check the IP allowlist of the token.

## Orders change to "Cancelled" too early

**Cause:** the setting **Days to pay** counts calendar days, with weekends and bank holidays.

**Fix:** increase **Days to pay** in the module settings.
