# DEXTORA (core plugin)

The core plugin of the DEXTORA family: admin shell, module catalog, settings, log and diagnostics.
Architecture and the module contract: [docs/handbook/ARCHITECTURE.md](../../docs/handbook/ARCHITECTURE.md), [docs/handbook/MODULE-API.md](../../docs/handbook/MODULE-API.md).

Status: phase 1 backend (core API 1.0). Module registry, settings, secrets, log, diagnostics, catalog, onboarding and telemetry consent, with REST routes under `dextora/v1`, and the pure-PHP library parts (validators, NBU payment QR; see [Library](#library)). The React admin UI comes in a later PR. Contract details: [ADR 0013](../../docs/decisions/0013-core-api-1-0-contract-details.md), catalog: [ADR 0012](../../docs/decisions/0012-catalog-wordpress-org-query.md).

## Layout

| Path | Content |
|---|---|
| `dextora.php` | Plugin header and bootstrap only |
| `src/` | PSR-4 classes, namespace `Dextora\Core\` |
| `src/Lib/` | Shared PHP library (see [Library](#library)) |
| `vendor-prefixed/` | Third-party runtime code, prefixed by Strauss (generated, committed) |
| `composer.json`, `composer.lock` | Runtime dependencies of the plugin |
| `includes/functions.php` | Public API functions |
| `catalog/modules.json` | Bundled static module catalog |
| `languages/` | `.pot` file |
| `tests/unit/` | PHPUnit unit tests (Brain Monkey) |
| `tests/integration/` | Integration tests with the WordPress test library (wp-env, Docker) |
| `uninstall.php` | Removes the core options (log table only with "Delete data on uninstall") |

## Library

Pure-PHP parts of the shared library (MODULE-API.md §8, ADR 0009). They have no WordPress dependency, so unit tests run without WordPress. Modules call them through `dextora()`: `Plugin::validate()` and `Plugin::nbu_qr()` create the services lazily, like the other core services. `nbu_qr()` is new public API (additive, core API minor); `Settings\Validators` (field types `iban`, `edrpou`) uses the same check digit code (`Lib\Validate\Checksum`).

### Validators: `dextora()->validate()`

Class `Dextora\Core\Lib\Validate\Validators`. Every method takes an untrusted value of any type, never throws, and returns the normalised string or `null` when the value is not valid.

| Method | Valid input | Returns |
|---|---|---|
| `edrpou( $code )` | 8 digits, check digit of python-stdnum `ua/edrpou` with the second pass [S21]; spaces and hyphens are removed | the 8 digits (leading zeros kept) |
| `rnokpp( $code )` | 10 digits, check digit of python-stdnum `ua/rntrc` [S22] | the 10 digits |
| `iban_ua( $iban )` | `UA` + 27 characters (6-digit NBU bank id, 19-character account), ISO 7064 MOD 97-10 [S31]; spaces removed, upper case | IBAN in electronic format |
| `phone_ua( $phone )` | `+380`, `00380`, `380` or `0` + 9 digits (first digit not 0) [S30] | `+380XXXXXXXXX` |
| `iban( $iban )` | any IBAN: 15–34 characters, MOD 97-10 (field type `iban`, MODULE-API.md §6); additive helper, not yet in the MODULE-API §8 table | IBAN in electronic format |

The check digit functions are in `Dextora\Core\Lib\Validate\Checksum`.

### NBU payment QR: `dextora()->nbu_qr()`

Class `Dextora\Core\Lib\Qr\NbuQr`, by NBU Resolution No. 97 of 19.08.2025 [S20], formats `002` (default) and `003`. The rules, the decisions and the TODO(spec) items are in [docs/modules/ua-b2b.md §7.4](../../docs/modules/ua-b2b.md#74-nbu-payment-qr-code).

```php
try {
	$qr      = dextora()->nbu_qr();
	$payload = $qr->build(
		array(
			'recipient'      => $supplier_name,
			'iban'           => $supplier_iban,
			'recipient_code' => $supplier_code,
			'amount'         => $total_minor, // int, kopiyky.
			'purpose'        => $purpose,
		)
	);
	$svg = $qr->svg( $payload ); // Markup: numbers and an escaped label only.
	$png = $qr->png( $payload ); // Needs ext-gd.
	$text = $payload->fields();  // Print these values on the invoice: they equal the QR data.
} catch ( \Dextora\Core\Lib\Qr\NbuQrException $error ) {
	// $error->get_field(), $error->get_reason(): build the invoice without the QR, show an admin error.
}
```

- `build()` validates every field and throws `NbuQrException` (field + reason code; the message never contains input). The input keys are listed in the class doc block.
- `NbuQrPayload` holds the elements, the bytes, the link (`url()`) and the named values (`fields()`).
- The image: chillerlan/php-qrcode 5.0.5 makes the module matrix; `QrRenderer` draws SVG or PNG with a 4-module quiet zone, the white circle of Annex 1 item 11 and the ₴ sign. No remote resource, no font file.

### Third-party code (Strauss)

chillerlan/php-qrcode 5.0.5 (MIT or Apache-2.0, used under MIT; PHP ^7.4) and chillerlan/php-settings-container are in `vendor-prefixed/` under the namespace `Dextora\Core\Vendor\` [S29]. `Dextora\Core\Lib\VendorAutoload::ensure()` loads them only when a QR code is rendered. To update them, change `composer.json`, then run from the repo root:

```sh
composer update --working-dir=plugins/dextora
composer install --working-dir=packages/build/strauss   # PHP >= 8.0
php bin/strauss.php plugins/dextora
```

Commit `composer.lock` and `vendor-prefixed/`. The gates skip `vendor-prefixed/` (PHPCS, PHPStan, Psalm, Semgrep); PHP lint and the license and audit checks still cover it.

## Test

Run the checks from the repo root (see [docs/handbook/CI.md](../../docs/handbook/CI.md)):

```sh
composer install
composer test
composer phpcs
composer phpstan
composer psalm
```

Integration tests need Docker; see "Integration tests" in [CI.md](../../docs/handbook/CI.md).

## Translations

Regenerate `languages/dextora.pot` after string changes. WP-CLI `i18n` comes from Composer (dev dependency):

```sh
composer make-pot
composer check:pot
```

CI job "POT up to date" fails when the file is out of date.
