---
title: "Update prices and confirm a safety stop"
nav_title: "Price updates"
description: "Run a rate update and a price run manually, read the run report and confirm the price run after a safety stop."
order: 40
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

The module updates the rate and the prices every day. Do these steps when you need new prices at once, or when the module stopped a price run.

## Before you start

- The module is set up: [Setup](../setup.md).
- Your account has the capability `manage_woocommerce`.

## Update prices manually

1. Open the module screen.
2. Click **Update now**.
3. Wait until the module finishes the price run.
4. Read the report of the last run.

The module writes prices in batches, in the background. A large catalog needs more time.

## Confirm a price run after a safety stop

The module stops the price run when the new rate differs from the last rate by more than the **Maximum rate change, %**. Prices do not change before you confirm.

1. Open the module screen.
2. Compare the new rate with the last rate.
3. Check the new rate on the NBU website.
4. Confirm the price run.

## Result

The module screen shows the current rates and the report of the last run: time, rates, the number of changed products and errors. The history table shows each fetched rate and each price run.

## Related pages

- [Troubleshooting](../troubleshooting.md)
