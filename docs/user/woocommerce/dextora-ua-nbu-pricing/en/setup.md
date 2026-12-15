---
title: "Set up DEXTORA NBU Pricing for WooCommerce"
nav_title: "Setup"
description: "Select the currencies, the rate source, the margin, the rounding, the update time and the safety stop threshold for NBU price runs."
order: 20
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

The field names below are planned names. They can change with the module code.

## Open the settings

1. Go to **DEXTORA > Modules**.
2. Click **Settings** on the module card.

## Rate

| Setting | Default | What it does |
|---|---|---|
| Currencies | USD, EUR | The base currencies for products. Codes from the NBU list. |
| Rate source | NBU | NBU, NBU plus a percent, or a fixed rate. |
| Rate percent | 0 | The percent that the module adds to the NBU rate. |
| Fixed rates | — | A rate for each currency. Applies when the rate source is a fixed rate. |

## Margin and rounding

| Setting | Default | What it does |
|---|---|---|
| Default margin, % | 0 | The margin for all products. |
| Margin by category | — | The margin for the products in a category. |
| Rounding | Whole hryvnia, nearest | The rule and the direction of rounding for the UAH price. |

The product margin has priority over the category margin. The category margin has priority over the default margin. Set the product margin on the product screen: [Set the base prices](guides/set-base-prices.md).

## Schedule and safety

| Setting | Default | What it does |
|---|---|---|
| Update time | 00:15 | The time of the daily rate update, Kyiv time. |
| Maximum rate change, % | 10 | The safety stop threshold. |
| Update sale prices | On | The module also writes the sale price when the product has a base sale price. |
| Rate text on the product page | Off | Shows the text "Price in UAH at the NBU rate of {date}" on the product page. |

The module always requests the rate for the current date in Kyiv time. After the daily run, the module tries again during the morning. For weekends and holidays, the module uses the rate that the NBU set for that date.

> [!NOTE]
> The module changes only products with a base price. The module never changes a product with a UAH price and no base price.

## Next steps

- [Set the base prices](guides/set-base-prices.md)
- [Update prices and confirm a safety stop](guides/update-prices.md)
