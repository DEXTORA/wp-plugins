---
title: "DEXTORA Delivery for WooCommerce: troubleshooting"
nav_title: "Troubleshooting"
description: "Common problems of the delivery module: no parcel lockers, no shipping method, waybill errors, an old directory, the request limit."
order: 85
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

First, open **DEXTORA > Log and diagnostics** and look at the failed checks.

## The shopper sees no parcel lockers

**Cause:** the cart does not meet the Nova Poshta parcel locker limits. A locker accepts only a parcel or documents, one item, a declared value up to 29,000 UAH, a weight up to 20 kg and a size up to 40×60×30 cm.

**Fix:**

1. Check the weight and the dimensions of the products in the cart.
2. Offer the shopper a branch or an address.

## The shopper sees no shipping method

**Cause:** the selected city has no points of this carrier. The module hides the shipping method for this city.

**Fix:** offer the shopper a different carrier.

## The waybill form shows a weight warning

**Cause:** a product has no weight or size. The module uses the default values from the settings.

**Fix:**

1. Check the weight and the dimensions on the waybill form.
2. Add the weight and the dimensions to the product.

## The waybill form shows a recipient name error

**Cause:** the recipient name is in Latin letters. Nova Poshta accepts recipient names only in Ukrainian.

**Fix:**

1. Change the recipient name in the order to Ukrainian.
2. Click **Create waybill** again.

## The order shows "Waybill may be outdated"

**Cause:** somebody changed the order after the waybill was created.

**Fix:** check the waybill and update it where the carrier allows it.

## Some bulk waybills moved to the next day

**Cause:** Nova Poshta reported the daily request limit.

**Fix:** wait for the next day. The module creates the remaining waybills automatically.

## Diagnostics shows an old directory

**Cause:** the module could not update the city and point directory for more than 48 hours. The module uses the last good copy.

**Fix:**

1. Check the carrier access data in the settings.
2. Click **Sync now** on the module screen.

## The problem continues

1. Open **DEXTORA > Log and diagnostics**.
2. Copy the support report.
3. Add the report to your request on the plugin forum on wordpress.org.
