---
title: "DEXTORA NBU Pricing for WooCommerce: FAQ"
nav_title: "FAQ"
description: "Answers about NBU price runs: the API key, existing orders, weekends, margins, feeds and the safety stop."
order: 80
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
faq:
  - q: "Is the module free?"
    a: "Yes. All functions of the module are free. The NBU API is open and needs no key."
  - q: "Which rate does the module use?"
    a: "The official NBU rate. You can add a percent to it or set a fixed rate. The module does not use commercial bank rates or interbank rates."
  - q: "Does the module change prices in existing orders?"
    a: "No. The module changes only product prices. Existing orders keep their prices."
  - q: "What happens to products without a base price?"
    a: "The module does not change them. These products keep the UAH price that you set manually."
  - q: "Which rate applies on weekends and holidays?"
    a: "The rate that the NBU set for that date. The module always requests the rate for the current date in Kyiv time."
  - q: "Can I set different margins for categories and products?"
    a: "Yes. You can set a margin for the store, for a category and for a product. The most specific value applies."
  - q: "Do feeds, filters and other plugins see the new prices?"
    a: "Yes. The module writes UAH prices in the standard WooCommerce way. Other plugins see normal prices."
  - q: "Can customers see prices in US dollars?"
    a: "No. The module does not show prices in other currencies. Customers see prices in UAH."
  - q: "What happens when the NBU API does not work?"
    a: "The module keeps the last rate and does not change prices. If the rate does not update for 48 hours, diagnostics show a warning."
  - q: "What happens when the rate changes sharply?"
    a: "The module stops the price run when the rate change is more than the threshold. The default threshold is 10 %. Prices change only after an administrator confirms."
---

Short answers about the DEXTORA NBU Pricing for WooCommerce module.
