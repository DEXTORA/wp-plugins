---
title: "Set up DEXTORA Dilovod for WooCommerce"
nav_title: "Setup"
description: "Create a Dilovod API key, connect the module to Dilovod, and select the price type, warehouses, order rules and sync schedule."
order: 20
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

## Get an API key in Dilovod

1. Sign in to your Dilovod account.
2. Open **Сервіс > Підключення до API Dilovod**.
3. Add a new API node.
4. Give the node role rights. The list of necessary rights: TODO(spec).
5. Copy the API key of the node.

> [!WARNING]
> Use a separate Dilovod node with minimal role rights. The key can change accounting data in Dilovod.

## Connect the module

1. In wp-admin, open the module screen in the **DEXTORA** menu.
2. Check the **API URL**. Change it only when your Dilovod runs on your own server (VPS).
3. Paste the key into **API key**.
4. Click **Save**.
5. Click **Test connection**.

The test reads the metadata of your Dilovod account. After a correct test, the module loads the lists for the other settings from Dilovod.

## Settings

| Setting | What it does |
|---|---|
| **API URL** | The address of the Dilovod API. Default: `https://api.dilovod.ua`. |
| **API key** | The key of your Dilovod node. The DEXTORA core keeps it encrypted. |
| **Price type** | The Dilovod price list for the site prices. |
| **Warehouses** | The Dilovod warehouses for the site stock. The module adds up their stock. |
| **Send orders** | When the module sends an order to Dilovod: when the order is created, when it is paid, or when it gets a status. |
| **Order firm**, **Order warehouse**, **Order manager** | Default values for the sale order in Dilovod. |
| **Sync schedule** | How often stock and prices sync: every hour, every 6 hours or every day. |
| **Create missing products** | Default: off. What the module creates: TODO(spec). |

## Dilovod webhooks

Dilovod can tell the site that a user changed data in Dilovod. The module uses this call only as a signal. It reads the object from Dilovod again before it changes anything.

1. Copy the webhook URL from the module screen. The place on the screen: TODO(spec).
2. In Dilovod, open the settings of your API node.
3. Paste the webhook URL.
4. Select the objects for the webhook. The list of objects: TODO(spec).

> [!WARNING]
> Do not share the webhook URL. It contains a secret token.

## Next steps

- [Map products to Dilovod goods](guides/map-products.md)
- [Sync stock and prices](guides/sync-stock-prices.md)
- [Send orders to Dilovod](guides/send-orders.md)
