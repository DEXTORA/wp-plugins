---
title: "Check the NBU payment QR code"
nav_title: "Check the QR code"
description: "Make a test order, scan the NBU payment QR code with a banking app and fix the cases when the invoice has no QR code."
order: 60
updated: "2026-12-15"
applies_to: ">=0.1.0"
---

Do this task after the setup and after each change of the supplier details, the payment purpose or the QR code settings.

The invoice has a payment QR code by the rules of the National Bank of Ukraine (NBU). The buyer scans it in a banking app. The app fills in the recipient, the IBAN, the code, the amount and the payment purpose. The module makes the QR code from the same values as the invoice text.

## Before you start

- The supplier bank details are set. See [Setup](../setup.md).
- The store currency is UAH.
- The payment method **Invoice for bank transfer** is on.

## Steps

1. Place a test order with the payment method **Invoice for bank transfer**.
2. On the thank-you page, click **Download invoice (PDF)**.
3. Open the banking app on your phone.
4. Scan the QR code on the invoice. The text under it is "Скануйте для оплати".
5. Compare the data in the app with the invoice text and the **Payment details** list on the thank-you page.
6. Close the payment in the app. Do not pay.
7. In wp-admin, change the status of the test order to "Cancelled".

## Result

The recipient, the code, the IBAN, the amount and the payment purpose in the app are the same as on the invoice.

## When the invoice has no QR code

The module makes the invoice without the QR code and adds an order note with the cause. The **B2B** box shows "The invoice has no payment QR code. See the order notes." The module never cuts the payment purpose.

| Cause | Fix |
|---|---|
| The payment purpose is longer than 140 characters after the module fills the placeholders. | Make the **Payment purpose** template shorter. |
| The payment purpose or the supplier name has characters that the QR code does not accept, for example `₴` or an emoji. | Remove these characters. |
| The QR code format is 003, and the category and purpose code is empty. | Enter **Category and purpose code (format 003)**, or select format 002. |
| The order is not in UAH. | The QR code supports only UAH. |
| The QR code is off. | Turn on **Print the payment QR code on the invoice**. |

After the fix, [regenerate the invoice](regenerate-invoice.md).

## QR formats

| Format | What it has |
|---|---|
| 002 (default) | Recipient, IBAN, code, amount and payment purpose. |
| 003 | The data of format 002, the invoice number and the validity date. It needs the category and purpose code `CCCC/PPPP` (ISO 20022). Ask your accountant or bank for the code. |

## Related pages

- [Setup](../setup.md)
- [Troubleshooting](../troubleshooting.md)
