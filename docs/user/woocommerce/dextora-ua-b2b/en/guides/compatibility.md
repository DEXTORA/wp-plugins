---
title: "Compatibility with other plugins"
nav_title: "Compatibility"
description: "How the module works with WPML, Polylang, multi-currency plugins, checkout field editors, other PDF invoice plugins and page caches."
order: 70
updated: "2026-12-15"
applies_to: ">=0.1.0"
---

This page tells what the module does when other plugins are on the site. Read it before you add the module to a shop with these plugins.

## WPML and Polylang

- The file `wpml-config.xml` declares the title, the description and the instructions of the payment method as admin texts. Translate them in the string translation of WPML or Polylang.
- The checkout labels follow the site language.
- The invoice is always in Ukrainian. It is an accounting document.

## Multi-currency plugins

- The payment method **Invoice for bank transfer** shows only when the store currency is UAH.
- The invoice and the QR code use the stored order total and the order currency.
- When an order is not in UAH, the invoice has no QR code, and an order note gives the cause.

## Checkout field editors

- The module fields have unique keys that start with `dextora_ua_b2b_`.
- The module does not change other checkout fields.
- Exception: the module keeps the company field visible when a setting hides it, for example the WooCommerce settings in the Customizer.

## PDF Invoices & Packing Slips for WooCommerce

- The module makes its own document and keeps its own files.
- The two plugins share no hooks.
- Both PDF files can be attached to the same e-mail.

## LiteSpeed Cache and other page caches

- WooCommerce rules keep the checkout, the thank-you page and My Account out of the page cache.
- The invoice download sends no-cache headers, also `X-LiteSpeed-Cache-Control: no-cache`.

If a cache still stores the invoice download, add the query string `dextora-ua-b2b-invoice` to the list "Do Not Cache Query Strings" of LiteSpeed Cache.

## Related pages

- [Setup](../setup.md)
- [Troubleshooting](../troubleshooting.md)
