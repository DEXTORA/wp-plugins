---
title: "DEXTORA core plugin: overview"
description: "The DEXTORA core gives one admin menu, a module catalog, settings, an event log and diagnostics for WordPress and WooCommerce stores."
order: 1
updated: "2026-12-14"
applies_to: "unreleased"
draft: true
---

DEXTORA is the core plugin of a family of free plugins for WordPress and WooCommerce. The core gives the shared admin and the shared tools. Each feature set, for example B2B invoices or a payment method, is a separate module plugin.

> [!NOTE]
> This plugin is in development. This page describes the planned behavior from the specification. The plugin is not available for download yet.

## What the core does

| Part | What it gives |
|---|---|
| DEXTORA menu | One top-level menu in wp-admin. All modules add their screens under it. |
| Module catalog | A list of all DEXTORA modules with their status and one main action: install, activate, set up or open the settings. |
| Settings | One settings form for each module. Errors show under the field. |
| Secrets | Encrypted storage for API keys and passwords. The screen shows only "set" or "not set" and the last 4 characters. |
| Event log | A log of module events with filters. Lines also go to the WooCommerce log when WooCommerce is active. |
| Diagnostics | Checks of PHP, WordPress, WooCommerce, HTTPS, WP-Cron and Action Scheduler. The checks also show in Site Health. |
| Support report | A text report that you copy to the clipboard. Nothing goes out automatically. |
| Onboarding wizard | First-run steps: store profile, module choice, module setup. You can skip it. |

## Who needs it

- Store owners who install a DEXTORA module. Each module requires the core.
- Site administrators who want Site Health checks for a WooCommerce store, an event log and a support report.

## Requirements

| Item | Minimum |
|---|---|
| WordPress | 6.6 |
| PHP | 7.4 |
| WooCommerce | Not required for the core. Store modules require WooCommerce 9.9 or later. |

## Limits

- The core has no store functions itself. Payments, invoices, delivery and other functions come from the modules.
- The core makes no request to a DEXTORA server without your explicit consent.
- All functions are free. There is no Pro version.

## Next steps

1. Install the plugin: [Install](install.md).
2. Do the first setup: [Setup](setup.md).
3. Add modules: [Install modules from the catalog](guides/install-modules.md).
