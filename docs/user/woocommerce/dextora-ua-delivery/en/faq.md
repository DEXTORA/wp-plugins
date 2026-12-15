---
title: "DEXTORA Delivery for WooCommerce: FAQ"
nav_title: "FAQ"
description: "Answers to common questions about the planned functions of the delivery module: carriers, price, access data, checkout and statuses."
order: 80
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
faq:
  - q: "Is the delivery module free?"
    a: "Yes. All functions of the module are free, also all Nova Poshta functions. There is no Pro version and there are no locked functions."
  - q: "Which carriers does the module support?"
    a: "Nova Poshta, Nova Global, Rozetka Delivery and Meest. Ukrposhta and Nova Poshta Cargo are not in the module."
  - q: "What do I need from the carrier?"
    a: "The access data of your store. For Nova Poshta, this is an API key from the business account. For Rozetka Delivery, this is a phone and password login or a static partner token, and a logistics contract. For Meest, this is a user name, a password and a contract number."
  - q: "Does the module work with the block checkout?"
    a: "Yes. City and point selection is planned for the classic checkout and for the block checkout."
  - q: "How does the module calculate the Rozetka Delivery price?"
    a: "Rozetka Delivery has no API for price calculation. For this carrier, select a flat rate or a table by weight."
  - q: "How does the module get delivery statuses?"
    a: "The carriers do not send statuses to the site. The module requests the statuses at intervals. You set the interval in the module settings."
  - q: "Can a shopper see my API key?"
    a: "No. The module keeps keys and passwords encrypted and never sends them to the browser. The module gets labels on the server and gives them only to order managers."
  - q: "Can the module book a courier or create a return?"
    a: "No. Courier pickup and returns from the store side are not part of the first module version."
  - q: "What happens to my data when I delete the module?"
    a: "The module deletes the city and point directory tables. Waybill numbers, statuses and delivery data in the orders stay."
---

Short answers about the planned functions of the delivery module.
