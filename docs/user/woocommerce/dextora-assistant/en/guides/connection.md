---
title: "Disconnect the site or rotate the secret"
nav_title: "Connection"
description: "Disconnect the site from the DEXTORA Assistant service, make a new connection secret, and connect again after a change of the site address."
order: 30
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

## Disconnect the site

1. Open the plugin screen in the **DEXTORA** menu.
2. Click **Disconnect**.

The plugin removes the secret and tells the service. The widget no longer shows.

## Rotate the secret

1. Open the plugin screen in the **DEXTORA** menu.
2. Click **Rotate secret**.

The plugin makes a new secret. For a short time, the service also accepts the old secret. The length of this time: TODO(spec).

## Connect again after an address change

The connection is bound to the site address. A copy of the site, for example a staging copy, has a different address. The plugin then shows **URL mismatch** and stops signed requests.

1. Open the plugin screen on the site with the new address.
2. Click **Connect**.
3. Confirm the connection in the service panel.

> [!WARNING]
> Do not connect a staging copy to the account of the live store. The service would get events from the copy as if they came from the live store.
