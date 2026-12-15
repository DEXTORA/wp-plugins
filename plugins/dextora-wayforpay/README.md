# DEXTORA WayForPay for WooCommerce (`dextora-wayforpay`)

Module of the DEXTORA plugin family: WayForPay payment gateway for WooCommerce with the WayForPay payment page (redirect), signed callbacks, refunds and status checks.

- Spec: [docs/modules/wayforpay.md](../../docs/modules/wayforpay.md)
- Threat model (G0, approved 2026-12-15): [docs/threat-models/wayforpay.md](../../docs/threat-models/wayforpay.md)
- User docs: [docs/user/woocommerce/dextora-wayforpay/](../../docs/user/woocommerce/dextora-wayforpay/)
- Requires the core plugin `dextora` (core API 1.0) and WooCommerce 9.9+.
- G4 (payment readiness): external review before 1.0. Until then the module ships as 0.x.

## Layout

| Path | Content |
|---|---|
| `dextora-wayforpay.php` | Plugin header and bootstrap only (registers on `dextora_register_modules`; callback fallback answer when the module does not boot) |
| `src/Payments/` | Protocol: signatures, Purchase fields, callback processor, status map and applier, refunds, status checks, HTTP client (PHPStan level 10) |
| `src/Gateway/` | WooCommerce gateway and the block checkout integration |
| `src/Front/` | Callback endpoint, fallback payment page, order-received text and status REST route |
| `src/Admin/` | Order box, "Check status" action, test-mode banner, gateway screen block |
| `src/Support/` | Keys, config, order lock, rate limiter, log, stats, admin e-mail |
| `assets/js/` | Block checkout payment method, return-page status poll, fallback page submit (plain JS, no build) |
| `tests/unit/`, `tests/integration/` | PHPUnit tests (Brain Monkey; WordPress test library in wp-env) |
| `uninstall.php` | Removes the module options, secrets, locks and scheduled actions; keeps order data |

No third-party runtime code.

## Test

```sh
composer test                                   # unit tests (repo root)
npx wp-env start
npx wp-env run tests-cli --env-cwd=wp-content/dextora-repo vendor/bin/phpunit -c phpunit-integration.xml.dist
```

Sandbox contract test (network; the public test merchant of the WayForPay docs, by link: https://wiki.wayforpay.com/en/view/852472):

```sh
DEXTORA_WFP_SANDBOX_ACCOUNT=<test merchant> DEXTORA_WFP_SANDBOX_KEY=<test key> vendor/bin/phpunit --group sandbox
```

Never put real merchant keys into tests, fixtures or CI.
