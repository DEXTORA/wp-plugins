---
title: "Install DEXTORA WayForPay for WooCommerce"
nav_title: "Install"
description: "Install and activate the DEXTORA core and the DEXTORA WayForPay for WooCommerce module from a ZIP file."
order: 10
updated: "2026-12-15"
applies_to: ">=0.1.0"
---

> [!NOTE]
> Version 0.1.0 is a test release. It is not on wordpress.org yet. You install it from a ZIP file.

## Before you start

Make sure that the site has:

- WordPress 6.5 or later and WooCommerce 9.9 or later.
- PHP 7.4 or later with the extension `sodium`.
- HTTPS.
- An administrator account.

## Install the core and the module

1. Install and activate the DEXTORA core plugin ([install the core](../../dextora/en/install.md)).
2. In wp-admin, go to **Plugins > Add New Plugin**.
3. Click **Upload Plugin**.
4. Select the file `dextora-wayforpay.zip`.
5. Click **Install Now**.
6. Click **Activate Plugin**.

WordPress activates the module only when the DEXTORA core and WooCommerce are active.

## After activation

- The module is in **DEXTORA > Modules**.
- Test mode is on. The payment method is hidden until you enter the credentials.
- The payment method **WayForPay (DEXTORA)** is in **WooCommerce > Settings > Payments**. It is off.

Continue with [Setup](setup.md).
