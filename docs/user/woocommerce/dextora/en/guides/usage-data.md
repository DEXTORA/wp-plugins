---
title: "Anonymous usage data"
description: "Learn which anonymous usage data the DEXTORA core can send after your consent, and how to turn the sharing on or off."
order: 60
updated: "2026-12-14"
applies_to: "unreleased"
draft: true
nav_title: "Usage data"
---

## The rule

The core sends usage data only after an administrator clicks **Allow**. Before that, the core makes no request at all. You can turn the sharing off at any time.

> [!NOTE]
> The sharing stays off in the plugin code until the DEXTORA plugins privacy policy is public.

## What the core sends

| Data | Example |
|---|---|
| Random site id, made on your site at consent | `3f0c…` |
| WordPress, WooCommerce, PHP and core versions | `7.2`, `11.3.2`, `8.3` |
| DEXTORA modules: id, version, on or off | |
| HPOS on or off, Checkout block on or off | |
| Site language | `uk` |
| Error codes and their counts for the last 7 days | `wfp.callback.bad_signature: 3` |

## What the core never sends

Domain, URLs, IP addresses, e-mails, user names, customer and order data, amounts, product data, API keys, log messages, file paths, server names and the list of other plugins.

## When the core sends it

One time a week, through WP-Cron. Never on page load.

## Turn the sharing on

1. Go to **DEXTORA > Settings**.
2. Select the check box **Share anonymous usage data**.
3. Save the settings.

You can also choose **Allow** in the onboarding wizard, on the step "Help improve DEXTORA".

## Turn the sharing off

1. Go to **DEXTORA > Settings**.
2. Clear the check box **Share anonymous usage data**.
3. Save the settings.

The change applies at once. The core removes the weekly task.

## See the last report

In **DEXTORA > Settings**, click **Show the last sent report**. The core keeps a local copy of the last report.
