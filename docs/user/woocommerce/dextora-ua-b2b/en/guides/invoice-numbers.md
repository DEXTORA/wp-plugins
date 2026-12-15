---
title: "Set the invoice prefix and number"
nav_title: "Invoice numbers"
description: "Set the invoice number prefix and the next invoice number. The module gives each order one number and never repeats a number."
order: 50
updated: "2026-12-15"
applies_to: ">=0.1.0"
---

Do this task before the first invoice, or when you move from another invoice tool.

## How numbering works

- The invoice number is the prefix and the sequence number. For example, the prefix `A-` and the sequence number 15 give `A-15`.
- The module gives the number once per order, at checkout.
- The invoice date is the checkout day in the site time zone.
- A regenerated invoice keeps its number and date.
- The module never uses a number again. The numbers are unique also when many buyers check out at the same time.
- The invoice title is "Рахунок на оплату № X від DD.MM.YYYY".

## Set the prefix

1. Go to **DEXTORA > Modules > DEXTORA B2B Invoices for WooCommerce**.
2. Open the section **Invoice**.
3. In **Invoice number prefix**, enter 0–10 characters. Use only capital Latin letters `A–Z`, digits and `-`.
4. Save the settings.

## Set the next number

The module moves the sequence only up. The next number must be higher than the last issued number.

> [!WARNING]
> Do not start a new sequence at a number that you used in another tool. Two invoices with one number cause problems in your accounting.

1. In the section **Invoice**, find **Next invoice number**.
2. Enter a number that is higher than the last issued number.
3. Save the settings.

## Result

The next invoice order gets the new number. If the number is not higher than the last issued number, the module does not save it.

## Related pages

- [Setup](../setup.md)
- [Regenerate an invoice](regenerate-invoice.md)
