---
title: "DEXTORA Dilovod for WooCommerce: troubleshooting"
nav_title: "Troubleshooting"
description: "Fix a failed connection test, products in the unmatched list, orders that did not go to Dilovod and a sync stopped by the safety limit."
order: 85
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

Start with the module screen in the **DEXTORA** menu. Read the **Last sync report** and the queue.

## The connection test fails

**Cause:** the API key is wrong, the Dilovod node has no role rights, the Dilovod plan has no API access, or the API URL is wrong.

**Fix:**

1. Check the key in your Dilovod account.
2. Give the Dilovod node the necessary role rights.
3. Check that your Dilovod plan includes API access.
4. Check the **API URL**.
5. Click **Test connection** again.

## A product is in the unmatched list

**Cause:** the Dilovod good has no code, or the code is not the same as the WooCommerce SKU.

**Fix:** add or correct the code in Dilovod, or match the product manually. See [Map products to Dilovod goods](guides/map-products.md).

## An order did not go to Dilovod

**Cause:** the order event does not match the **Send orders** setting, or Dilovod was not available.

**Fix:**

1. Check the **Send orders** setting.
2. Check the queue on the module screen.
3. Open the order and click **Send again** in the **Dilovod** box.

## The Dilovod box says the document may be outdated

**Cause:** someone changed the order after it went to Dilovod.

**Fix:** click **Send again**. The module updates the Dilovod document.

## Stock and prices did not change

**Cause:** the safety limit stopped the sync, or the product is not mapped.

**Fix:**

1. Open the **Last sync report**.
2. Confirm the changes if they are correct.
3. Map the product if it is in the unmatched list.

## A change in Dilovod did not reach the site at once

**Cause:** Dilovod sends webhooks only for changes that a user makes. Changes through the API send no webhook.

**Fix:** wait for the scheduled sync, or click **Sync now**.
