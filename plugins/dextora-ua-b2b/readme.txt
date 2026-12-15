=== DEXTORA B2B Invoices for WooCommerce ===
Contributors: dextora
Tags: woocommerce, b2b, invoice, ukraine, qr code
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

B2B checkout for WooCommerce stores in Ukraine: EDRPOU and RNOKPP fields with checksum checks and an invoice PDF with the NBU payment QR code.

== Description ==

DEXTORA B2B Invoices for WooCommerce lets companies (ТОВ, ПП) and individual entrepreneurs (ФОП) buy in a WooCommerce store by bank transfer. The buyer enters a tax code at checkout and gets an invoice for payment ("рахунок на оплату") as a PDF with the NBU payment QR code.

The plugin is a module of the free DEXTORA plugin family. It requires the DEXTORA core plugin and WooCommerce.

= What the plugin does =

* Checkbox "I buy as a business" at checkout. It shows the business fields.
* Company name: the standard WooCommerce company field, required for business buyers.
* One tax code field for EDRPOU (8 digits) or RNOKPP (10 digits) with a check digit test on the server.
* Optional VAT payer number field (12 digits, format check only).
* Ukrainian phone check: the number changes to the `+380XXXXXXXXX` format when the billing country is Ukraine.
* Payment method "Invoice for bank transfer". The order goes to "On hold".
* Invoice PDF in Ukrainian: supplier and buyer details, items, totals, amount in words, VAT line, NBU payment QR code.
* Invoice access: thank-you page, My Account, e-mail attachment, buttons on the admin order screen.
* Guest links to the invoice are signed and work for 24 hours. The PDF files are never linked directly.
* Only an administrator can change the supplier bank details. Each change is logged and e-mailed to the site admin.
* Works with the classic checkout and with the block checkout. Supports HPOS.

= What the plugin does not do =

* It does not import bank statements. A shop manager confirms each payment manually.
* It does not make tax invoices (податкова накладна), delivery notes (видаткова накладна) or acts of work.
* It does not send fiscal receipts (PRRO).
* It does not find the company name by its code in public registers.
* The invoice and the QR code support only Ukrainian hryvnia (UAH).

The plugin makes the invoice from the data that you enter. Ask your accountant to check the invoice before you use it.

= Requirements =

* DEXTORA core plugin.
* WordPress 6.5 or later.
* WooCommerce 9.9 or later.
* PHP 7.4 or later with the extensions dom and mbstring. GD is recommended (logo, signature image).
* Store currency for invoices: UAH.

= Documentation and source code =

* User documentation: https://dextora.agency/en/plugins/woocommerce/dextora-ua-b2b/
* Source code and build tools: https://github.com/DEXTORA/wp-plugins

== Installation ==

1. Install and activate the DEXTORA core plugin and WooCommerce.
2. Install this plugin from the Plugins screen, or upload the plugin folder to `/wp-content/plugins/`.
3. Activate the plugin on the Plugins screen.
4. Enter the seller details for the invoice in the module settings.
5. Enable the payment method "Invoice for bank transfer" in WooCommerce > Settings > Payments.

== Frequently Asked Questions ==

= Does the plugin work with the block checkout? =

Yes. The plugin works with the classic checkout and with the block checkout. The phone input formatting works only in the classic checkout. In the block checkout the plugin checks the phone number on the server.

= Why is the invoice in Ukrainian when my site is in English? =

The invoice is a Ukrainian accounting document, so it always uses Ukrainian text. The labels of the checkout fields follow the site language.

= Which currencies does the invoice support? =

Only Ukrainian hryvnia (UAH). The NBU payment QR code supports only UAH. When the store currency is not UAH, the plugin hides the payment method "Invoice for bank transfer" and shows a warning to the admin.

= Does the plugin confirm bank transfer payments automatically? =

No. The plugin does not import bank statements. A shop manager checks the bank account and changes the order status from "On hold" to "Processing".

= Can I add a logo, a signature or a stamp to the invoice? =

Yes. The settings have a logo and an optional signature image (for example a signature or a stamp). Use PNG or JPEG files up to 1 MB and 2000 × 2000 px. The plugin does not accept SVG files.

= Does the QR code send data to a bank or another service? =

No. The plugin makes the QR code on your server and uses no external service. Only the banking app of the buyer opens the data in the QR code.

= Can the plugin make a tax invoice or a delivery note? =

No. The plugin makes only the invoice for payment (рахунок на оплату). It does not make tax invoices, delivery notes, acts of work or fiscal receipts.

= Does the plugin find the company name by its EDRPOU code? =

No. The buyer types the company name.

= Does it work with WPML or Polylang? =

Yes. The file `wpml-config.xml` makes the title, description and instructions of the payment method translatable. The invoice stays in Ukrainian.

= Is the plugin free? =

Yes. All functions are free. There is no Pro version and no locked function. The plugin is GPL-2.0-or-later.

= Where do I get help? =

Use the support forum of the plugin on wordpress.org or the contact form on dextora.agency.

== External services ==

This plugin connects to no external service. The plugin makes the invoice PDF and the QR code on your server. The URL inside the QR code (`bank.gov.ua/qr/…`) is opened only by the banking app of the buyer.

The optional diagnostics check "Invoice files are not public" sends one request to your own site (a probe file in the invoice folder). It runs only when an administrator clicks "Run remote checks".

== Privacy ==

For business orders the plugin stores the EDRPOU or RNOKPP code and the VAT payer number with the order, and the invoice PDF in a private folder. For logged-in customers it saves the last values for the next checkout. The plugin adds a personal data exporter and eraser and a text for the privacy policy guide.

== Changelog ==

= 0.1.0 =
* First test release: business fields with EDRPOU and RNOKPP checks, +380 phone check, payment method "Invoice for bank transfer", invoice PDF with the NBU payment QR code, signed invoice links, audited supplier bank details.
