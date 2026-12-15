---
title: "DEXTORA NBU Pricing for WooCommerce: troubleshooting"
nav_title: "Troubleshooting"
description: "Fix common price run problems: a price did not change, a safety stop, the rate does not update, a manual price was overwritten."
order: 85
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

Start with **DEXTORA > Log and diagnostics** and with the report of the last run on the module screen.

## The product price did not change

**Cause:** the product has no base price. The module never changes these products.

**Fix:**

1. Open the product.
2. Enter the **Base price** and select the **Base currency**.
3. Click **Recalculate now**.

## Prices did not change after a rate change

**Cause:** the safety stop is active. The new rate differs from the last rate by more than the threshold.

**Fix:** confirm the price run on the module screen. More: [Update prices and confirm a safety stop](guides/update-prices.md).

## Diagnostics show that the rate does not update

**Cause:** the NBU API does not respond. The module keeps the last rate and does not change prices. The warning shows after 48 hours.

**Fix:**

1. Wait until the NBU API works again.
2. Open the module screen.
3. Click **Update now**.

## The module overwrote a price that I changed manually

**Cause:** the product has a base price. The module overwrites the UAH price in each run. This also applies to prices that another plugin changed.

**Fix:** to set the price manually, remove the base price of the product.

## The price range of a variable product is wrong

**Cause:** the price run is not finished yet. The module updates the price range after it recalculates all variations.

**Fix:** wait until the run ends. Then open the product again.

## The daily update does not run

**Cause:** WP-Cron or Action Scheduler does not work on the site.

**Fix:** open **DEXTORA > Log and diagnostics** and do the fix from the WP-Cron or Action Scheduler check. More: [Diagnostics and support report](../../dextora/en/guides/diagnostics-report.md).

## The problem stays

1. Go to **DEXTORA > Log and diagnostics**.
2. Click **Copy support report**.
3. Add the report to your support request.
