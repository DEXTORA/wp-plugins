---
title: "DEXTORA Assistant for WooCommerce for developers"
nav_title: "Developers"
description: "Request signing, endpoints, the heartbeat and catalog API rules of the planned DEXTORA Assistant for WooCommerce connector plugin."
order: 90
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

> [!NOTE]
> The module is planned. The contract between the plugin and the service is not written yet. Names can change before the first release.

## Request signing

- All requests between the plugin and the service use HMAC-SHA256 signatures.
- The signing keys come from the shared secret through HKDF.
- Each request has a timestamp and a nonce.
- The plugin checks the signature of every incoming request and response.
- Clock skew limit and replay window: TODO(spec).

## Endpoints

| Endpoint | Use |
|---|---|
| Cart context | Same-origin endpoint for the widget. Returns a cart summary with `Cache-Control: no-store`. |
| Health | Signed health endpoint for the service. |
| Catalog REST routes | Signed routes for the service and the CRM partner. Route names: TODO(spec). |

## Catalog API rules

- Read products, categories and custom fields.
- Create and update products and variations with idempotency keys and optimistic locks.
- Upload media with a content-type check. SVG is not allowed.
- Send product events (created, updated, deleted) to the CRM with retries.
- Use a separate secret for each CRM partner.

## Heartbeat

Every 12 hours, through Action Scheduler or WP-Cron. It sends only versions and feature flags.

## Hooks

TODO(spec): the spec does not list public hooks yet.
