---
title: "Read the event log"
description: "Find module events in the DEXTORA event log. Filter by module, level, date, order or request id, and export a redacted CSV file."
order: 40
updated: "2026-12-14"
applies_to: "unreleased"
draft: true
nav_title: "Event log"
---

## What the log keeps

- Each line has the time (UTC), the level, the module, a code, a message and the related order.
- Levels: `debug`, `info`, `warning`, `error`. The log writes `debug` lines only when the debug mode is on.
- The core removes keys, passwords, card data, phone numbers, e-mails and IBANs from the lines before it writes them.
- The log keeps lines for 30 days by default. Change it in **DEXTORA > Settings** (7–90 days).
- When WooCommerce is active, the lines also go to **WooCommerce > Status > Logs**.

## Find an event

1. Go to **DEXTORA > Log and diagnostics**.
2. Select the module in the filter.
3. Select the level, for example `error`.
4. Set the date range.
5. Click a line to open the detail panel with the context.

To find all events of one order, type the order id in the order filter. To find all lines of one request, type the request id. The order note and the log line show the same request id.

## Export the log

1. Set the filters.
2. Click the export button: TODO(spec).
3. Save the CSV file.

The export is redacted, like the log.

## Clear the log of a module

1. Select the module in the filter.
2. Click the clear button: TODO(spec).
3. Confirm the action.

> [!WARNING]
> Export the log before you clear it. You cannot restore cleared lines.
