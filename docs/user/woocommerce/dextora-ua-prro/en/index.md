---
title: "DEXTORA PRRO for WooCommerce: overview"
nav_title: "Overview"
description: "Fiscal receipts for WooCommerce orders through Checkbox or Vchasno.Kasa: sale and return receipts, shifts, UKTZED codes and excise marks."
order: 1
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

> [!NOTE]
> This module is planned. It is not released and it is not on wordpress.org. This page describes the planned functions from the specification.

## The problem

Ukrainian online stores that take card or cash payments must issue fiscal receipts through a software cash register (PRRO). The module creates these receipts for WooCommerce orders through a PRRO provider: Checkbox or Vchasno.Kasa.

The module is not a PRRO itself. The provider signs the receipt and sends it to the tax service.

## What the module does

| Function | Description |
|---|---|
| Provider connection | Checkbox or Vchasno.Kasa. Test mode for both providers. |
| Shifts | The module opens the shift with the first receipt or on a schedule. The module closes the shift on a schedule or with a button. |
| Sale receipt | The module creates a receipt after an order event: payment complete or a selected status. |
| Return receipt | The module creates a return receipt when you refund an order. For a partial refund, the receipt has only the refunded lines and amounts. |
| Payment types | For each WooCommerce payment method, you select a type: cash or cashless. |
| Tax codes | Per product, per category and a default code. The module gets the list of codes from the provider. |
| UKTZED code | A field on each product and variation. |
| Excise marks | For each order line with excise goods. |
| Receipt for the customer | The receipt link on the thank-you page, in e-mails and in My Account. The receipt goes to the customer e-mail. |
| Receipt queue | The module checks the status of each receipt. A retry never creates a second receipt for the same order event. |

All functions are free, including UKTZED codes, tax codes and excise marks.

The customer fills in nothing at checkout. So the module works with the classic checkout and with the block checkout.

## Requirements

- The DEXTORA core plugin ([install the core](../../dextora/en/install.md)).
- WordPress 6.5 or later.
- WooCommerce 9.9 or later.
- PHP 7.4 or later.
- The store's own account with one provider:
  - Checkbox: a cash register license key and cashier credentials;
  - Vchasno.Kasa: a proxy token and a device in Device Manager. Device Manager must be online.

## What data the module sends to the provider

The module sends data with each receipt, shift or status request:

- order lines: names, codes, prices, quantities, taxes;
- payment types and card details from the payment method (masked);
- the customer e-mail or phone, when receipt delivery to the customer is on.

## Limits of the first version

- Do cash in, cash out and X-reports in the provider app.
- Offline mode: the module relies on the provider's own offline mode.
- The module supports only Checkbox and Vchasno.Kasa.
- The module does not connect directly to the fiscal server of the tax service.
- Gift cards and store credit: TODO(spec).

## Next steps

1. [Install the module](install.md).
2. [Set up the module](setup.md).
3. Read the [FAQ](faq.md).
