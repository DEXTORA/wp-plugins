---
title: "DEXTORA Dilovod for WooCommerce for developers"
nav_title: "Developers"
description: "Data keys, the queue table, the webhook endpoint and the Dilovod API calls of the planned DEXTORA Dilovod for WooCommerce module."
order: 90
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

> [!NOTE]
> The module is planned. Names can change before the first release.

## Hooks

TODO(spec): the spec does not list public hooks yet.

## Data stored

| Where | Key or table | What |
|---|---|---|
| Product meta | `_dextora_dilovod_id` | Id of the mapped Dilovod good |
| Order meta | `_dextora_dilovod_doc_id` | Id of the Dilovod sale order |
| Order meta | `_dextora_dilovod_status` | Sync status |
| Customer meta | `_dextora_dilovod_person_id` | Id of the mapped Dilovod buyer |
| Table | `{prefix}dextora_dilovod_queue` | Jobs and results. Buyer data stays in the job only until the module sends it. |
| Option | `dextora_dilovod_secrets` | API key and webhook secret, encrypted by the DEXTORA core |

## Webhook endpoint

| URL | Check | Use |
|---|---|---|
| `?wc-api=dextora_dilovod&t=<secret>` | Secret token in the URL, size limit of the `packet` JSON | Signal only. The module reads the object again with `getObject` before it changes data. |

## Dilovod API calls

- Transport: `POST` to the API URL, `application/x-www-form-urlencoded`, form field `packet` with JSON `{version, key, action, params}`.
- Actions: `getObject`, `saveObject`, `setDelMark`, `request`, `listMetadata`, `getMetadata`, `call` (for example `saleOrderCreate`).
- Objects: `catalogs.goods`, `catalogs.persons`, `documents.saleOrder` and others. The module reads field names from `listMetadata` and `getMetadata` at run time.
- Concurrency: one worker with a database lock. Dilovod does not allow parallel calls.
