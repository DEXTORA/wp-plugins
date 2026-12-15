---
title: "Send orders to Dilovod"
nav_title: "Send orders"
description: "How the module sends WooCommerce orders to Dilovod as sale orders, where to see the sync status, and how to send an order again."
order: 50
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

## What the module sends

The module sends an order at the event that you select in **Send orders**. In Dilovod, the order becomes a sale order with:

- The buyer. The module finds the buyer in Dilovod or adds a new one.
- The order lines.
- The delivery.
- The payment.

The sale order gets the firm, the warehouse and the manager from the module settings.

## Check the sync status

1. Open the order in wp-admin.
2. Find the **Dilovod** box.
3. Read the sync status and the Dilovod document number.
4. Click the link to open the document in Dilovod.

## Send an order again

When you change an order after it went to Dilovod, the module adds the order note "Dilovod document may be outdated".

1. Open the order.
2. In the **Dilovod** box, click **Send again**.

The module updates the same Dilovod document.

## When Dilovod is not available

The order waits in the queue. The module sends it when Dilovod is available again. The diagnostics show a warning.
