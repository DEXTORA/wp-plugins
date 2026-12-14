---
title: "Check the NBU payment QR code"
nav_title: "Check the QR code"
description: "Preview the invoice, scan the NBU payment QR code with a banking app and fix the cases when the invoice has no QR code."
order: 60
updated: "2026-12-14"
applies_to: "unreleased"
draft: true
---

The invoice has a payment QR code by the rules of the National Bank of Ukraine (NBU). The buyer scans it in a banking app. The app fills in the recipient, the IBAN, the code, the amount and the payment purpose.

## Preview and scan

1. Go to DEXTORA > TODO(spec): module screen name.
2. Open the invoice preview panel. The panel uses sample order data.
3. Open the banking app on your phone.
4. Scan the QR code on the preview.
5. Compare the data in the app with the invoice text.
6. Close the payment in the app. Do not pay.

The text on the invoice and the data in the QR code must be the same.

## When the invoice has no QR code

| Cause | What the module does | Fix |
|---|---|---|
| The order currency is not UAH | The NBU QR code supports only UAH. The invoice payment method is hidden. | Sell in UAH for invoice orders. |
| The QR data is too long | The module does not cut the payment purpose. It makes the invoice without the QR code and shows an admin error. | Make the payment purpose or the supplier name shorter. |
| The QR code is off | No QR code. | Turn on the QR code setting. |

## QR formats

The module supports the NBU formats 002 and 003. The default is 002. TODO(spec): the final default after the test with banking apps.

## Related pages

- [Setup](../setup.md)
- [Troubleshooting](../troubleshooting.md)
