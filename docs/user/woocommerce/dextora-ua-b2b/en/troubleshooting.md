---
title: "Troubleshooting DEXTORA B2B for Ukraine"
nav_title: "Troubleshooting"
description: "Fix tax code errors, a missing invoice payment method, an invoice without a QR code, outdated invoices and invoice link errors."
order: 85
updated: "2026-12-14"
applies_to: "unreleased"
draft: true
---

## Checkout

| Symptom | Cause | Fix |
|---|---|---|
| The checkout shows an error under the tax code | The code does not have 8 or 10 digits, or the check digit is wrong. | Ask the buyer to check the code. The module removes spaces and dashes before the check. |
| The checkout shows an error under the phone | The billing country is Ukraine and the number does not have 9 digits after `+380`. | Ask the buyer to enter the full number. |
| The company name is required | The switch "I buy as a business" is on. | Enter the company name, or turn off the switch. |
| The payment method "Invoice for bank transfer" does not show | The order currency is not UAH, the order total is 0, or the payment method is off. | Check the currency and the setting in WooCommerce > Settings > Payments. |

## Invoice

| Symptom | Cause | Fix |
|---|---|---|
| The invoice has no QR code | The QR data is too long, the currency is not UAH, or the QR code is off. | See [Check the QR code](guides/check-qr-code.md). |
| The "B2B" box shows "outdated" | The order or the supplier details changed after the invoice. | [Regenerate the invoice](guides/regenerate-invoice.md). |
| The customer did not get the PDF in the e-mail | The attachment is off for this e-mail. | Turn on the attachment for the "Order on-hold" or "Customer invoice" e-mail. TODO(spec): setting label. |
| The settings do not save the supplier name | The name is longer than 140 characters. | Make the name shorter. 140 characters is the limit of the QR field. |

## Access

| Symptom | Cause | Fix |
|---|---|---|
| A shop manager cannot change the supplier details | Only an administrator can change the supplier name, code, IBAN and bank. | Log in as an administrator. |
| The invoice link does not open | The link has an expiry time. TODO(spec): expiry time (proposal: 24 hours). | Open the order again on the thank-you page or in My Account. The page makes a new link each time. |
| The invoice link gives the error 429 | Too many failed tries from one IP address. | Wait, then try again with a new link. |
| Diagnostics warns about the invoice folder | The server shows invoice files without the download check. | Ask your host to block direct access to the folder `wp-content/uploads/dextora-ua-b2b/`. |

## Get help

1. Go to the DEXTORA diagnostics screen.
2. Click "Copy support report".
3. Paste the report into your message to the support forum on wordpress.org.

The report has versions, check results and the last log lines without secrets. The module sends nothing automatically.
