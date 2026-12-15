---
title: "DEXTORA Installments for WooCommerce: troubleshooting"
nav_title: "Troubleshooting"
description: "Fix common problems of the installments module: a hidden payment method, a phone error, orders that stay pending and expired holds."
order: 85
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

Start with **DEXTORA > Log and diagnostics**. See also [Troubleshooting of the core](../../dextora/en/troubleshooting.md).

## The payment method does not show at checkout

**Cause:** one of these:

- The bank is disabled.
- The order amount is outside the amount range of the bank.
- The cart has an excluded product, or a product outside the allowed categories.
- The order currency is not UAH.

**Fix:**

1. Open the bank tab in the module settings.
2. Make sure that **Enable** is on.
3. Check the amount range, the categories and the excluded products.
4. Make sure that the store currency is UAH.

## monobank shows a phone number error

**Cause:** the billing phone is not a Ukrainian mobile number. monobank needs the format `+380…`.

**Fix:** ask the shopper to enter a Ukrainian mobile number.

## The shopper changed the phone after the order

**Cause:** the bank order uses the phone from the first attempt.

**Fix:** the shopper starts a new payment attempt. The module creates a new bank order.

## The order stays "Pending payment"

**Cause:** the bank does not send a message for each state. The shopper can also close the bank page.

**Fix:**

1. Open the order.
2. In the installments box, click **Check status**.

The module also checks open orders on a schedule. Make sure that WP-Cron and Action Scheduler work on the site.

## The order changed to "Failed" after "On hold"

**Cause:** the shop did not confirm in time. PrivatBank waits 14 days. monobank sends the state `CONFIRM_TIME_EXPIRED`.

**Fix:** the shopper places a new order. Confirm new orders in time. See [Confirm or reject an order](guides/confirm-order.md).

## The bank messages do not arrive

**Cause:** a firewall or a security plugin blocks the callback URL.

**Fix:**

1. Allow the callback URLs from [Setup](setup.md).
2. For PrivatBank, allow the network `217.117.76.0/24`.

Until the fix, use **Check status** on each open order.

## A banner says that test mode is on

**Cause:** the mode of the bank is **Test**.

**Fix:** set the mode to **Live** in the bank tab. Enter the live store ID and secret.
