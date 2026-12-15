---
title: "DEXTORA IBAN Payments for WooCommerce: for developers"
nav_title: "Developers"
description: "Webhook URL, order meta keys, the transactions table, secrets and bank request limits of the planned DEXTORA IBAN Payments module."
order: 90
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

> [!NOTE]
> The module is planned. The names on this page come from the module specification. They can change with the code.

## Hooks and filters

Public hooks and filters of the module: TODO(spec).

## monobank webhook

| Request | URL | Check | Answer |
|---|---|---|---|
| GET (validation) | `?wc-api=dextora_iban_mono&t=<secret>` | The secret matches | HTTP 200, empty body |
| POST `StatementItem` | Same URL | The secret matches. JSON with a size limit. `account` equals the configured account. | HTTP 200 within 5 seconds. The module only adds a job to the queue. |

The webhook secret is random, and you can change it. A webhook only starts a check. The module confirms the payment with a statement request before it changes an order. PrivatBank has no webhook: the module uses scheduled checks.

## Bank request limits

- monobank: at most one request in 61 seconds for each token, for all jobs. A database lock controls this.
- monobank: the check asks only for the period since the last seen transaction, minus 10 minutes, max 31 days.
- PrivatBank: the module pages with `followId`. When the bank `phase` is not `WRK`, the module tries again later.

## Data keys

| Where | Key | Content | Personal data |
|---|---|---|---|
| Order meta | `_dextora_iban_reference` | Payment reference | No |
| Order meta | `_dextora_iban_txn` | Bank, transaction ID, time, amount | No |
| Order meta | `_dextora_iban_payer` | Payer name and masked IBAN | Yes |
| Table | `{prefix}dextora_iban_txns` | Incoming transactions: ID, bank, time, amount, currency, purpose, payer name, payer code, status, order ID | Yes |
| Secrets | `dextora_ua_iban_payments_secrets` | monobank token, PrivatBank token, webhook secret | n/a |

The module stores only incoming payments. A scheduled job deletes rows older than the retention setting. The module adds privacy export and erase for buyer data.

## Secrets in wp-config.php

The core reads module secrets from `wp-config.php` constants in the form `DEXTORA_<ID>_<KEY>`. A constant overrides the saved value and locks the field. The exact constant names of this module: TODO(spec).

## Settings

The settings use the ids `recipient_name`, `recipient_code`, `iban`, `bank_name`, `reference_format`, `purpose_template`, `mono_enabled`, `mono_token`, `mono_account`, `mono_webhook`, `privat_enabled`, `privat_token`, `privat_account`, `poll_interval`, `match_rules` and `hold_days`.
