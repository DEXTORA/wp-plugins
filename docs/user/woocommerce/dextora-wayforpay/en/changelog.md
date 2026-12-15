---
title: "DEXTORA WayForPay for WooCommerce: changelog"
nav_title: "Changelog"
description: "Changes of DEXTORA WayForPay for WooCommerce in each version. Version 0.1.0 is the first test release."
order: 99
updated: "2026-12-15"
applies_to: ">=0.1.0"
---

## 0.1.0 — test release

### Added

- Payment method **WayForPay** for the classic checkout and the Checkout block, with a redirect to the WayForPay payment page.
- Callback with signature, merchant account, amount and currency checks; protection against repeated and out-of-order callbacks.
- Order statuses from the WayForPay status.
- Full and partial refunds with **Refund … via WayForPay (DEXTORA)**.
- **Check status** button and automatic status checks of unpaid orders.
- Test mode with separate credentials; in test mode only shop staff see the payment method.
- Credentials that only an administrator can change, with a log line and an e-mail for each change.
- **WayForPay** box on the order screen and the list of the last 10 callbacks.
- Diagnostics checks, personal data export and erase, uninstall that keeps order data.
