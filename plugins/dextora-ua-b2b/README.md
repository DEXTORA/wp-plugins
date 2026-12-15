# DEXTORA B2B Invoices for WooCommerce (`dextora-ua-b2b`)

Module of the DEXTORA plugin family: EDRPOU and RNOKPP checkout fields, the payment method "Invoice for bank transfer" and a Ukrainian invoice PDF with the NBU payment QR code.

- Spec: [docs/modules/ua-b2b.md](../../docs/modules/ua-b2b.md)
- Threat model (G0, approved): [docs/threat-models/ua-b2b.md](../../docs/threat-models/ua-b2b.md)
- User docs: [docs/user/woocommerce/dextora-ua-b2b/](../../docs/user/woocommerce/dextora-ua-b2b/)
- Requires the core plugin `dextora` (core API 1.0) and WooCommerce 9.9+.

## Layout

| Path | Content |
|---|---|
| `dextora-ua-b2b.php` | Plugin header and bootstrap only (registers on `dextora_register_modules`) |
| `src/` | PSR-4 classes, namespace `Dextora\B2B\` |
| `templates/invoice.php` | Invoice template (escaped text only) |
| `assets/js/` | Classic checkout script, block checkout payment method script (plain JS, no build) |
| `vendor-prefixed/` | dompdf 3.1 and its dependencies, prefixed by Strauss (`Dextora\B2B\Vendor\`), committed |
| `tests/unit/`, `tests/integration/` | PHPUnit tests |
| `wpml-config.xml` | Translatable gateway texts for WPML and Polylang |
| `uninstall.php` | Removes the module options; keeps order data |

## Third-party code

dompdf/dompdf 3.1.6 (LGPL-2.1), dompdf/php-font-lib 1.0.2 (LGPL-2.1-or-later), dompdf/php-svg-lib 1.0.2 (LGPL-3.0-or-later), masterminds/html5 2.13.0 (MIT), sabberworm/php-css-parser 9.5.0 (MIT). Fonts: DejaVu Sans (normal, bold) from dompdf.

To update them, change `composer.json`, then run from the repo root:

```sh
composer update --working-dir=plugins/dextora-ua-b2b
composer install --working-dir=packages/build/strauss   # PHP >= 8.0
php bin/strauss.php plugins/dextora-ua-b2b
php bin/strip-dompdf-fonts.php plugins/dextora-ua-b2b
```

`bin/strip-dompdf-fonts.php` removes the unused fonts and fixes two dynamic class names of php-font-lib that Strauss cannot rewrite. Commit `composer.lock` and `vendor-prefixed/`.

## Test

From the repo root: `composer test` (unit), integration tests in wp-env (see [docs/handbook/CI.md](../../docs/handbook/CI.md)).
