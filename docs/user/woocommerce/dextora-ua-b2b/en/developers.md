---
title: "DEXTORA B2B for Ukraine for developers"
nav_title: "Developers"
description: "Checkout field ids, order meta keys, the invoice download URL, the shared validators and the invoice number option of the B2B module."
order: 90
updated: "2026-12-14"
applies_to: "unreleased"
draft: true
---

> [!NOTE]
> The module is planned. Names can change before version 1.0.

## Block checkout fields

The module registers these fields with the WooCommerce Additional Checkout Fields API:

| Field id | Type | Rule |
|---|---|---|
| `dextora-ua-b2b/is-business` | checkbox | Business buyer switch |
| `dextora-ua-b2b/tax-code` | text | Required and visible only when `is-business` is on |
| `dextora-ua-b2b/vat-number` | text | Optional, visible only when `is-business` is on |

The company name is the core field `billing_company`.

## Order meta

The module writes the same canonical keys for classic and block orders. Read only these keys. Use the `WC_Order` CRUD API (HPOS-safe).

| Key | Value | Personal data |
|---|---|---|
| `_dextora_b2b_is_business` | yes / no | no |
| `_dextora_b2b_tax_code` | EDRPOU or RNOKPP, digits as a string | RNOKPP: yes |
| `_dextora_b2b_vat_number` | VAT payer number | yes for ФОП |
| `_dextora_b2b_invoice_number` | invoice number | no |
| `_dextora_b2b_invoice_date` | invoice date | no |
| `_dextora_b2b_invoice_file` | relative path of the PDF | no |

The customer meta has the same keys for pre-fill. Keep tax codes as strings: EDRPOU can start with zeros.

## Options

| Option | Value |
|---|---|
| `dextora_ua_b2b_invoice_seq` | Next invoice number |

## Invoice download URL

```text
?dextora-ua-b2b-invoice=<order id>&exp=<unix time>&sig=<signature>
```

- Guests: the signature is an HMAC with a module secret. The link expires.
- Logged-in users: the user is the order customer, or has `edit_shop_orders`.
- There is no direct file URL.
- Do not build this URL yourself. TODO(spec): public function for the download URL.

## Shared validators

The validators are in the core library:

```php
dextora()->validate()->edrpou( $code );
dextora()->validate()->rnokpp( $code );
dextora()->validate()->iban_ua( $iban );
dextora()->validate()->phone_ua( $phone );
```

## Hooks

TODO(spec): list of the public hooks of the module. Hook names follow the pattern `dextora_ua_b2b_<event>`.

## Uninstall

The uninstall removes the module options, secrets, transients and scheduled actions. It keeps the order meta and the order notes: they are accounting records of the shop.
