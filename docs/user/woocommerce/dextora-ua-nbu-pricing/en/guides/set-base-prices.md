---
title: "Set the base prices of products"
nav_title: "Base prices"
description: "Set the base price, the base sale price, the currency and the margin of a product or a variation. Also bulk edit and CSV import."
order: 30
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

Do these steps for a product with a price that depends on the USD or EUR rate.

## Before you start

- The module is set up: [Setup](../setup.md).

## Steps for one product

1. Go to **Products** and open the product.
2. For a variable product, open the variation.
3. Enter the **Base price**.
4. Select the **Base currency**.
5. If the product has a sale price, enter the **Base sale price**.
6. If the product needs its own margin, enter the **Margin, %**.
7. Save the product.
8. Click **Recalculate now**, if you do not want to wait for the schedule.

## Result

The module writes the regular price and the sale price in UAH. The products list shows the base price, the base currency and the time of the last recalculation.

For a variable product, the module calculates the price of each variation. After the run, the module updates the price range of the parent product.

The sale price applies on the same dates as the WooCommerce sale.

## Many products at once

- Bulk edit: select the products in the **Products** list, select the action **Edit** and set the base price and the currency.
- CSV: the base price and currency columns are in the standard WooCommerce product import and export. Column names: TODO(spec).

## Related pages

- [Update prices and confirm a safety stop](update-prices.md)
