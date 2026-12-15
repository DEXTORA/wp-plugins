# Changelog

All notable changes of the `dextora-wayforpay` plugin. Format: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [0.1.0] - Unreleased

### Added

- Payment method "WayForPay" for the classic checkout and the Checkout block (`AbstractPaymentMethodType`, no input fields); HPOS and blocks compatibility declared.
- Purchase with `behavior=offline` and a redirect to the WayForPay payment page; the answer URL must be HTTPS on `secure.wayforpay.com`, else a fallback page posts a new signed attempt from the browser.
- References `<order id>-<attempt number>`, a new reference per attempt; one retry with a new reference on "Duplicate Order ID".
- Callback handler `?wc-api=dextora_wayforpay`: 64 KB body limit, JSON with a depth limit, merchant account and HMAC-MD5 signature check before any order lookup, amount and currency check in minor units, order lock, idempotency, no move back from a final status, mode-bound callbacks (live key → live orders, test key → test orders), signed `accept` answer, per-IP limit on invalid callbacks.
- Refunds through the REFUND API under the order lock, without automatic retry; an unknown result blocks new refunds until a status check.
- CHECK_STATUS on admin click and by Action Scheduler (after the setting, 2 h, 24 h; max 3; not for orders older than 7 days); signed answers only.
- Test mode (staff-only payment method, "TEST" notes, admin banner), audited credentials section (`manage_options`), secrets through the core secrets API.
- Order box, last 10 callbacks, diagnostics (local and remote), privacy export and erase, uninstall that keeps order data.
