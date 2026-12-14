---
title: "Set the invoice prefix and number"
nav_title: "Invoice numbers"
description: "Set the invoice prefix and the next invoice number. The module gives each order one number and never repeats a number."
order: 50
updated: "2026-12-14"
applies_to: "unreleased"
draft: true
---

## How numbering works

- The module gives the invoice number once per order, at the first invoice.
- A regenerated invoice keeps its number.
- The module does not give the same number twice, also when many buyers check out at the same time.
- The full number is the prefix plus the sequence number. TODO(spec): exact number format on the invoice.

## Set the prefix

1. Go to DEXTORA > TODO(spec): module screen name.
2. Find "Invoice prefix".
3. Enter up to 10 characters. Use only `A–Z`, `0–9` and `-`.
4. Click "Save".

## Set the next number

Change the next number only when you start a new sequence, for example when you move from another invoice tool.

> [!WARNING]
> Do not set a number that you already used. Two invoices with one number cause problems in your accounting.

1. Find "Next invoice number".
2. Enter the new number.
3. Confirm the change.
4. Click "Save".

The module screen shows the status of the number sequence.

## Related pages

- [Setup](../setup.md)
- [Regenerate an invoice](regenerate-invoice.md)
