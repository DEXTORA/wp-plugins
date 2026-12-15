---
title: "DEXTORA NBU Pricing for WooCommerce: overview"
nav_title: "Overview"
description: "Base product price in USD or EUR, the official NBU rate, a margin and rounding. The module updates UAH prices in WooCommerce on a schedule."
order: 1
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

> [!NOTE]
> This module is planned. It is not released and it is not on wordpress.org. This page describes the planned functions from the specification.

## The problem

Many Ukrainian stores buy goods in USD or EUR and sell them in UAH. When the exchange rate changes, they change the prices manually.

The module keeps a base price in USD or EUR for each product. It takes the official NBU rate, adds a margin, rounds the price and writes the UAH price to WooCommerce on a schedule.

## What the module does

| Function | Description |
|---|---|
| Base price | The fields "Base price" and "Base currency" on products and variations. A product without a base price keeps its normal UAH price. |
| NBU rate | The official rate from the NBU open API. A daily update on a schedule and the button "Update now". |
| Rate adjustment | Optional: a fixed rate, or a percent that the module adds to the NBU rate. |
| Margin | A percent per store, per category and per product. The most specific value applies. |
| Rounding | None, to whole hryvnia, to 5 or 10, a "psychological" ending (for example …99). Direction: up, nearest or down. |
| Price write | The module writes the regular price and the sale price in UAH in the standard WooCommerce way. It does this in batches, in the background. |
| History | A table of the fetched rates and a table of each price run. |
| Safety stop | The module skips a price run when the new rate differs from the last rate by more than a threshold. The run waits for an administrator to confirm it. |
| Products list columns | Base price, base currency and the time of the last recalculation. |
| Bulk edit and CSV | Base price and currency in the WooCommerce bulk edit and in the product CSV import and export. |

The prices stay in UAH. So the cart, the checkout, search, filters, feeds and other plugins see normal UAH prices. The module works with the classic checkout and with the block checkout.

The module changes only product prices. Existing orders keep their prices.

## Requirements

- The DEXTORA core plugin ([install the core](../../dextora/en/install.md)).
- WordPress 6.5 or later.
- WooCommerce 9.9 or later.
- PHP 7.4 or later.
- The store currency: Ukrainian hryvnia (UAH).

The NBU API needs no key. You need no account.

## What data the module sends

The module requests the official exchange rates from the National Bank of Ukraine API once a day and when you click "Update now". It sends no store data.

## Limits of the first version

- The module does not show prices in USD or EUR to customers.
- The module does not use commercial bank rates or interbank rates.
- The module supports only the currencies for which the NBU sets a rate.

## Next steps

1. [Install the module](install.md).
2. [Set up the module](setup.md).
3. [Set the base prices](guides/set-base-prices.md).
