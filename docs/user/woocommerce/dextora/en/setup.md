---
title: "Set up the DEXTORA core"
description: "Do the first setup of the DEXTORA core: the onboarding wizard, the core settings, the log retention and the encryption key."
order: 20
updated: "2026-12-14"
applies_to: "unreleased"
draft: true
---

## Onboarding wizard

After the first activation, the **DEXTORA** dashboard shows the block "Set up DEXTORA". Click **Start setup**, or go to **DEXTORA > Getting started**. You can skip the wizard at any step.

1. Read the welcome step.
2. Check the store profile: the country, the currency and the checkout type. The wizard reads the country from the WooCommerce store address. Change the country if it is not correct.
3. Select the modules for your store. The wizard proposes the modules for the store country. Nothing installs without your click.
4. Open the settings of each installed module from the list on the step "Set up modules".
5. Read the step "Help improve DEXTORA". In this version the sharing is not active: **Allow** is not available, and the core sends no data. Click **No, thanks** to continue. See [Anonymous usage data](guides/usage-data.md).
6. Finish the checklist.

## Core settings

Go to **DEXTORA > Settings**. You need the `manage_options` capability.

| Setting | What it does |
|---|---|
| Log retention | How long the event log keeps lines. Default 30 days, range 7–90 days. |
| Debug | Writes more detailed lines to the log. Debug mode switches itself off after 24 hours. |
| Delete data on uninstall | Off by default. When on, the core removes its log table when you delete the core. |
| Encryption key status | Shows if the key for the secrets comes from `wp-config.php`. |
| Share anonymous usage data | Off by default. See [Anonymous usage data](guides/usage-data.md). |

## Encryption key for secrets

The core encrypts API keys and passwords of the modules. By default, the key comes from the WordPress salts.

Recommended: set your own key in `wp-config.php`.

1. Open `wp-config.php`.
2. Add the constant `DEXTORA_ENCRYPTION_KEY` with a long random value.
3. Save the file.
4. Enter the module secrets again on the module screens.

> [!WARNING]
> Keep the same key and the same WordPress salts after you save secrets. If they change, the core cannot read the stored secrets, and you must enter them again.

## Next steps

- [Install modules from the catalog](guides/install-modules.md)
- [Read the event log](guides/event-log.md)
- [Run diagnostics and copy the support report](guides/diagnostics-report.md)
