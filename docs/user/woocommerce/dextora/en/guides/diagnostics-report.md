---
title: "Run diagnostics and copy the support report"
description: "Check the site with DEXTORA diagnostics, fix the failed checks and copy a support report for a support request."
order: 50
updated: "2026-12-14"
applies_to: "unreleased"
draft: true
nav_title: "Diagnostics"
---

## What the core checks

- PHP version and the extensions `sodium`, `mbstring`, `json`, `openssl`.
- WordPress and WooCommerce versions.
- HPOS state and the checkout type (classic or blocks).
- WP-Cron and Action Scheduler health.
- HTTPS.
- The log table.
- Decryption of the stored secrets.

Each module adds its own checks. Each check gives `pass`, `warn` or `fail`, a short text and, when possible, a fix link. The checks also show in **Tools > Site Health**.

## Run the checks

1. Go to **DEXTORA > Log and diagnostics**.
2. Read the check list.
3. Open the fix link of each `fail` check.
4. Do the fix.
5. Open the screen again to check the result.

## Remote checks

Some module checks call an external service, for example to test an API key. The core runs these checks only after your click.

1. Go to **DEXTORA > Log and diagnostics**.
2. Click **Run remote checks**.

## Copy the support report

The report has the versions, the active modules, the check results and the last 50 log lines. The log lines are redacted. Nothing goes out automatically.

1. Go to **DEXTORA > Log and diagnostics**.
2. Click **Copy support report**.
3. Paste the report into your support request.

Support channels: the plugin forum on wordpress.org and the contact form on dextora.agency. Links: TODO(owner).
