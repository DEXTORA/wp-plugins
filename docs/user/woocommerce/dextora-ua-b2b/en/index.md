---
title: "DEXTORA B2B for Ukraine: overview"
nav_title: "Overview"
description: "Business fields with EDRPOU and RNOKPP checks, a +380 phone check and a Ukrainian invoice PDF with the NBU payment QR code for WooCommerce."
order: 1
updated: "2026-12-14"
applies_to: "unreleased"
draft: true
---

> [!NOTE]
> This module is planned. This page describes the planned version 1.0. There is no release yet.

## The problem

Ukrainian shops sell to companies (ТОВ, ПП) and to individual entrepreneurs (ФОП). These buyers must enter a tax code at checkout. They also need an invoice ("рахунок на оплату") to pay by bank transfer.

## What the module does

| Function | Description |
|---|---|
| Business buyer switch | A checkbox "I buy as a business" at checkout. It shows the business fields. |
| Company name | The standard WooCommerce company field. Required when the switch is on. |
| Tax code | One field for EDRPOU (8 digits) or RNOKPP (10 digits). The module checks the check digit. |
| VAT payer number | Optional field, 12 digits. The module checks the format only. |
| Phone check | When the billing country is Ukraine, the module checks the number and changes it to the `+380XXXXXXXXX` format. |
| Payment method "Invoice for bank transfer" | The order goes to "On hold". The customer gets the invoice PDF. |
| Invoice PDF | Supplier and buyer details, items, totals, amount in words, VAT line, NBU payment QR code. |
| Invoice access | Thank-you page, My Account, e-mail attachment, button on the admin order screen. |

The module works with the classic checkout and with the block checkout.

## Requirements

- The DEXTORA core plugin ([install the core](../../dextora/en/install.md)).
- WordPress 6.5 or later.
- WooCommerce 9.9 or later.
- PHP 7.4 or later.
- The shop currency for invoices: Ukrainian hryvnia (UAH).

## Limits of version 1.0

- The module does not import bank statements. A shop manager confirms each payment manually.
- The module does not make tax invoices (податкова накладна), delivery notes (видаткова накладна) or acts of work.
- The module does not send fiscal receipts (PRRO).
- The module does not find the company name by its code in public registers.
- The invoice and the QR code support only UAH.

## Next steps

1. [Install the module](install.md).
2. [Set up the module](setup.md).
3. Read the [FAQ](faq.md).
