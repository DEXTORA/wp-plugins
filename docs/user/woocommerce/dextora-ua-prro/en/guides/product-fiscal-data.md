---
title: "Set the UKTZED code, tax code and excise flag of a product"
nav_title: "Product fiscal data"
description: "Set the UKTZED code, a product tax code and the excise goods flag on a product or a variation, so that the receipt has correct data."
order: 30
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

Do these steps for a product that needs its own fiscal data.

## Before you start

- The module is set up: [Setup](../setup.md).
- You know the UKTZED code of the product and the tax code at your provider.

## Steps

1. Go to **Products** and open the product.
2. For a variable product, open the variation.
3. Enter the **UKTZED code**.
4. Select the **Tax code**, if the product does not use the category code or the default code.
5. For excise goods, select the **Excise goods** checkbox.
6. Save the product.

## Result

The module adds the UKTZED code and the tax code to the receipt line of this product.

Each product has the UKTZED field. For a product with the **Excise goods** flag, this field is required.

## Excise marks

For an order line with excise goods, the module sends the excise marks in the receipt. Where you enter the excise marks for an order: TODO(spec).

## Related pages

- [Setup](../setup.md)
- [Order receipts](order-receipts.md)
