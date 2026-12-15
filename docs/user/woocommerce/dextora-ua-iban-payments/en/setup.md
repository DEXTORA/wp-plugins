---
title: "Set up DEXTORA IBAN Payments for WooCommerce"
nav_title: "Setup"
description: "Enter the recipient details, the payment reference and purpose, connect the banks and set the matching rules and the payment term."
order: 20
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

> [!NOTE]
> The labels on this page are planned labels. The final labels come with the module code: TODO(spec).

## Open the settings

1. Go to **DEXTORA > Modules**.
2. Click **Settings** on the **DEXTORA IBAN Payments for WooCommerce** card.

## Recipient details

| Setting | What it does |
|---|---|
| Recipient name | The name that the buyer sees in the payment details. |
| Recipient code | EDRPOU or RNOKPP of the recipient. |
| IBAN | The account that receives the payments. |
| Bank name | The name of the recipient bank. |

When DEXTORA B2B Invoices for WooCommerce is active, the module takes the default values from its settings.

## Payment reference and purpose

| Setting | Default | Rule |
|---|---|---|
| Reference format | `DX-{order}-{check}` | Keep it short. Use only the letters A–Z and digits, because bank apps can change the letter case or the alphabet. |
| Payment purpose | `Оплата замовлення {reference}, без ПДВ` | Max 140 characters. This is the limit of the QR code field. |

The reference has a check character. It does not use characters that look alike, for example 0 and O, or 1 and I.

## Bank connections

Connect one bank or both banks:

- [Connect monobank](guides/connect-monobank.md)
- [Connect PrivatBank](guides/connect-privatbank.md)

| Setting | Default | What it does |
|---|---|---|
| Check interval | 15 minutes | How often the module requests the statement: 5, 15 or 30 minutes. The monobank limit of one request in 60 seconds always applies. |

## Matching rules

| Setting | Default | What it does |
|---|---|---|
| Matching rules | Exact amount, reference required | The module marks an order as paid only when the amount is exact and the purpose has the reference. |
| Match B2B orders by amount and payer EDRPOU | The payment goes to the review queue | For B2B orders without a reference in the purpose. |

All other cases go to the review queue. See [Review unmatched payments](guides/review-queue.md).

## Payment term and data retention

| Setting | Default | What it does |
|---|---|---|
| Days to pay | 5 | After this number of calendar days, an unpaid order changes to "Cancelled". |
| Reminder e-mail | TODO(spec) | Sends a reminder to the buyer before the order is cancelled. |
| Transaction retention | 90 days | The module deletes stored incoming transactions after this period. |

## Next steps

- [Connect monobank](guides/connect-monobank.md)
- [Connect PrivatBank](guides/connect-privatbank.md)
