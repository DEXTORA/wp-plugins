---
title: "DEXTORA Installments for WooCommerce: for developers"
nav_title: "Developers"
description: "Callback URLs, order meta keys, secrets storage and block checkout data of the planned DEXTORA Installments for WooCommerce module."
order: 90
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

> [!NOTE]
> The module is planned. The names on this page come from the module specification. They can change with the code.

## Hooks and filters

Public hooks and filters of the module: TODO(spec).

## Callback URLs

| Bank | URL | Check |
|---|---|---|
| PrivatBank | `?wc-api=dextora_inst_privatbank` | SHA-1 signature of the bank, `storeId` equals the setting |
| monobank | `?wc-api=dextora_inst_monobank` | HMAC-SHA256 over the raw body, from the `signature` header |

A callback is only a trigger. After each callback, the module calls the bank state endpoint. The state result decides the order status. Final states never move back.

## Block checkout

Each bank has its own `AbstractPaymentMethodType` integration. The parts selector sends the number of parts in `paymentMethodData` of the Store API checkout request. The server checks all rules again.

## Data keys

| Where | Key | Content |
|---|---|---|
| Order meta | `_dextora_inst_provider` | Bank |
| Order meta | `_dextora_inst_parts` | Number of parts |
| Order meta | `_dextora_inst_bank_order_id` | PrivatBank `orderId` or monobank `order_id` |
| Order meta | `_dextora_inst_state`, `_dextora_inst_sub_state` | Last bank state |
| Order meta | `_dextora_inst_history` | Last 20 events |
| Order meta | `_dextora_inst_return_ids` | monobank `store_return_id` list |
| Secrets | `dextora_ua_installments_secrets` | Secrets of each bank, encrypted by the core |

The module uses HPOS-safe order meta through the core.

## Scheduled jobs

The module uses Action Scheduler to check the state of open orders. The schedule: TODO(spec).

## Settings

The settings use the ids `<p>_enabled`, `<p>_mode`, `<p>_store_id`, `<p>_secret`, `<p>_parts_min`, `<p>_parts_max`, `<p>_amount_min`, `<p>_amount_max`, `<p>_categories`, `<p>_exclude_products`, `<p>_merchant_type` and `<p>_confirm_mode`. `<p>` is the bank id: TODO(spec).
