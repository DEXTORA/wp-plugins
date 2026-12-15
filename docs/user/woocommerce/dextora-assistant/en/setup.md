---
title: "Set up DEXTORA Assistant for WooCommerce"
nav_title: "Setup"
description: "Connect the site to the DEXTORA Assistant service, then set the chat widget, the CRM partner, the custom fields and the debug log."
order: 20
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

## Connect the site

1. In wp-admin, open the plugin screen in the **DEXTORA** menu.
2. Read the list of data that the plugin sends to the service.
3. Click **Connect**.
4. Confirm the connection in the service panel. The steps in the panel: TODO(spec).
5. Go back to wp-admin.

The **Connection status** shows **Connected**. The chat widget is on.

## Settings

| Setting | What it does |
|---|---|
| **Connection status** | **Connected**, **Not connected** or **URL mismatch**. Read only. |
| **Service region** | Shows only when the service has more than one region. Values: TODO(spec). |
| **Widget on** | Shows the chat widget on the site. Default: on after you connect. |
| **Hide widget on** | Pages, post types and the checkout where the widget does not show. |
| **CRM partner** | The address of the CRM partner, a one-time code, the status and the fingerprint of the secret. |
| **Custom fields for CRM** | Product meta and ACF fields that the CRM can read and write. |
| **Debug log** | Writes more detailed lines to the log. It turns off after 24 hours. |

## Settings from the service

The service defines more settings sections. The plugin shows them on its screen. When you save, the plugin sends the values to the service with a version check. The plugin behavior on a version conflict: TODO(spec).

## Next steps

- [Hide the chat widget on some pages](guides/hide-widget.md)
- [Disconnect the site or rotate the secret](guides/connection.md)
