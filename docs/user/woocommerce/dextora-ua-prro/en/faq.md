---
title: "DEXTORA PRRO for WooCommerce: FAQ"
nav_title: "FAQ"
description: "Answers about the PRRO module: providers, UKTZED codes, return receipts, duplicate receipts, checkout and test mode."
order: 80
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
faq:
  - q: "Is the module free?"
    a: "Yes. All functions of the module are free, including UKTZED codes, tax codes and excise marks. The module needs the store's own account with Checkbox or Vchasno.Kasa."
  - q: "Is the module a PRRO itself?"
    a: "No. The module gives the order data to the provider. The provider signs the receipt and sends it to the tax service."
  - q: "Which providers does the module support?"
    a: "Checkbox and Vchasno.Kasa. The first version has no other providers."
  - q: "Does the module work with the block checkout?"
    a: "Yes. The module adds no checkout fields. It creates the receipt after an order event, so it works with the classic checkout and with the block checkout."
  - q: "When does the module create the receipt?"
    a: "After the event that you select in the settings: payment complete or a selected order status. You can also create a receipt manually on the order screen."
  - q: "Can the module create two receipts for one order?"
    a: "A retry never creates a second receipt for the same event. The module first checks the status of the sent receipt. If an order is paid twice, the module creates a receipt for each payment and shows a warning."
  - q: "How do refunds work?"
    a: "After a refund, the module creates a return receipt. For a partial refund, the receipt has only the refunded lines and amounts."
  - q: "How does the customer get the receipt?"
    a: "The receipt link is on the thank-you page, in e-mails and in My Account. When e-mail delivery is on, the provider sends the receipt to the customer e-mail."
  - q: "Can I do cash in or an X-report from wp-admin?"
    a: "No. Do cash in, cash out and X-reports in the provider app."
  - q: "Can I test the module without real receipts?"
    a: "Yes. Turn on test mode. For Checkbox, the module uses a test cashier. For Vchasno.Kasa, it uses a test PRRO."
---

Short answers about the DEXTORA PRRO for WooCommerce module.
