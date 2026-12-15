---
title: "DEXTORA Installments for WooCommerce: FAQ"
nav_title: "FAQ"
description: "Answers to common questions about the planned installments module: banks, A-Bank, checkout types, the widget, card data and refunds."
order: 80
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
faq:
  - q: "Which banks does the module support?"
    a: "PrivatBank (Оплата частинами, Миттєва розстрочка) and monobank (Покупка частинами). Each bank is a separate payment method with its own switch."
  - q: "Why is A-Bank not in the module?"
    a: "A-Bank has no public API documentation. A-Bank is not in the first version while it has no public API."
  - q: "Is the module free?"
    a: "Yes. The module is free and licensed under GPL-2.0-or-later, like all DEXTORA modules. It has no locked functions. You need your own merchant agreement with each bank."
  - q: "Does the module work with the block checkout?"
    a: "Yes. The module works with the classic checkout and with the block checkout. The server checks all rules again in both cases."
  - q: "Does the widget show the interest and the fees?"
    a: "No. The widget shows the price divided by the number of parts, rounded up to a full hryvnia. The bank and its program set the interest and the fees. The shopper sees the final terms in the bank app."
  - q: "Does the site receive card data?"
    a: "No. The shopper confirms the purchase in the bank app or on the bank page. The site does not receive card data."
  - q: "Why does the payment method not show at checkout?"
    a: "The module hides the method when the order amount is outside the bank range, when the cart has an excluded product, or when the order currency is not UAH. Check the bank tab in the module settings."
  - q: "When do I ship an order that waits for the shop?"
    a: "PrivatBank: confirm first, then ship. A hold is not a concluded contract. monobank: issue the goods first, then confirm."
  - q: "Can I make a partial refund?"
    a: "Yes. Both banks accept a refund with an amount. Make the refund on the WooCommerce order screen."
  - q: "Does the module support other currencies?"
    a: "No. The payment methods work only for orders in UAH."
---

Short answers about the planned installments module.
