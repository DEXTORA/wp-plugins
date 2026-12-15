---
title: "DEXTORA Dilovod for WooCommerce: FAQ"
nav_title: "FAQ"
description: "Answers to common questions about the Dilovod module: price, Dilovod plan, product creation, order statuses, invoices and data sent."
order: 80
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
faq:
  - q: "Is the module free?"
    a: "Yes. The module is free and uses the GPL-2.0-or-later license. It has no Pro version and no locked functions. You need your own Dilovod account with API access."
  - q: "Which Dilovod plan do I need?"
    a: "A plan with API access. Dilovod lists API access in the ПРОФІ + plan and higher. Check the current plans in your Dilovod account."
  - q: "Can I use Dilovod on my own server?"
    a: "Yes. Enter the address of your Dilovod server in the API URL setting. The default address is https://api.dilovod.ua."
  - q: "Does the module create new products on the site?"
    a: "The module updates products that you mapped to Dilovod goods. It does not create full products with images and descriptions. The Create missing products setting is off by default. Its exact behavior is not final yet."
  - q: "Do order statuses come back from Dilovod?"
    a: "No. The first version sends orders from the site to Dilovod only. Status changes in Dilovod do not change the site order."
  - q: "Does the module send invoices and payments to Dilovod?"
    a: "No. The first version sends sale orders and buyers only."
  - q: "How does the module work with variable products?"
    a: "Each variation maps to a Dilovod good by code, like a simple product."
  - q: "What data goes to Dilovod?"
    a: "When the module sends an order: the buyer name, phone, e-mail and address, the order lines and the totals. On schedule, the module reads products, prices and stock from Dilovod."
  - q: "What happens when Dilovod is not available?"
    a: "Orders wait in the module queue. The module sends them when Dilovod is available again. The diagnostics show a warning."
---

Short answers about the DEXTORA Dilovod for WooCommerce module.
