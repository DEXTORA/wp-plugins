---
title: "Show the monthly payment widget"
nav_title: "Monthly payment widget"
description: "Show the monthly payment for each bank on the product page with the widget, the block or the shortcode, and choose the widget position."
order: 40
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

Do this task when you want shoppers to see the monthly payment before checkout.

## What the widget shows

- The amount "from X ₴ × N" for each enabled bank, with a parts selector.
- The module calculates X as the price divided by the number of parts, rounded up to a full hryvnia. It makes no bank request.
- The widget does not show interest or fees. It tells the shopper that the final terms are in the bank app. The exact wording: TODO(spec).
- The widget is hidden when the price is outside the amount range of the bank.

## Before you start

- At least one bank is enabled. See [Setup](../setup.md).

## Show the widget in a classic theme

1. Open the module settings.
2. Turn on **Widget**.
3. In **Widget position**, select **After price** or **After add-to-cart**.
4. Save the settings.

## Show the widget in a block theme

1. Open the product template in the site editor.
2. Add the installments widget block. The block name: TODO(spec).
3. Save the template.

## Show the widget with a page builder

Add the module shortcode to the product layout. The shortcode name: TODO(spec).

## Result

The product page shows the monthly payment for each bank that the product can use.

## Related pages

- [Setup](../setup.md)
- [FAQ](../faq.md)
