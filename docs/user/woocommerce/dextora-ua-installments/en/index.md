---
title: "DEXTORA Installments for WooCommerce: overview"
nav_title: "Overview"
description: "Planned module: PrivatBank and monobank installments in WooCommerce, one payment method per bank and a monthly payment widget."
order: 1
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

> [!NOTE]
> This module is planned. It is not released and it is not on wordpress.org. This page describes the planned functions from the module specification.

## Problem

Ukrainian banks give "pay in parts" products to online shops. Each bank has its own API, its own statuses and its own confirmation flow. The shop needs one place to take these payments and to confirm the bank orders.

## What the module does

| Function | Description |
|---|---|
| Payment methods | One WooCommerce payment method for each bank, each with its own switch. Classic checkout and block checkout. |
| Parts selector | The shopper selects the number of parts at checkout. The allowed range is set for each bank and each product. |
| Product page widget | Shows "from X ₴ × N" for each bank. The module calculates the amount on the site, without a bank request. |
| Eligibility rules | Minimum and maximum order amount, allowed categories, excluded products, maximum parts for each product. |
| Confirm and reject | When the bank waits for the shop, the manager confirms or rejects the order on the order screen. |
| Status updates | The module receives signed bank messages and also checks the order state on a schedule. |
| Refunds | Full and partial refunds, where the bank API supports them. |

## Banks

| Bank | Product | In the first version |
|---|---|---|
| PrivatBank | "Оплата частинами" (PP), "Миттєва розстрочка" (II) | Yes |
| monobank | "Покупка частинами" | Yes |
| A-Bank | Installments for online shops | No. The bank has no public API documentation. A-Bank is not in v1 while it has no public API. |

## Requirements

| Item | Minimum |
|---|---|
| WordPress | 6.5 |
| WooCommerce | 9.9 |
| PHP | 7.4 |
| Plugins | DEXTORA core ([install the core](../../dextora/en/install.md)), WooCommerce |
| Store currency | Ukrainian hryvnia (UAH) |
| Bank | A merchant agreement with the bank, the store ID and the secret from the bank |

## Limits

Not included in this version:

- Bank commission display or a price markup.
- "Instant installment" products of other banks.
- monobank QR cart flows.
- A-Bank.

The widget does not show interest or fees, because the bank and its program set them. The shopper sees the final terms in the bank app.

## Next step

[Install the module](install.md).
