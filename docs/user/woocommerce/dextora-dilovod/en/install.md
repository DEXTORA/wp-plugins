---
title: "Install DEXTORA Dilovod for WooCommerce"
nav_title: "Install"
description: "Install and activate the DEXTORA core and the DEXTORA Dilovod for WooCommerce module. Check the requirements before you start."
order: 10
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

> [!NOTE]
> The module is planned and not available for download yet. The link to the plugin page on wordpress.org comes with the first release: TODO(owner).

## Before you start

Make sure that the site has:

- WordPress 6.5 or later.
- WooCommerce 9.9 or later, active.
- PHP 7.4 or later.
- An administrator account.

Make sure that you have a Dilovod account with API access.

The module requires the DEXTORA core plugin and WooCommerce. WordPress does not activate the module while these plugins are not active.

## Install the core

Follow the steps in [Install the DEXTORA core](../../dextora/en/install.md).

## Install the module

1. In wp-admin, go to **Plugins > Add New Plugin**.
2. Search for "DEXTORA Dilovod".
3. Click **Install Now** on the module.
4. Click **Activate**.

## After activation

The module adds its screen to the **DEXTORA** menu. The exact menu label: TODO(spec).

The module does not connect to Dilovod until you save the API key.

## Next step

[Set up the module](setup.md).
