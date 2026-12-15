---
title: "Install DEXTORA B2B Invoices for WooCommerce"
nav_title: "Install"
description: "Install and activate the DEXTORA core and the DEXTORA B2B Invoices for WooCommerce module from a ZIP file."
order: 10
updated: "2026-12-15"
applies_to: ">=0.1.0"
---

> [!NOTE]
> Version 0.1.0 is a test release. It is not on wordpress.org yet. You install it from a ZIP file.

## Before you start

Make sure that the site has:

- WordPress 6.5 or later.
- WooCommerce 9.9 or later, active.
- PHP 7.4 or later with the extensions `dom`, `mbstring` and `sodium`. The extension `GD` is recommended.
- The store currency Ukrainian hryvnia (UAH).

The module requires the DEXTORA core plugin and WooCommerce. WordPress does not activate the module while these plugins are not active.

## Install the core

Follow the steps in [Install DEXTORA](../../dextora/en/install.md).

## Install the module

1. In wp-admin, go to **Plugins > Add New Plugin**.
2. Click **Upload Plugin**.
3. Select the ZIP file of the module.
4. Click **Install Now**.
5. Click **Activate Plugin**.

## Check the installation

1. Go to **Plugins > Installed Plugins**.
2. Make sure that **DEXTORA B2B Invoices for WooCommerce** is active.
3. Go to **Tools > Site Health**.
4. Find the check **Supplier bank details are set**.

Before the setup, this check fails. This is correct: the invoice needs the supplier details.

## Next step

[Set up the module](setup.md).
