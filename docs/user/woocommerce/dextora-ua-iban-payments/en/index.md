---
title: "DEXTORA IBAN Payments for WooCommerce: overview"
nav_title: "Overview"
description: "Planned module: bank transfer to the shop IBAN with the NBU QR code and automatic order confirmation from the monobank or PrivatBank statement."
order: 1
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

> [!NOTE]
> This module is planned. It is not released and it is not on wordpress.org. This page describes the planned functions from the module specification.

## Problem

Many Ukrainian shops take payment by bank transfer to their IBAN. The manager checks the bank statement and marks each order as paid by hand. This takes time, and a manager can miss a payment.

## What the module does

| Function | Description |
|---|---|
| Payment method "Bank transfer (IBAN)" | For all buyers, not only for businesses. The buyer sees the IBAN, the recipient, the amount, the payment purpose and the NBU QR code. |
| Payment reference | Each order gets a short unique reference in the payment purpose, for example `DX-12345-7Q`. The reference is in the QR code too. |
| Where the buyer sees the details | The thank-you page, the "Order on-hold" e-mail and the order in My Account. The thank-you page has the buttons **Copy IBAN** and **Copy purpose**. |
| monobank statement | The shop's own personal API token. A webhook for new transactions and a scheduled check. |
| PrivatBank statement | The shop's own Autoclient token from Privat24 for Business. A scheduled check. |
| Matching | An incoming payment in UAH with the exact amount and the reference marks the order as paid. Other cases go to the review queue. |
| Review queue | A list of payments that the module did not match, with the actions **Assign to order** and **Ignore**. |
| Order expiry | Unpaid orders change to "Cancelled" after a set number of days. An optional reminder e-mail goes to the buyer first. |

The module works with the classic checkout and with the block checkout.

## Your data stays on your site

The bank tokens stay on your server. The module requests your own account statement directly from your bank. No token and no statement data go to DEXTORA. The module sends no buyer data to the bank.

## Requirements

| Item | Minimum |
|---|---|
| WordPress | 6.5 |
| WooCommerce | 9.9 |
| PHP | 7.4 |
| Plugins | DEXTORA core ([install the core](../../dextora/en/install.md)), WooCommerce |
| Bank account | A monobank account (personal or individual entrepreneur), or a PrivatBank business account with Autoclient access |

The module [DEXTORA B2B Invoices for WooCommerce](../../dextora-ua-b2b/en/index.md) is optional. When it is active, the buyer also gets the PDF invoice.

## Limits

Not included in this version:

- Other banks.
- The monobank corporate (provider) API.
- PSD2 open banking.
- Refunds by transfer. The manager refunds in the bank app, and the module records a manual refund.

## Next step

[Install the module](install.md).
