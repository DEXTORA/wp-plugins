---
title: "Set up DEXTORA B2B for Ukraine"
nav_title: "Setup"
description: "Enter the supplier details, set the checkout fields, the invoice number and the payment purpose, and turn on the invoice payment method."
order: 20
updated: "2026-12-14"
applies_to: "unreleased"
draft: true
---

You set up the module in two places:

- The module screen in the DEXTORA menu: checkout fields, supplier details, invoice settings.
- WooCommerce > Settings > Payments: the payment method "Invoice for bank transfer".

## Step 1: enter the supplier details

The supplier details show on every invoice and go into the QR code.

> [!WARNING]
> Check the IBAN before you save it. A wrong IBAN sends the money of the buyers to another account.

1. Log in as an administrator.
2. Go to DEXTORA > TODO(spec): module screen name.
3. Open the supplier section.
4. Enter the legal name of the seller (max 140 characters).
5. Enter the EDRPOU or RNOKPP of the seller.
6. Enter the IBAN (UA, 29 characters).
7. Enter the bank name.
8. Enter the legal address.
9. Select the VAT status: "not a VAT payer" or "VAT payer".
10. If the seller is a VAT payer, enter the 12-digit VAT payer number.
11. Click "Save".

> [!NOTE]
> Only an administrator can change the supplier name, code, IBAN and bank. A shop manager sees these fields read-only. Each change writes a line to the DEXTORA log and sends an e-mail to the site admin address.

The module checks the tax code check digit and the IBAN (mod-97). It does not save a wrong value.

## Step 2: set the checkout fields

| Setting | Default | What it does |
|---|---|---|
| Business fields | On | Shows the switch "I buy as a business", the company name and the tax code at checkout. |
| VAT payer number field | Off | Shows the optional VAT payer number field for business buyers. |
| Phone check | Validate + mask | "Off", "Validate", or "Validate + mask". The mask works only in the classic checkout. |

## Step 3: set the invoice

| Setting | Default | What it does |
|---|---|---|
| Supplier phone, supplier e-mail | — | Shown on the invoice. |
| Logo | — | PNG or JPEG only. |
| Signature image | — | Optional image of the signature or stamp. PNG or JPEG only. |
| Signatory | — | Position and name of the responsible person. |
| Invoice prefix | — | Up to 10 characters: `A–Z`, `0–9`, `-`. See [Invoice numbers](guides/invoice-numbers.md). |
| Next invoice number | 1 | The next number. A change needs a confirmation. |
| Invoice validity (days) | 3 | The validity period on the invoice. |
| Payment purpose | `Оплата за рахунком № {number} від {date}, {vat}` | Text template. Max 140 characters after the module puts in the values. |
| QR code | On | Adds the NBU payment QR code to the invoice. |
| QR format | 002 | Format 002 or 003 of the NBU QR code. TODO(spec): final default after the bank app test. |
| "Made with DEXTORA" footer | Off | Optional small footer on the PDF. |

## Step 4: turn on the payment method

1. Go to WooCommerce > Settings > Payments.
2. Find "Invoice for bank transfer".
3. Turn the payment method on.
4. Open its settings.
5. Edit the title, the description and the instructions for the customer.
6. Keep the order status after checkout as "On hold".
7. Save the changes.

The payment method shows at checkout only when the order currency is UAH and the order total is more than 0.

## Step 5: check the result

1. Open the invoice preview panel on the module screen.
2. Check the supplier details, the payment purpose and the QR code.
3. Follow the steps in [Check the QR code](guides/check-qr-code.md).

## Related pages

- [Confirm a payment](guides/confirm-payment.md)
- [Troubleshooting](troubleshooting.md)
