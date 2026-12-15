---
title: "DEXTORA Assistant for WooCommerce: troubleshooting"
nav_title: "Troubleshooting"
description: "Fix the URL mismatch status, a chat widget that does not show, missing catalog functions and a debug log that turned off."
order: 85
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

Start with the diagnostics of the plugin. Remote checks run only when you click.

## The status shows URL mismatch

**Cause:** the site address changed after you connected the site, for example on a staging copy.

**Fix:** connect the site again. See [Disconnect the site or rotate the secret](guides/connection.md).

## The chat widget does not show

**Cause:** the site is not connected, **Widget on** is off, the page is in **Hide widget on**, or a page cache keeps the old page.

**Fix:**

1. Check that the **Connection status** is **Connected**.
2. Turn on **Widget on**.
3. Check the **Hide widget on** list.
4. Clear the page cache.

## The catalog functions are not available

**Cause:** WooCommerce is not active.

**Fix:** install and activate WooCommerce.

## The log has no debug lines

**Cause:** the debug log turns off after 24 hours.

**Fix:** turn on **Debug log** again.
