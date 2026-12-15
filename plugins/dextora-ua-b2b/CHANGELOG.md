# Changelog

All notable changes of the `dextora-ua-b2b` plugin. Format: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [0.1.0] - Unreleased

### Added

- Business buyer switch "I buy as a business" in the classic and the block checkout (Additional Checkout Fields API, location "order").
- One tax code field for EDRPOU (8 digits) or RNOKPP (10 digits) with the check digit test on the server; optional VAT payer number field (12 digits, format check).
- Company name required for business buyers; server checks with fixed error texts.
- Ukrainian phone check for the billing country UA: normalised to `+380XXXXXXXXX`; input formatting in the classic checkout.
- Payment method "Invoice for bank transfer": UAH orders only, order status "On hold" (or "Pending payment").
- Ukrainian invoice PDF (dompdf 3.1, Strauss-prefixed, remote/PHP/JavaScript off, temporary chroot per render, DejaVu Sans only) with the NBU payment QR code (format 002 by default, 003 as an option) from the DEXTORA core library.
- Atomic invoice number sequence with an optional prefix; the number is assigned once per order and kept on regeneration.
- Invoice access: thank-you page, My Account, e-mail attachment ("Order on-hold", "Customer invoice / Order details"), admin order box with download, regenerate and send.
- Signed invoice links for guests (HMAC-SHA256, 24 hours), per-IP limit on failed checks, private no-store headers.
- Supplier bank details in an audited settings section that only administrators can change; "Outdated" flag on invoices after a change.
- Orders list column "Tax code" and filter "Business orders".
- Privacy exporter and eraser, privacy policy text, uninstall that keeps order data.
- Diagnostics checks, including a remote check for direct access to the invoice folder.
- `wpml-config.xml` for the gateway texts (WPML, Polylang).
