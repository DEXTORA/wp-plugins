---
title: "DEXTORA Assistant for WooCommerce: overview"
nav_title: "Overview"
description: "Planned free connector plugin for the DEXTORA Assistant service: chat widget on the site, secure connection and catalog access."
order: 1
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

> [!NOTE]
> This module is planned. It is not released and it is not on wordpress.org. This page describes the planned functions from the module specification.

## What the plugin does

The plugin connects a WordPress site to the DEXTORA Assistant service. The AI, the conversations and the messaging channels run on the service. The plugin runs no AI on the site.

| Function | Description |
|---|---|
| Secure connection | You click **Connect**. The plugin connects the site to your service account. The connection is bound to the site address. |
| Chat widget | The plugin adds the chat widget of the service to the site. You can hide it on some pages. |
| Cart context | The widget gets a short cart summary from the site: items, totals, currency and language. |
| Settings from the service | The service defines settings sections. You edit them in wp-admin. |
| Conversations | A read-only list of conversations and messages in wp-admin. The service can turn it off. |
| Catalog access | The service and its CRM partner can read and update the WooCommerce catalog through signed requests. |
| Diagnostics | Local checks. Remote checks and a report to support run only when you click. |

## The plugin and the service

- The plugin is free and uses the GPL-2.0-or-later license. The plugin locks no function.
- The DEXTORA Assistant service is a separate paid service of DEXTORA with its own terms.
- The plugin sends no data to the service before you click **Connect** and accept the list of data.

## Requirements

- The DEXTORA core plugin ([install the core](../../dextora/en/install.md)).
- WordPress 6.5 or later.
- PHP 7.4 or later.
- WooCommerce: optional. The catalog functions need WooCommerce.
- An account of the DEXTORA Assistant service.

## Limits of the first version

- No Telegram or other messaging channels on the site.
- No AI calls from the site.
- CRM partner functions in the first public version: TODO(spec).

## Next steps

1. [Install the plugin](install.md).
2. [Connect the site](setup.md).
