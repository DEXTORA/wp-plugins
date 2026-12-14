# Module API (core API 1.x)

This file is the contract between the core plugin `dextora` and every module plugin.
A module author follows these rules. The code snippets are illustrative. The final names come with the core code.

This file applies to every DEXTORA module, current and future.

Related: [ARCHITECTURE.md](ARCHITECTURE.md), [SECURITY.md](SECURITY.md), [QUALITY.md](QUALITY.md), [UI.md](UI.md), [BUSINESS-FIT.md](BUSINESS-FIT.md), [NEW-MODULE.md](NEW-MODULE.md).

## 1. Rules in short

1. Put `Requires Plugins: dextora` in the main plugin header. Add `woocommerce` when the module needs WooCommerce.
2. Do not run module code at file load. Register the module on the core hook only.
3. Give a manifest. The core reads it, checks the core API version and boots the module.
4. Use the core services (settings, secrets, log, HTTP, orders, signatures). Do not copy them.
5. Use your own text domain (= the plugin slug), your own PHP namespace and your own option prefix.
6. Choose the slug and the display name by [ADR 0010](../decisions/0010-geo-markets-in-slugs-and-catalog.md) and declare the `markets` of the module.
7. Pass all gates in [SECURITY.md](SECURITY.md) before release.

## 2. Plugin header

```php
<?php
/**
 * Plugin Name:       DEXTORA WayForPay Payments
 * Description:       WayForPay payment gateway for WooCommerce (classic and block checkout).
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  dextora, woocommerce
 * Author:            DEXTORA
 * Author URI:        https://dextora.agency/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       dextora-wayforpay
 * Domain Path:       /languages
 * WC requires at least: 9.9
 * WC tested up to:   <current>
 *
 * @package Dextora\WayForPay
 */
```

Notes:

- `Requires Plugins` takes wordpress.org slugs, comma separated. WordPress 6.5+ blocks activation of the module while a required plugin is not active (see ARCHITECTURE.md §3).
- The plugin name must not start with a third-party trademark (ARCHITECTURE.md §2.1).
- `WC requires at least` and `WC tested up to` are WooCommerce headers. WooCommerce shows a compatibility warning from them.

## 3. Load order and the boot hook

WordPress loads active plugins in the sorted order of their paths. `dextora-ua-b2b/dextora-ua-b2b.php` sorts before `dextora/dextora.php`, because `-` (0x2D) is lower than `/` (0x2F). Thus a module file loads **before** the core file. For this reason:

- A module must not call core functions at file load.
- The core fires its hooks on `plugins_loaded`. All core functions exist at that time.

Core hooks (in order):

| Hook | When | Use |
|---|---|---|
| `dextora_loaded` | `plugins_loaded`, priority 5 | Core services are ready. |
| `dextora_register_modules` | right after `dextora_loaded` | Call `dextora_register_module()`. |
| `dextora_modules_booted` | after all compatible modules booted | Cross-module integration. |

Lifecycle hooks (ADR 0011), module id first: `dextora_module_registered`, `dextora_module_upgraded( $id, $old, $new )`, `dextora_module_booted`, `dextora_module_boot_failed( $id, $reason )`, `dextora_module_enabled_changed( $id, $enabled )`, `dextora_settings_saved( $owner_id, $new, $old, $changed )`. A module that throws in `boot` gets the status `error`; the other modules still boot.

Minimal module bootstrap:

```php
namespace Dextora\WayForPay;

defined( 'ABSPATH' ) || exit;

const VERSION = '1.0.0';
const FILE    = __FILE__;

add_action( 'dextora_register_modules', static function () {
	dextora_register_module(
		array(
			'id'                => 'wayforpay',
			'plugin_file'       => plugin_basename( FILE ),
			'name'              => static fn () => __( 'WayForPay payments', 'dextora-wayforpay' ), // Lazy: translated after init.
			'version'           => VERSION,
			'markets'           => array( 'ua' ),      // ISO 3166-1 alpha-2, lower case; array( '*' ) = all.
			'languages'         => array( 'uk', 'en' ), // Default UI languages (§4.1).
			'core_api'          => '1.2',            // Minimum core API (same major).
			'requires'          => array( 'woocommerce' => '9.9' ),
			'capability'        => 'manage_woocommerce',
			'settings'          => __NAMESPACE__ . '\\settings_schema',
			'secrets'           => array( 'secret_key' ),
			'diagnostics'       => __NAMESPACE__ . '\\diagnostics',
			'privacy'           => __NAMESPACE__ . '\\privacy_info',
			'docs_url'          => 'https://dextora.agency/en/plugins/woocommerce/dextora-wayforpay/',
			'service_url'       => 'https://dextora.agency/<service page, owner decides>',
			'icon'              => 'assets/icon.svg',
			'external_services' => array( 'wayforpay' ),
			'boot'              => array( Plugin::class, 'boot' ),
		)
	);
} );

// Safety net: core is missing (for example a must-use install or WP-CLI --skip-plugins).
add_action( 'plugins_loaded', static function () {
	if ( ! did_action( 'dextora_loaded' ) ) {
		add_action( 'admin_notices', __NAMESPACE__ . '\\notice_core_missing' );
	}
}, 20 );
```

## 4. Manifest fields

| Field | Type | Required | Meaning |
|---|---|---|---|
| `id` | string `[a-z0-9-]{2,32}` | yes | Unique module id = the slug without `dextora-` (e.g. `ua-b2b`, `wayforpay`). `core` and `dextora` are reserved. In option names, table names, hook names and PHP identifiers, write it with underscores (`dextora_ua_b2b_settings`). Also the log source. |
| `markets` | string[] | yes | Markets of the module: ISO 3166-1 alpha-2 codes in lower case (`ua`, `pl`, `bg`), `eu` for EU-wide, or `["*"]` for market-agnostic modules. The catalog and the wizard use it (ARCHITECTURE.md §7). |
| `languages` | string[] | no | Default UI languages to ship and test first (§4.1). Default: from the market table. |
| `plugin_file` | string | yes | `plugin_basename()` of the module main file. Must be `dextora-<id>/<file>.php`. |
| `name` | string or callable → string | yes | Name in the catalog and menu. Use a callable for the translated name (translations load after `plugins_loaded`, ADR 0011). |
| `version` | semver string | yes | Module version. |
| `core_api` | `MAJOR.MINOR` | yes | Minimum core API. The major must be equal to the core API major. |
| `requires` | map slug → min version | no | Other plugins (for example `woocommerce`). The core checks the versions and shows a clear status. |
| `capability` | string | no | Capability for the module screens. Default `manage_woocommerce` when WooCommerce is required, else `manage_options`. |
| `settings` | callable → array | no | Settings schema (§6). |
| `secrets` | string[] | no | Setting keys that the core stores as secrets (§7). |
| `diagnostics` | callable → Check[] | no | Diagnostic checks (§10). |
| `privacy` | callable → array | no | Data the module stores and sends; text for the privacy policy guide (§12). |
| `docs_url` | URL | no | Module page on dextora.agency: `https://dextora.agency/<lang>/plugins/<platform>/<slug>/` ([../user/README.md §9](../user/README.md#9-links-from-the-plugins), ADR 0011). |
| `service_url` | URL | yes | Matching DEXTORA service page for the "Need setup or custom work?" block ([BUSINESS-FIT.md](BUSINESS-FIT.md)). The core adds the UTM tags. |
| `error_codes` | string[] | no | Error codes the module counts for opt-in telemetry ([TELEMETRY.md](TELEMETRY.md)). Codes only, never messages. |
| `icon` | path in module | no | SVG icon for the catalog (static file, not user content). |
| `external_services` | string[] | no | Ids of external services. The core lists them in diagnostics and in the readme check. |
| `boot` | callable | yes | Called once when the module is compatible and enabled. |
| `upgrade` | callable `( $old, $new )` | no | Called once before `boot` when the module version changed (ADR 0011). |

The core rejects a manifest with a missing required field, a field of the wrong type or an unknown field. It writes the reason to the log and shows it in the catalog. An invalid optional `docs_url` or `icon` is dropped and logged; the manifest stays valid.

### 4.1 Text domain and default UI languages

- Text domain = plugin slug (`dextora-ua-b2b`). See [I18N.md](I18N.md).
- Source strings are in English for every module, also for country-specific modules (translate.wordpress.org needs English source strings).
- Default UI languages per market (the module ships and tests these first; other languages come from translate.wordpress.org):

| Market | Default UI languages |
|---|---|
| `ua` | `uk`, `en` |
| `*` (market-agnostic) | `en`, `uk` |
| other markets | the official language(s) of the country + `en` (set in the module spec; e.g. `pl` → `pl`, `en`; `bg` → `bg`, `en`) |

- Fixed-language documents (for example a Ukrainian invoice) stay in the market's document language (I18N.md §2).

## 5. Core API versions

The core has two versions:

- The plugin version (for example `1.4.2`). It changes with every release.
- The core API version `DEXTORA_CORE_API` (for example `1.2`). It changes only when the public PHP API, hooks, REST routes or JS API change.

Rules:

| Change in core | Core API change |
|---|---|
| New function, new hook, new optional manifest field | MINOR +1 |
| Bug fix with the same signatures | none |
| Removed or changed signature, removed hook | MAJOR +1 (only after a deprecation period, see below) |

Compatibility check when a module registers:

| Case | Result |
|---|---|
| Same major, core minor ≥ module `core_api` minor | The module boots. |
| Same major, core minor < module minor | The module does not boot. The catalog shows "Update DEXTORA to use this module". The core shows one admin notice on DEXTORA screens and on the Plugins screen only. |
| Different major | The module does not boot. The catalog shows "This module needs DEXTORA core API X". |
| Module does not register at all | The catalog shows the plugin as "Installed, not connected". |

Deprecation: the core keeps a deprecated function for one full major cycle. It calls `_deprecated_function()` and writes one log line per request.

A module must not fail with a fatal error when it does not boot. Checkout, orders and payment callbacks of other modules must keep their function.

Payment modules have one extra rule: when a payment module does not boot, its callback URL must still answer. The module registers a minimal callback route outside the boot path. The route logs the call and returns an error status so that the provider retries later. This prevents lost payment status updates after a failed core update.

## 6. Settings schema

The core renders all module settings from a schema. A module does not write its own settings HTML.

```php
function settings_schema(): array {
	return array(
		'sections' => array(
			array(
				'id'     => 'account',
				'title'  => __( 'Merchant account', 'dextora-wayforpay' ),
				'fields' => array(
					array(
						'id'       => 'merchant_account',
						'type'     => 'text',
						'label'    => __( 'Merchant login', 'dextora-wayforpay' ),
						'required' => true,
						'pattern'  => '^[A-Za-z0-9_.-]{1,64}$',
					),
					array(
						'id'    => 'secret_key',
						'type'  => 'secret',
						'label' => __( 'Secret key', 'dextora-wayforpay' ),
					),
					array(
						'id'      => 'test_mode',
						'type'    => 'toggle',
						'label'   => __( 'Test mode', 'dextora-wayforpay' ),
						'default' => true,
					),
				),
			),
		),
	);
}
```

Field types (core API 1.0):

| Type | Stored as | Core sanitiser |
|---|---|---|
| `text` | string | `sanitize_text_field`, optional `pattern`, `max_length` |
| `textarea` | string | `sanitize_textarea_field` |
| `email` | string | `sanitize_email` + `is_email` |
| `url` | string | `esc_url_raw` + https check when `https_only` |
| `number` | int | `absint` or int with `min`, `max` |
| `money` | int (minor units) | integer only, no floats |
| `toggle` | bool | strict bool |
| `select`, `radio` | string | value must be in `options` |
| `multiselect` | string[] | each value must be in `options` |
| `secret` | encrypted string | see §7, never sent back to the browser |
| `iban` | string | upper case, no spaces, ISO 13616 mod-97 check |
| `edrpou` | string | 8 digits + checksum (core helper) |
| `media` | attachment id | image only, see SECURITY.md (no SVG) |
| `order_status` | string | must be a registered WooCommerce status |
| `readonly` | none | display only (for example the callback URL) |

Extra keys for every field: `help`, `default`, `required`, `show_if` (simple condition on another field), `validate` (callable for module checks, returns `true` or `WP_Error`).

### 6.1 Section capability and audit

Extra keys for every section:

| Key | Type | Default | Meaning |
|---|---|---|---|
| `capability` | string | the module `capability` (`manage_woocommerce` for shop modules) | Capability to change the fields of this section. Use it only to require more rights than the module capability (for example `manage_options` instead of `manage_woocommerce`). |
| `audit` | bool | `false` | When `true`, each change of a field in the section writes a log line and sends an e-mail to the site admin address. |

Rules:

- Sensitive sections must set `capability` to `manage_options` and `audit` to `true`. Sensitive means: payout or supplier bank details (IBAN, account, recipient name and code), merchant account ids, callback or API base URLs.
- REST: the save route compares the new values with the stored values per section. A change in a section without its capability fails the whole save with 403. No field is saved.
- REST: the read route marks such a section `locked: true` for the current user.
- UI: a locked section shows its fields read-only with the text "Only an administrator can change this section." The UI lock is not a control; the REST check is.
- Audit log line: code `core.settings.audit`, module id, section id, user id, changed field ids, request id. For `iban` and `secret` fields the line has only the last 4 characters of the old and new value; for other fields no values.
- Audit e-mail: to the `admin_email` option of the site; subject "DEXTORA: <module name> — <section title> changed"; body with the same data as the log line, the time (UTC) and a link to the module screen. No full values.

Example:

```php
array(
	'id'         => 'supplier',
	'title'      => __( 'Supplier bank details', 'dextora-ua-b2b' ),
	'capability' => 'manage_options',
	'audit'      => true,
	'fields'     => array( /* supplier_name, supplier_code, supplier_iban, supplier_bank */ ),
),
```

Storage: one option `dextora_<id>_settings`, `autoload` off. Read with:

```php
$settings = dextora()->settings( 'wayforpay' );
$merchant = $settings->get( 'merchant_account' );
```

Saving: the core saves through its REST route `dextora/v1/modules/<id>/settings`. The route checks the module `capability`, the section `capability` of each changed section (§6.1) and the REST nonce. The core sanitises each field by type, then calls the field `validate`. The save fails as a whole when one field fails. The UI shows the error under that field.

Filter for changes before save: `dextora_<id>_settings_before_save( array $new, array $old )`.

## 7. Secrets

```php
$secret = dextora()->secrets( 'wayforpay' )->get( 'secret_key' ); // string or null.
```

- The core stores secrets in the option `dextora_<id>_secrets`, `autoload` off, encrypted (see ARCHITECTURE.md §9 and SECURITY.md G4).
- A wp-config constant wins over the stored value. Name: `DEXTORA_<ID>_<KEY>` in upper case, for example `DEXTORA_WAYFORPAY_SECRET_KEY`. The UI then shows "Set in wp-config.php" and locks the field.
- The UI shows only "set / not set" and the last 4 characters (only for values of 8 or more characters). The REST route never returns the value.
- When the encryption key or the salt changes, a stored secret becomes "not readable". The module then needs setup (ADR 0011).
- An empty submit keeps the stored value. A "Remove" button clears it.

## 8. Shared PHP library

All services come from `dextora()` (a container that the core builds). Modules must not create these objects themselves.

| Service | Call | Main methods |
|---|---|---|
| Log | `dextora()->log( 'wayforpay' )` | `debug\|info\|warning\|error( string $code, string $message, array $context = [] )` |
| HTTP | `dextora()->http( 'wayforpay' )` | `post_json( $url, array $body, array $opts )`, `get( $url, array $opts )` → `Dextora\Http\Response` |
| Orders | `dextora()->orders()` | `get( $id )`, `add_note( $order, $text, $customer = false )`, `meta_get\|meta_set( $order, $key, $value )`, `lock( $order, $ttl )`, `unlock( $order )` |
| Signatures | `dextora()->sign()` | `hmac( $algo, $data, $key )`, `equals( $known, $user )` (wraps `hash_equals`), `join( array $fields, string $sep )` |
| Money | `dextora()->money()` | `to_minor( $order_total, $currency )`, `format_provider( int $minor, string $currency, int $decimals )` |
| Blocks | `dextora()->blocks()` | `register_payment_method( $integration )`, `is_block_checkout( $page_id = null )` |
| Fields | `dextora()->fields()` | `register_checkout_field( array $args )` (blocks API + classic fallback), `get( $order, $field_id )` |
| i18n | `dextora()->i18n()` | `locale_for_order( $order )`, `language_code()` (`uk`, `en`) |
| Validators | `dextora()->validate()` | `edrpou( $code )`, `rnokpp( $code )`, `iban_ua( $iban )`, `phone_ua( $phone )` |
| Rate limit | `dextora()->rate_limit( $bucket )` | `hit( $key, $limit, $window ): bool` |

HTTP client defaults:

- `wp_safe_remote_request()` only. HTTPS only. Timeout 15 s (setting per call, max 30 s).
- Retries: max 2 retries on network error, 408, 429, 502, 503, 504, with back-off 1 s then 3 s. No retry on other 4xx. No retry on a non-idempotent call unless the module passes an idempotency key or `retry_safe => true`.
- Each call writes one log line: module, method, host and path, status, time in ms, attempt. The body goes to the log only in debug mode, after redaction of the keys in `redact` (default list: `secret`, `signature`, `merchantSignature`, `password`, `token`, `card`, `pan`, `phone`, `email`, `iban`).
- User agent: `DEXTORA/<core version> <module id>/<module version>; WordPress/<version>` (no site URL).

Order helpers work with HPOS and with the posts table. They use only the `WC_Order` CRUD API. They never call `get_post_meta()` or `update_post_meta()` on orders.

## 9. Admin UI extensions

The core renders the module page from the schema. A module that needs a custom panel (for example an invoice preview) registers a JS panel:

```js
// Depends on the core script handle 'dextora-admin'.
window.dextora.registerPanel( 'ua-b2b', 'invoice-preview', {
	title: __( 'Invoice preview', 'dextora-ua-b2b' ),
	render: ( props ) => <InvoicePreview { ...props } />,
} );
```

The panel uses only `@wordpress/components` and the DEXTORA theme tokens from the core. It must pass the accessibility rules in [UI.md §5](UI.md#5-accessibility-wcag-22-aa).

## 10. Diagnostics

```php
function diagnostics(): array {
	return array(
		new \Dextora\Core\Diagnostics\Check(
			'wayforpay-credentials',
			__( 'Merchant credentials are set', 'dextora-wayforpay' ),
			static fn() => dextora()->secrets( 'wayforpay' )->has( 'secret_key' ) ? 'pass' : 'fail'
		),
	);
}
```

- Constructor: `new \Dextora\Core\Diagnostics\Check( string $id, string $label, callable $run, bool $remote = false, string $fix_url = '' )`. The core adds the prefix `<module id>.` to the check id.
- A check returns `pass`, `warn` or `fail`, plus a short text and an optional fix link.
- A check must not call an external API. The only exception: a check with `remote => true`. The core runs it only when the admin clicks "Run remote checks".
- The core adds module checks to Site Health (`site_status_tests`).

## 11. Events and hooks that modules provide

Each module documents its public hooks in its module file. Naming: `dextora_<id>_<event>`. Examples:

- `dextora_wayforpay_payment_approved( WC_Order $order, array $callback )`
- `dextora_ua_b2b_invoice_generated( WC_Order $order, string $path )`

Do not pass secrets or full provider responses to public hooks. Pass the order and a redacted array.

## 12. Privacy

The `privacy` callable returns:

- the personal data that the module stores (order meta keys, purpose, retention);
- the data that the module sends to a third party (service, fields, purpose, link to the provider's terms and privacy policy).

The core uses it for three outputs:

1. The privacy policy guide text (`wp_add_privacy_policy_content`).
2. Personal data export and erase hooks (`wp_privacy_personal_data_exporters`, `..._erasers`) when the module stores personal data outside orders.
3. A check that the readme.txt of the module has an "External services" section for every entry of `external_services` (CI, see QUALITY.md).

## 13. Uninstall

- Each module has its own `uninstall.php`. It does not need the core.
- It removes the module options, secrets, transients and scheduled actions.
- It keeps order meta and order notes. They are accounting records of the shop.
- It removes the module log rows only when the core setting "Delete data on uninstall" is on.

## 14. What a module must not do

- Add a top-level admin menu (use the DEXTORA menu).
- Send telemetry or any usage data itself (only the core does, after consent).
- Add upsell notices or locked features ([BUSINESS-FIT.md](BUSINESS-FIT.md)).
- Show admin notices outside DEXTORA screens, the Plugins screen and the WooCommerce order screens (exception: a security notice or a fatal configuration error of a payment method).
- Make external requests on page load in wp-admin, except on its own module screen after a user action.
- Load remote JS, CSS or fonts. All assets ship in the zip (wordpress.org guideline 8).
- Store secrets in plain options or post meta.
- Call `unserialize()` on data from a request or an external service.
