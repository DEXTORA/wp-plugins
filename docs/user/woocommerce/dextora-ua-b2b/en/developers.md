---
title: "DEXTORA B2B Invoices for WooCommerce for developers"
nav_title: "Developers"
description: "Hooks, order and customer meta keys, checkout field ids, options, the invoice folder constant and the admin actions of the B2B module."
order: 90
updated: "2026-12-15"
applies_to: ">=0.1.0"
---

> [!NOTE]
> Version 0.1.0 is a test release (0.x). Names can change before version 1.0.

## Hooks

| Hook | Type | Arguments | Use |
|---|---|---|---|
| `dextora_ua_b2b_invoice_unit` | filter | `string $unit`, `WC_Order_Item_Product $item` | Unit of a product line on the invoice. Default: `шт.` or the product attribute `unit`. |
| `dextora_ua_b2b_invoice_generated` | action | `WC_Order $order`, `string $path` | Runs after the module makes the invoice PDF. |
| `dextora_ua_b2b_build_invoice` | Action Scheduler action | `int $order_id` | Background build of the invoice. Group `dextora-ua-b2b`. |

> [!WARNING]
> Do not link or publish the `$path` of `dextora_ua_b2b_invoice_generated`. It is the private path of the invoice file.

```php
add_filter( 'dextora_ua_b2b_invoice_unit', function ( $unit, $item ) {
	$product = $item->get_product();
	return ( $product && $product->is_virtual() ) ? 'посл.' : $unit;
}, 10, 2 );
```

## Order meta

The module writes the same canonical keys for classic and block orders. Read only these keys. Use the `WC_Order` CRUD API (HPOS-safe).

| Key | Value |
|---|---|
| `_dextora_b2b_is_business` | `yes` or `no` |
| `_dextora_b2b_tax_code` | EDRPOU or RNOKPP, digits as a string |
| `_dextora_b2b_vat_number` | VAT payer number, 12 digits as a string |
| `_dextora_b2b_invoice_number` | Invoice number: prefix and sequence number |
| `_dextora_b2b_invoice_date` | Invoice date, `Y-m-d` |
| `_dextora_b2b_invoice_file` | File name of the PDF only |
| `_dextora_b2b_payee_hash` | Hash of the supplier details at the invoice build (for the "Outdated" flag) |
| `_dextora_b2b_order_hash` | Hash of the order data at the invoice build (for the "Outdated" flag) |
| `_dextora_b2b_qr_error` | Cause when the invoice has no QR code |

Keep tax codes as strings: an EDRPOU code can start with zeros.

## Customer meta

User meta for the pre-fill in the classic checkout: `_dextora_b2b_is_business`, `_dextora_b2b_tax_code`, `_dextora_b2b_vat_number`.

## Checkout fields

| Checkout | Field keys |
|---|---|
| Classic | `dextora_ua_b2b_is_business`, `dextora_ua_b2b_tax_code`, `dextora_ua_b2b_vat_number` |
| Block (Additional Checkout Fields API, location `order`) | `dextora-ua-b2b/is-business`, `dextora-ua-b2b/tax-code`, `dextora-ua-b2b/vat-number` |

WooCommerce also keeps its own copy of the block field values under `_wc_other/<id>`. The company name is the core field `billing_company`.

## Options

| Option | Value |
|---|---|
| `dextora_ua_b2b_settings` | Module settings |
| `dextora_ua_b2b_secrets` | Secrets of the module (key of the invoice links) |
| `dextora_ua_b2b_invoice_seq` | Last issued invoice number |
| `dextora_ua_b2b_storage` | Invoice storage data |

The module settings use the DEXTORA core settings route `dextora/v1/modules/ua-b2b/settings`.

## Payment gateway

Gateway id: `dextora_ua_b2b_invoice`.

## Invoice folder

Default: `wp-content/uploads/dextora-ua-b2b/<random>/<random>.pdf`, with the deny files `index.php`, `.htaccess` and `web.config`.

To keep the files outside the web root, set the constant in `wp-config.php`:

```php
define( 'DEXTORA_UA_B2B_INVOICE_DIR', '/home/example/private/invoices' );
```

## Invoice download URL

```text
?dextora-ua-b2b-invoice=<order id>&exp=<unix time>&sig=<signature>
```

- A link is valid for 24 hours. The order key is never in the link.
- The logged-in order customer and users with `edit_shop_orders` download without a signature.
- After 20 failed checks from one IP address in 10 minutes, the module answers 429.
- The response is the PDF as an attachment with `Cache-Control: private, no-store`, `noindex` and `X-LiteSpeed-Cache-Control: no-cache`.

Do not build this URL yourself. The module makes it on the thank-you page and in My Account.

## Admin actions

The **B2B** box sends `admin-post.php` requests with a nonce. Each action needs `edit_shop_orders`.

| Action | What it does |
|---|---|
| `dextora_ua_b2b_download` | Downloads the invoice PDF. |
| `dextora_ua_b2b_regenerate` | Makes a new PDF with the same number. |
| `dextora_ua_b2b_send` | Sends the "Customer invoice / Order details" e-mail with the PDF. |

The module has no REST routes of its own and no AJAX actions.

## Uninstall

The uninstall deletes the module settings, the secrets, the number sequence, the storage option, the locks, the rate-limit transients and the scheduled builds. It keeps the order meta and the order notes. It deletes the invoice PDF files only when "Delete generated invoice files on uninstall" is on. It deletes only its own `.pdf` files with random names and never follows links.
