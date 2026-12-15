---
title: "Set up DEXTORA B2B Invoices for WooCommerce"
nav_title: "Setup"
description: "Enter the supplier bank details, set the checkout fields, the invoice and the QR code, and turn on the invoice payment method."
order: 20
updated: "2026-12-15"
applies_to: ">=0.1.0"
---

You set up the module in two places:

- **DEXTORA > Modules > DEXTORA B2B Invoices for WooCommerce**: checkout fields, supplier details, invoice, QR code, e-mails, data.
- **WooCommerce > Settings > Payments**: the payment method **Invoice for bank transfer (DEXTORA)**.

> [!NOTE]
> The module settings screen is part of the DEXTORA admin screens. These screens come with the DEXTORA admin interface in a later core release. Until then, the module settings are saved through the DEXTORA REST route `dextora/v1/modules/ua-b2b/settings`.

## Step 1: enter the supplier bank details

The supplier details show on every invoice and go into the QR code.

> [!WARNING]
> Check the IBAN before you save it. A wrong IBAN sends the money of the buyers to another account.

1. Log in as an administrator.
2. Go to **DEXTORA > Modules > DEXTORA B2B Invoices for WooCommerce**.
3. Open the section **Supplier bank details**.
4. In **Supplier legal name**, enter the legal name of the seller. Use max 140 characters and no line breaks.
5. In **Supplier EDRPOU or RNOKPP**, enter 8 digits (EDRPOU) or 10 digits (RNOKPP).
6. In **Supplier IBAN**, enter the Ukrainian IBAN: `UA` and 27 characters.
7. In **Bank name**, enter the name of the bank.
8. Save the settings.

The module checks the check digit of the code and the IBAN (mod-97). It does not save a wrong value.

> [!NOTE]
> Only an administrator can change the supplier bank details. A shop manager sees them read-only. Each change writes a line to the DEXTORA log. It also sends an e-mail to the site admin address with the last 4 characters of the old and the new IBAN. Open invoices then show "Outdated".

## Step 2: enter the supplier address and contacts

Section **Supplier address and contacts**:

| Setting | Default | What it does |
|---|---|---|
| **Legal address** | — | Address on the invoice. Max 300 characters. |
| **VAT status** | Not a VAT payer | "Not a VAT payer" or "VAT payer". |
| **VAT payer number** | — | 12 digits. Required when the VAT status is "VAT payer". |
| **Phone on the invoice** | — | Phone of the supplier on the invoice. |
| **E-mail on the invoice** | — | E-mail of the supplier on the invoice. |

## Step 3: set the checkout fields

Section **Checkout fields**:

| Setting | Default | What it does |
|---|---|---|
| **Business fields at checkout** | On | Adds the switch **I buy as a business**, the tax code field and the company name check. |
| **VAT payer number field** | Off | Adds the optional field for the 12-digit VAT payer number. |
| **Ukrainian phone check** | Check the number and show an input mask | "Off", "Check the number", or "Check the number and show an input mask". Only for the billing country Ukraine. The input mask works only in the classic checkout. |

## Step 4: set the invoice

Section **Invoice**:

| Setting | Default | What it does |
|---|---|---|
| **Logo** | — | PNG or JPEG, max 1 MB and 2000 × 2000 px. SVG is not accepted. |
| **Signature or stamp image** | — | Optional. PNG or JPEG, max 1 MB and 2000 × 2000 px. This image is public on your site. Anyone with the link can copy it. |
| **Responsible person** | — | Position and name, for example "Director Ivan Petrenko". The invoice shows it after "Виписав(ла)". |
| **Invoice number prefix** | — | 0–10 characters: capital Latin letters `A–Z`, digits and `-`. See [Invoice numbers](guides/invoice-numbers.md). |
| **Next invoice number** | 1 | Must be higher than the last issued number. |
| **Invoice valid for (days)** | 3 | 1–365 days. The invoice shows the validity date. |
| **Payment purpose** | `Оплата за рахунком № {number} від {date}, {vat}` | Only the placeholders `{number}`, `{date}` and `{vat}`. Max 140 characters after the module fills the placeholders. The module checks the length with the longest values. |
| **Show "Made with DEXTORA" at the bottom of the invoice** | Off | Optional small footer on the PDF. |

## Step 5: set the QR code

Section **NBU payment QR code**:

| Setting | Default | What it does |
|---|---|---|
| **Print the payment QR code on the invoice** | On | Adds the NBU payment QR code to the invoice. |
| **QR code format** | 002 | Format 002 or 003. Format 003 adds the invoice number and the validity date. |
| **Category and purpose code (format 003)** | — | ISO 20022 codes as `CCCC/PPPP`. Required for format 003. There is no default value. Ask your accountant or bank. |

## Step 6: set the e-mails and the data

| Setting | Default | What it does |
|---|---|---|
| **Attach the invoice to the "Order on-hold" e-mail** | On | The "Order on-hold" e-mail has the invoice PDF. |
| **Attach the invoice to the "Order details" e-mail** | On | The "Customer invoice / Order details" e-mail has the invoice PDF. |
| **Delete generated invoice files on uninstall** | Off | When on, the uninstall deletes the invoice PDF files. Order data stays: it is part of your accounting records. |

## Step 7: turn on the payment method

1. Go to **WooCommerce > Settings > Payments**.
2. Find **Invoice for bank transfer (DEXTORA)**.
3. Open its settings.
4. Select **Enable the invoice for bank transfer**.
5. Edit **Title**, **Description** and **Instructions**. The instructions show on the thank-you page and in the order e-mails.
6. In **Order status after checkout**, keep "On hold" or select "Pending payment".
7. Save the changes.

The payment method is off by default. It shows at checkout only when the store currency is UAH and the cart total is more than 0. When the store currency is not UAH, the settings screen shows a warning.

## Step 8: check the result

1. Go to **Tools > Site Health**.
2. Make sure that the DEXTORA B2B checks pass. See [Troubleshooting](troubleshooting.md) for each check.
3. Follow the steps in [Check the QR code](guides/check-qr-code.md).

## Related pages

- [Confirm a payment](guides/confirm-payment.md)
- [Compatibility with other plugins](guides/compatibility.md)
- [Troubleshooting](troubleshooting.md)
