---
title: "DEXTORA PRRO for WooCommerce: troubleshooting"
nav_title: "Troubleshooting"
description: "Fix common problems of the PRRO module: a receipt with an error, a shift that does not open, Vchasno.Kasa errors, no receipt link."
order: 85
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

Start with **DEXTORA > Log and diagnostics**. An error in an order has a request ID. Use it to find the line in the [event log](../../dextora/en/guides/event-log.md).

## The receipt has the status "Error"

**Cause:** the provider did not accept the receipt. The error text is in the receipt box on the order screen.

**Fix:**

1. Read the error text in the order.
2. Fix the cause, for example the product code or the tax code.
3. Click **Create receipt**.

The module does not retry this receipt automatically. This way, the module does not create a duplicate.

## Receipts wait in the queue, and the shift does not open

**Cause:** the provider did not open the shift, for example because of a problem with the qualified electronic signature (KEP).

**Fix:**

1. Open the module screen.
2. Check the shift status.
3. Fix the KEP problem in the provider cabinet.
4. Click **Open shift**.

The module sends the queued receipts after the shift opens.

## Vchasno.Kasa: error with code 1151

**Cause:** a problem with the UKTZED code of a product.

**Fix:** check the **UKTZED code** of the product. More: [Product fiscal data](guides/product-fiscal-data.md).

## Vchasno.Kasa: error with code 1091

**Cause:** the provider did not find the device.

**Fix:**

1. Check the **Device** field in the module settings.
2. Make sure that Device Manager is online.
3. Click **Test connection**.

## No receipt link in the order or the e-mail

**Cause:** the provider did not finish the receipt yet. The module shows the link only after the provider accepts the receipt.

**Fix:** wait until the module checks the receipt status. Then open the order again.

## The order has a double payment warning

**Cause:** the order was paid twice. The module creates a receipt for each payment.

**Fix:** check the payments of the order. If you refund the extra payment, create a return receipt for it.

## The problem stays

1. Go to **DEXTORA > Log and diagnostics**.
2. Click **Copy support report**.
3. Add the report to your support request.
