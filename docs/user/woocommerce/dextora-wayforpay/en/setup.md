---
title: "Set up DEXTORA WayForPay for WooCommerce"
nav_title: "Setup"
description: "Enter the WayForPay merchant login and secret key, choose the currencies and the order status, test the payment and turn on the payment method."
order: 20
updated: "2026-12-15"
applies_to: ">=0.1.0"
---

You set up the module in two places:

- **DEXTORA > Modules > DEXTORA WayForPay for WooCommerce**: credentials, test mode, payment options, refunds, callback URL.
- **WooCommerce > Settings > Payments > WayForPay (DEXTORA)**: enable, title, description, order button text. This screen also shows the callback URL and the last 10 callbacks.

## Step 1: get the credentials from WayForPay

1. Log in to the WayForPay merchant cabinet.
2. Open the settings of your store.
3. Copy the **Merchant login** and the **Merchant secret key**.

For tests, use the public test merchant from the WayForPay documentation (page "Test details" on wiki.wayforpay.com), or a test store of your own.

## Step 2: enter the credentials

> [!WARNING]
> Keep the secret key private. Anyone with the key can mark orders as paid.

1. Log in as an administrator.
2. Go to **DEXTORA > Modules > DEXTORA WayForPay for WooCommerce**.
3. Open the section **Merchant account**.
4. Enter the test values in **Merchant login (test)** and **Secret key (test)**.
5. Enter the live values in **Merchant login (live)** and **Secret key (live)**.
6. In **Merchant domain**, enter the domain of the store as in the WayForPay cabinet. Leave it empty to use the domain of this site.
7. Save the settings.

| Setting | Default | What it does |
|---|---|---|
| **Test mode** | On | Payments use the test merchant. Only shop staff see the payment method. |
| **Merchant login (live)** | — | The merchant login of your store. |
| **Secret key (live)** | — | The merchant secret key. You can also set `DEXTORA_WAYFORPAY_SECRET_KEY` in `wp-config.php`. |
| **Merchant login (test)** | — | The login of the test merchant. |
| **Secret key (test)** | — | The secret key of the test merchant. You can also set `DEXTORA_WAYFORPAY_TEST_SECRET_KEY` in `wp-config.php`. |
| **Merchant domain** | Domain of this site | The domain that the module sends to WayForPay. |

> [!NOTE]
> Only an administrator can change this section. A shop manager sees it read-only. Each change writes a line to the DEXTORA log and sends an e-mail to the site admin address. The screen shows only the last 4 characters of a secret key.

## Step 3: set the payment options

Section **Payment**:

| Setting | Default | What it does |
|---|---|---|
| **Currencies** | UAH | The payment method shows only for orders in these currencies (UAH, USD, EUR). Select only the currencies that your WayForPay account accepts. |
| **Order status after payment** | Processing | "Processing" or "Completed". WooCommerce can complete orders with only virtual products by itself. |
| **Send the order items to WayForPay** | On | The payment page shows the items. When the items do not add up to the order total (discounts, rounding), the module sends one line "Order #N". |
| **Payment page language** | Same as the site | Ukrainian, English or automatic (browser language). With "Same as the site", a Ukrainian site gives Ukrainian, an English site gives English, other languages give automatic. |
| **Payment link lifetime (seconds)** | 0 | 0 means the WayForPay default. |
| **Check unpaid orders after (minutes)** | 30 | The first automatic status check of an unpaid order. The next checks come after 2 hours and 24 hours. |

Section **Refunds**:

| Setting | Default | What it does |
|---|---|---|
| **Only administrators can refund through WayForPay** | Off | Off: shop managers can refund too. |

Section **Callback**: the field **Callback URL (serviceUrl)** shows the URL `https://<your site>/?wc-api=dextora_wayforpay`. The module sends it with each payment. You do not need to enter it in the WayForPay cabinet.

> [!WARNING]
> Exclude the callback URL from page caches, CDN caches and firewall rules. A cached or blocked callback leaves paid orders unpaid.

## Step 4: turn on the payment method

1. Go to **WooCommerce > Settings > Payments**.
2. Turn on **WayForPay (DEXTORA)**.
3. Click **Manage** to change the title, the description and the order button text.
4. Save the changes.

## Step 5: test, then go live

1. [Make a test payment](guides/test-payment.md) in test mode.
2. Go to **DEXTORA > Log and diagnostics** and click **Run remote checks**. The checks "WayForPay accepts the signature of this shop" and "The callback URL is not cached" must pass.
3. Turn off **Test mode** in the section **Merchant account**.
4. Save the settings.
