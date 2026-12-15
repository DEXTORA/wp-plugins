---
title: "DEXTORA WayForPay for WooCommerce for developers"
nav_title: "Developers"
description: "Hook, callback URL, REST route, order meta keys, options, wp-config constants and scheduled actions of the WayForPay module."
order: 90
updated: "2026-12-15"
applies_to: ">=0.1.0"
---

> [!NOTE]
> Version 0.1.0 is a test release (0.x). Names can change before version 1.0.

## Hook

| Hook | Arguments | When |
|---|---|---|
| `dextora_wayforpay_payment_approved` | `WC_Order $order`, `array $event` (`reference`, `status`, `payment_system`, `mode`) | After a verified "Approved" event completes the payment of an order. The array has no secret, no signature and no card data. |

## Endpoints

| Endpoint | Method | Access |
|---|---|---|
| `/?wc-api=dextora_wayforpay` | POST | WayForPay callback. Signed JSON body, max 64 KB. Answers `accept` only after a valid signature. |
| `/wp-json/dextora-wayforpay/v1/order-status?order=<id>&key=<order key>` | GET | Status of an order for the order-received page: `pending`, `paid` or `failed`. Needs the order key. |
| `/?dextora-wayforpay-pay=<order key>` | GET | Fallback page with a signed form to the WayForPay payment page, when the server call to WayForPay fails. |
| `admin-post.php?action=dextora_wayforpay_check&order_id=<id>` | GET | **Check status** button. Needs `edit_shop_orders` and a nonce. |

## Order meta

| Key | Content |
|---|---|
| `_dextora_wfp_reference` | Current WayForPay reference `<order id>-<attempt number>` |
| `_dextora_wfp_references` | Last 20 references of the order |
| `_dextora_wfp_attempt` | Last attempt number |
| `_dextora_wfp_mode` | `live` or `test` |
| `_dextora_wfp_status`, `_dextora_wfp_reason_code` | Last WayForPay status and reason code |
| `_dextora_wfp_card_mask`, `_dextora_wfp_payment_system`, `_dextora_wfp_fee` | Display data from WayForPay |
| `_dextora_wfp_history` | Last 20 events (source, status, reason code, reference, time, request id) |
| `_dextora_wfp_refund_unknown` | Set after a refund with an unknown result |
| `_dextora_wfp_checks` | Count of automatic status checks |

The module uses only the `WC_Order` API (HPOS and posts storage).

## Options and constants

| Name | Content |
|---|---|
| `dextora_wayforpay_settings` | Module settings (core settings API) |
| `dextora_wayforpay_secrets` | Encrypted secret keys (core secrets API) |
| `woocommerce_dextora_wayforpay_settings` | Gateway settings (title, description) |
| `dextora_wayforpay_callbacks`, `dextora_wayforpay_sig_fails` | Last 10 callbacks, signature failure times |
| `DEXTORA_WAYFORPAY_SECRET_KEY`, `DEXTORA_WAYFORPAY_TEST_SECRET_KEY` | Optional `wp-config.php` constants for the keys |

## Scheduled actions

Action Scheduler hook `dextora_wayforpay_check_status` (group `dextora-wayforpay`), argument: order id. At most 3 checks per order; none for orders older than 7 days.

## Uninstall

Uninstall deletes the options, the secret keys, the gateway settings, the locks and the scheduled actions. It keeps the order meta and the order notes.
