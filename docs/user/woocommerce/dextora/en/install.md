---
title: "Install the DEXTORA core"
description: "Install and activate the DEXTORA core plugin on WordPress 6.6 or later. Check the requirements before you start."
order: 10
updated: "2026-12-14"
applies_to: "unreleased"
draft: true
---

## Before you start

Make sure that the site has:

- WordPress 6.6 or later.
- PHP 7.4 or later.
- An administrator account (capability `manage_options`).

WooCommerce is not necessary for the core. Install WooCommerce 9.9 or later before you add a store module.

## Install from the Plugins screen

> [!NOTE]
> The plugin is not on wordpress.org yet. The link to the plugin page comes with the first release: TODO(owner).

1. In wp-admin, go to **Plugins > Add New Plugin**.
2. Search for "DEXTORA".
3. Click **Install Now** on the DEXTORA plugin.
4. Click **Activate**.

## Install from a zip file

1. Download the plugin zip file from wordpress.org.
2. In wp-admin, go to **Plugins > Add New Plugin**.
3. Click **Upload Plugin**.
4. Select the zip file.
5. Click **Install Now**.
6. Click **Activate Plugin**.

## After activation

- The **DEXTORA** menu appears in wp-admin.
- The onboarding wizard opens one time after the first activation. You can skip it and open it later from the Dashboard.

Continue with [Setup](setup.md).

## Updates

Updates come only from wordpress.org. Update the core on the **Plugins** screen, like any other plugin.

> [!WARNING]
> Do not delete the core while a DEXTORA module is installed. WordPress blocks this, because each module requires the core.
