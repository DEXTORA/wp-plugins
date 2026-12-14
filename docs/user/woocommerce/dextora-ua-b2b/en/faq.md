---
title: "DEXTORA B2B for Ukraine: FAQ"
nav_title: "FAQ"
description: "Answers to the common questions of shop owners about business fields, invoices, the NBU QR code, currencies and payment confirmation."
order: 80
updated: "2026-12-14"
applies_to: "unreleased"
draft: true
faq:
  - q: "Does the module work with the block checkout?"
    a: "Yes. The module works with the classic checkout and with the block checkout. The phone input mask works only in the classic checkout. In the block checkout the module checks the phone number on the server."
  - q: "Why is the invoice in Ukrainian when my site is in English?"
    a: "The invoice is a Ukrainian accounting document, so it always uses Ukrainian text. The labels of the checkout fields follow the site language."
  - q: "Which currencies does the invoice support?"
    a: "Only Ukrainian hryvnia (UAH). The NBU payment QR code supports only UAH. When the order currency is not UAH, the module hides the payment method \"Invoice for bank transfer\" and shows a warning to the admin."
  - q: "Does the module confirm bank transfer payments automatically?"
    a: "No. Version 1.0 does not import bank statements. A shop manager checks the bank account and changes the order status from \"On hold\" to \"Processing\"."
  - q: "Can I add a logo, a signature or a stamp to the invoice?"
    a: "Yes. The settings have a logo and an optional signature image (for example a signature or a stamp). Use PNG or JPEG files. The module does not accept SVG files."
  - q: "Does the QR code send data to a bank or another service?"
    a: "No. The module makes the QR code on your server and uses no external service. Only the banking app of the buyer opens the data in the QR code."
  - q: "What if a buyer has no RNOKPP?"
    a: "Some people refuse an RNOKPP for religious reasons and use a passport number. TODO(spec): the owner decides if the tax code field accepts such buyers."
  - q: "Can the module make a tax invoice or a delivery note?"
    a: "No. Version 1.0 makes only the invoice for payment (рахунок на оплату). It does not make tax invoices, delivery notes, acts of work or fiscal receipts."
  - q: "Does the module find the company name by its EDRPOU code?"
    a: "Not in version 1.0. The buyer types the company name. A lookup of the company name is planned after version 1.0."
  - q: "Is the module free?"
    a: "Yes. All functions are free. There is no Pro version and no locked function. The module is GPL-2.0-or-later."
---

Short answers about the planned version 1.0.
