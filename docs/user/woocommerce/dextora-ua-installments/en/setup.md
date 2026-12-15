---
title: "Set up DEXTORA Installments for WooCommerce"
nav_title: "Setup"
description: "Connect PrivatBank and monobank, set the parts and amount limits, the eligibility rules, the confirm mode and the product page widget."
order: 20
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

> [!NOTE]
> The labels on this page are planned labels. The final labels come with the module code: TODO(spec).

## Before you start

- Get a merchant agreement with each bank that you want to use.
- Get the store ID and the secret from each bank. PrivatBank gives a password. monobank gives a store secret.
- For tests, get the test data from the bank documentation.

## Open the settings

1. Go to **DEXTORA > Modules**.
2. Click **Settings** on the **DEXTORA Installments for WooCommerce** card.
3. Open the tab of the bank.

## Bank settings

Each bank tab has these settings:

| Setting | What it does |
|---|---|
| Enable | Turns on the payment method of this bank. |
| Mode | **Test** or **Live**. In test mode, the module screens and each test order show a banner. |
| Store ID | PrivatBank `storeId` or monobank `store-id`. |
| Secret | PrivatBank password or monobank store secret. The core keeps it encrypted. |
| Minimum parts, maximum parts | The range of parts that the shopper can select. Use values within the bank limits: TODO(spec). |
| Minimum amount, maximum amount | The order amount range for this method. Use values within the bank limits: TODO(spec). |
| Categories, excluded products | The products that can use this method. |
| Merchant type | **PP** or **II**. PrivatBank only. |
| Confirm mode | **Manual**, or **On status "Completed"**. When the shop confirms an order that waits for the shop. Default: TODO(spec). |

> [!WARNING]
> Set the mode to **Live** before you take real orders. In test mode, the module uses the bank test environment, and the shopper does not pay.

## Common settings

| Setting | What it does |
|---|---|
| Widget | Shows or hides the monthly payment widget. |
| Widget position | **After price** or **After add-to-cart**. |
| Order status after bank approval | The order status after the bank approves the payment. Default: **Processing**. |

## Callback URLs

The bank sends status messages to these URLs. The module screen shows the full URLs.

| Bank | URL |
|---|---|
| PrivatBank | `https://<your-site>/?wc-api=dextora_inst_privatbank` |
| monobank | `https://<your-site>/?wc-api=dextora_inst_monobank` |

PrivatBank sends its messages from the network `217.117.76.0/24`. If your firewall blocks incoming requests, allow this network. The module does not rely on the IP address. It checks the signature of each message.

## Phone number for monobank

monobank needs the shopper's phone number in the format `+380…`. The module reads the billing phone at checkout. It shows an error when the number is not a Ukrainian mobile number.

## Next steps

- [Confirm or reject an order](guides/confirm-order.md)
- [Show the monthly payment widget](guides/product-widget.md)
- [Refund an installment order](guides/refund.md)
