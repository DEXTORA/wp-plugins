---
title: "DEXTORA B2B Invoices for WooCommerce: changelog"
nav_title: "Changelog"
description: "Changes of DEXTORA B2B Invoices for WooCommerce in each version. Version 0.1.0 is the first test release."
order: 99
updated: "2026-12-15"
applies_to: ">=0.1.0"
---

## 0.1.0 — test release

### Added

- Add the business buyer switch "I buy as a business" to the classic and the block checkout.
- Add one tax code field for EDRPOU (8 digits) or RNOKPP (10 digits) with the check digit test.
- Add the optional VAT payer number field (12 digits).
- Make the company name required for business buyers.
- Add the Ukrainian phone check for the billing country Ukraine. The number changes to `+380XXXXXXXXX`. The classic checkout has an input mask.
- Add the payment method "Invoice for bank transfer" for UAH orders. The order goes to "On hold" or "Pending payment".
- Add the Ukrainian invoice PDF with the NBU payment QR code (format 002 by default, format 003 as an option).
- Add invoice numbers with an optional prefix. Each order gets one number. A regenerated invoice keeps its number.
- Add invoice access on the thank-you page, in My Account, in the "Order on-hold" and "Customer invoice / Order details" e-mails and in the **B2B** box of the order screen.
- Add invoice links for guests that are valid for 24 hours, with a limit on failed checks.
- Add the supplier bank details that only administrators can change, and the "Outdated" flag on invoices after a change.
- Add the column "Tax code" and the filter "Business orders" to the orders list.
- Add the privacy exporter and eraser, and the privacy policy text.
- Add an uninstall that keeps the order data.
- Add diagnostics checks, with a remote check for direct access to the invoice folder.
- Add the translation config for the payment method texts (WPML, Polylang).
