---
title: "DEXTORA core: troubleshooting"
description: "Fix common problems with the DEXTORA core: a module does not start, secrets cannot be read, checks fail or the log is empty."
order: 85
updated: "2026-12-14"
applies_to: "unreleased"
draft: true
---

Start with **DEXTORA > Log and diagnostics**. Each failed check shows a fix. See [Run diagnostics](guides/diagnostics-report.md).

## A module shows "Update DEXTORA to use this module"

**Cause:** The module needs a newer version of the core.

**Fix:**

1. Go to **Plugins**.
2. Update the DEXTORA core.
3. Open **DEXTORA > Modules** again.

The module does not start until you update the core. Other modules and the store continue to work.

## A module shows "This module needs DEXTORA core API X"

**Cause:** The module and the core have different major versions.

**Fix:** Update the core and the module to their latest versions on the **Plugins** screen.

## A module shows "Installed, not connected"

**Cause:** The module plugin is active, but it did not connect to the core.

**Fix:**

1. Go to **DEXTORA > Log and diagnostics**.
2. Read the error lines of the module.
3. Update the core and the module.
4. Copy the support report and contact support if the error stays.

## A module cannot be activated

**Cause:** The DEXTORA core or WooCommerce is not active. WordPress blocks the activation of a module until all required plugins are active.

**Fix:**

1. Activate the DEXTORA core.
2. Activate WooCommerce for a store module.
3. Activate the module.

## "Secret cannot be read. Enter it again."

**Cause:** The encryption key or the WordPress salts changed after you saved the secret.

**Fix:**

1. Open the module screen.
2. Enter the secret again.
3. Save the settings.

> [!WARNING]
> Do not change `DEXTORA_ENCRYPTION_KEY` or the WordPress salts on a live store. The modules stop until you enter all secrets again.

## The log has no debug lines

**Cause:** Debug mode is off. Debug mode switches itself off after 24 hours.

**Fix:** Turn on debug mode in **DEXTORA > Settings** again.

## The log has no old lines

**Cause:** The core deletes lines older than the retention period. The default is 30 days.

**Fix:** Increase the log retention in **DEXTORA > Settings** (maximum 90 days).

## Scheduled tasks do not run

**Cause:** WP-Cron or Action Scheduler does not work on the site.

**Fix:** Open **DEXTORA > Log and diagnostics** and do the fix of the WP-Cron or Action Scheduler check.
