---
title: "DEXTORA Dilovod for WooCommerce: overview"
nav_title: "Overview"
description: "Planned sync between WooCommerce and Dilovod: products, stock and prices from Dilovod to the site, and site orders to Dilovod."
order: 1
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

> [!NOTE]
> This module is planned. It is not released and it is not on wordpress.org. This page describes the planned functions from the module specification.

## The problem

Dilovod is a Ukrainian cloud accounting service with a public API. Many stores keep products, stock and prices in Dilovod. They want the same data on the site, and they want site orders in Dilovod.

## What the module does

| Function | Description |
|---|---|
| Products from Dilovod | The module updates the name, the code (SKU) and the unit of mapped products. |
| Prices from Dilovod | The module takes prices from the Dilovod price type that you select. |
| Stock from Dilovod | The site stock is the sum of the stock in the Dilovod warehouses that you select. |
| Orders to Dilovod | The module sends a site order to Dilovod as a sale order: buyer, order lines, delivery and payment. |
| Buyers in Dilovod | The module finds the buyer in Dilovod or adds a new one. |
| Product mapping | A screen that links WooCommerce products to Dilovod goods. The module matches them by code. You can also match them manually. |
| Order box | The order screen shows the Dilovod document number, a link to it, the sync status and the **Send again** button. |
| Module screen | A connection test, the last sync report and the job queue. |

Stock and prices sync on a schedule and when you start a sync manually. Changes that a user makes in Dilovod can also start a sync through Dilovod webhooks.

## Requirements

- The DEXTORA core plugin ([install the core](../../dextora/en/install.md)).
- WordPress 6.5 or later.
- WooCommerce 9.9 or later.
- PHP 7.4 or later.
- Your own Dilovod account with API access. Dilovod lists API access in the "ПРОФІ +" plan and higher.
- A Dilovod API key from your Dilovod account.

## Limits of the first version

- The module does not send invoices or payments to Dilovod.
- Order statuses do not come back from Dilovod to the site.
- Price types in more than one currency are not supported.
- The module does not create full products with images and descriptions from Dilovod. It updates mapped products. Creation of simple draft products: TODO(spec).
- Changes made in Dilovod through the API do not start a webhook sync. The scheduled sync reads them.

## Next steps

1. [Install the module](install.md).
2. [Set up the module](setup.md).
3. [Map products to Dilovod goods](guides/map-products.md).
