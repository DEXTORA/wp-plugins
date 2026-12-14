---
title: "Install modules from the catalog"
description: "Find, install, activate and set up DEXTORA modules from the module catalog. The catalog shows the modules for your store country first."
order: 30
updated: "2026-12-14"
applies_to: "unreleased"
draft: true
nav_title: "Install modules"
---

## How the catalog sorts modules

- The catalog reads the store country from the WooCommerce store address.
- It shows the modules for that country first. Then it shows the modules for all countries.
- Modules for other countries show only with the filter "All markets".
- Each module card has a market badge, for example "UA" or "All".

## Install a module

1. Go to **DEXTORA > Modules**.
2. Find the module. Use the market filter or the category filters.
3. Click **Install** on the module card. The core downloads the module only from wordpress.org.
4. Click **Activate**.
5. Click **Settings**.
6. Fill in the module settings.
7. Save the settings.

You need the WordPress capabilities `install_plugins` and `activate_plugins`.

## Module status

| Status on the card | What to do |
|---|---|
| Not installed | Click **Install**. |
| Installed, inactive | Click **Activate**. |
| Active, needs newer core | Update the DEXTORA core on the **Plugins** screen. |
| Active, needs setup | Click **Settings** and fill in the settings. |
| Active, ready | Click **Settings** to change the settings. |
| Active, not connected | Open the error from the log. See [Troubleshooting](../troubleshooting.md). |

> [!NOTE]
> Each module is a separate plugin. You can also install it on the **Plugins** screen. The catalog shows it after activation.
