---
title: "Set up DEXTORA PRRO for WooCommerce"
nav_title: "Setup"
description: "Connect Checkbox or Vchasno.Kasa, select the receipt event, payment types, tax codes, the shift mode and the test mode."
order: 20
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

The field names below are planned names. They can change with the module code.

## Connect the provider

1. Go to **DEXTORA > Modules**.
2. Click **Settings** on the module card.
3. In the **Provider** field, select Checkbox or Vchasno.Kasa.
4. Enter the connection data (see the tables below).
5. Turn on **Test mode** for the first checks.
6. Save the settings.
7. Click **Test connection**.

> [!WARNING]
> Do not give the cashier credentials to other people. With these credentials, a person can create fiscal documents for the store.

The module keeps keys, passwords and tokens in the encrypted storage of the DEXTORA core. The screen shows only the last characters. You can also set a secret as a constant in `wp-config.php`. Constant names: TODO(spec).

### Checkbox

| Setting | What to enter |
|---|---|
| Cash register license key | The cash register key from the Checkbox cabinet. |
| Cashier login and password | The cashier sign-in data. |
| Cashier PIN code | Instead of the login and password. Works together with the cash register license key. |

### Vchasno.Kasa

| Setting | What to enter |
|---|---|
| Proxy token | The token from the cabinet page "Адміністрування DM". |
| Device | The device name in Device Manager. |

For Vchasno.Kasa, the module works through the cloud proxy of the provider. Device Manager must be online.

## Receipts and payments

| Setting | What it does |
|---|---|
| When to create the receipt | The event after which the module creates the sale receipt: payment complete or a selected order status. Default: TODO(spec). |
| Payment types | A table: WooCommerce payment method → payment type. For example, cash on delivery → cash, card payment → cashless. |
| Send the receipt by e-mail | The module gives the customer e-mail to the provider, and the provider sends the receipt. |

## Tax codes and UKTZED

| Setting | What it does |
|---|---|
| Default tax code | The code for products without their own code. Checkbox: the module loads the list of codes of your organization. Vchasno.Kasa: the tax groups from the cabinet. |
| Tax codes by category | The code for all products in a category. |
| Default UKTZED code | The code for products without their own code. You can also set the code per category and per product. |

The product code has priority over the category code. The category code has priority over the default code. More: [Product fiscal data](guides/product-fiscal-data.md).

## Shift

| Setting | What it does |
|---|---|
| Shift opening | Automatically with the first receipt, or on a schedule. Scheduled opening time: TODO(spec). |
| Shift closing time | Kyiv time. The module closes the shift and creates the Z-report. |

More: [Shifts](guides/shifts.md).

## Test mode

| Provider | What test mode uses |
|---|---|
| Checkbox | A test cashier on the same API address. Fiscal numbers of test cash registers start with `TEST`. |
| Vchasno.Kasa | A test PRRO. |

> [!WARNING]
> Turn off test mode before you sell to real customers. In test mode, the module sends receipts to a test cash register.

## Next steps

- [Order receipts](guides/order-receipts.md)
- [Shifts](guides/shifts.md)
