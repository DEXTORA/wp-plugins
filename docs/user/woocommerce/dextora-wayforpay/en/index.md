---
title: "DEXTORA WayForPay for WooCommerce: overview"
nav_title: "Overview"
description: "WayForPay payments for WooCommerce: the WayForPay payment page, signed callbacks, refunds and status checks for the classic and block checkout."
order: 1
updated: "2026-12-15"
applies_to: ">=0.1.0"
---

> [!NOTE]
> Version 0.1.0 is a test release. The module is not on wordpress.org yet.

## The problem

A Ukrainian store wants card payments, Apple Pay and Google Pay through WayForPay. The order status must change only when WayForPay confirms the payment, with the correct amount. A browser return or a forged request must never mark an order as paid.

## What the module does

| Function | Description |
|---|---|
| Payment method **WayForPay** | Works in the classic checkout and in the Checkout block. |
| WayForPay payment page | The customer pays on the WayForPay payment page. Your site does not receive card data. |
| Signed callback | WayForPay sends the result to your site. The module checks the signature, the merchant account, the amount and the currency. |
| Order statuses | Paid → "Processing" (or "Completed"), anti-fraud check → "On hold", declined or expired → "Failed". |
| Refunds | Full and partial refunds from the order screen with **Refund … via WayForPay (DEXTORA)**. |
| Status check | The **Check status** button, and automatic checks of unpaid orders after 30 minutes, 2 hours and 24 hours. |
| Test mode | Separate test credentials. In test mode only shop staff see the payment method. |
| Order box | Reference, mode, status, reason code, masked card number, payment system and the last events. |
| Audited credentials | Only an administrator can change the merchant account, the secret key and test mode. Each change is logged and e-mailed to the site admin. |

The module supports HPOS (High-Performance Order Storage).

## Requirements

- The DEXTORA core plugin ([install the core](../../dextora/en/install.md)).
- WordPress 6.5 or later.
- WooCommerce 9.9 or later.
- PHP 7.4 or later with the extension `sodium` (for the encrypted secret key).
- A WayForPay merchant account: the merchant login and the merchant secret key.
- HTTPS on your site.
- Store currency: UAH, USD or EUR, when your WayForPay account accepts it.

## Limits of version 0.1.0

- No payment form or widget on your site: only the redirect to the WayForPay payment page.
- No two-step payments (hold and capture), no recurring payments, no saved cards.
- No WayForPay invoices, P2P transfers or payouts.
- No fiscal receipts (ПРРО).
- The order status does not change on the return page. Only the callback or a status check changes it.

## Next steps

1. [Install the module](install.md).
2. [Set up the module](setup.md).
3. [Make a test payment](guides/test-payment.md).
