---
title: "DEXTORA B2B Invoices for WooCommerce: overview"
nav_title: "Overview"
description: "Business fields with EDRPOU and RNOKPP checks, a +380 phone check and a Ukrainian invoice PDF with the NBU payment QR code for WooCommerce."
order: 1
updated: "2026-12-15"
applies_to: ">=0.1.0"
---

> [!NOTE]
> Version 0.1.0 is a test release. The module is not on wordpress.org yet.

## The problem

Ukrainian shops sell to companies (ТОВ, ПП) and to individual entrepreneurs (ФОП). These buyers must give a tax code at checkout. They also need an invoice ("рахунок на оплату") to pay by bank transfer.

## What the module does

| Function | Description |
|---|---|
| Business buyer switch | The checkbox **I buy as a business** at checkout. It shows the business fields. |
| Company name | The standard WooCommerce company field. Required when the switch is on. |
| Tax code | One field for EDRPOU (8 digits) or RNOKPP (10 digits). The module checks the check digit. |
| VAT payer number | Optional field, 12 digits. For a company, the first 7 digits must be the same as in the EDRPOU code. |
| Phone check | When the billing country is Ukraine, the module checks the number and changes it to the `+380XXXXXXXXX` format. |
| Payment method **Invoice for bank transfer** | The order goes to "On hold" (or "Pending payment"). The customer gets the invoice PDF. |
| Invoice PDF | Supplier and buyer details, items, totals, amount in words, VAT line, payment purpose and the NBU payment QR code. |
| Invoice access | Thank-you page, My Account, e-mail attachment, the **B2B** box on the admin order screen. |
| Orders list | The column **Tax code** and the filter **Business orders**. |

The module works with the classic checkout and with the block checkout. When the switch is off, the module ignores the business values and does not store them.

## Requirements

- The DEXTORA core plugin ([install the core](../../dextora/en/install.md)).
- WordPress 6.5 or later.
- WooCommerce 9.9 or later.
- PHP 7.4 or later with the extensions `dom` and `mbstring`.
- The PHP extension `sodium` for the DEXTORA secrets store. Without it, guests cannot download invoices from a link.
- The PHP extension `GD` (recommended). Without GD, the invoice has no logo and no signature image, and the QR code is an SVG image.
- The store currency: Ukrainian hryvnia (UAH).

## Limits of version 0.1.0

- The module does not import bank statements. A shop manager confirms each payment manually.
- The module does not make tax invoices (податкова накладна), delivery notes (видаткова накладна) or acts of work.
- The module does not send fiscal receipts (ПРРО).
- The module does not find the company name by its code. The buyer types the company name.
- The invoice payment method and the QR code support only UAH.
- The tax code field does not accept a passport number. A buyer without an RNOKPP buys as a private person.
- The phone input mask and the pre-fill of the business fields work only in the classic checkout.

## Next steps

1. [Install the module](install.md).
2. [Set up the module](setup.md).
3. Read the [FAQ](faq.md).
