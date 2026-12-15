---
title: "Install DEXTORA PRRO for WooCommerce"
nav_title: "Install"
description: "Install the DEXTORA core and the DEXTORA PRRO for WooCommerce module. Check the requirements and your PRRO provider account first."
order: 10
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

> [!NOTE]
> This module is planned. It is not on wordpress.org yet. The steps below describe the planned installation.

## Before you start

Make sure that the site has:

- WordPress 6.5 or later.
- An active WooCommerce 9.9 or later.
- PHP 7.4 or later.
- An administrator account.

Prepare the data of your PRRO provider:

- Checkbox: the cash register license key, and the cashier login and password or the cashier PIN code.
- Vchasno.Kasa: the proxy token from the cabinet page "Адміністрування DM" and the device name in Device Manager.

The module requires the DEXTORA core plugin and WooCommerce. WordPress does not activate the module while these plugins are not active.

## Install the core

Do the steps on the page [Install the DEXTORA core](../../dextora/en/install.md).

## Install the module from the catalog

1. In wp-admin, go to **DEXTORA > Modules**.
2. Find **DEXTORA PRRO for WooCommerce**.
3. Click **Install**.
4. Click **Activate**.

More: [Install modules from the catalog](../../dextora/en/guides/install-modules.md).

## Next step

[Set up the module](setup.md).
