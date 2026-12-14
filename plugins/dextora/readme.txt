=== DEXTORA ===
Contributors: dextora
Tags: woocommerce, diagnostics, site health, logging, settings
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Core of the DEXTORA plugin family: shared admin, module catalog, settings, event log and diagnostics for WordPress and WooCommerce.

== Description ==

DEXTORA is the core plugin of a family of free plugins for WordPress and WooCommerce.

This version has the core backend. The admin screens come in a later version.

* Module registration API with version checks (core API 1.0).
* Settings with typed fields, per-section permissions and an audit e-mail for sensitive sections.
* Encrypted secrets storage (libsodium). Secrets are never shown in full.
* Event log with personal data redaction, retention of 7 to 90 days and CSV export.
* Diagnostics, Site Health tests and a support report that you copy by hand. Nothing is sent automatically.
* Module catalog sorted by the store country.

= Encryption key =

The core encrypts secrets with a key from the WordPress salts. For a stronger, separate key, add this line to `wp-config.php` (32 or more random characters):

`define( 'DEXTORA_ENCRYPTION_KEY', 'your-long-random-string' );`

If you change the key or the salts later, enter the module secrets again.

= Requirements =

* WordPress 6.5 or later.
* PHP 7.4 or later.
* WooCommerce 9.9 or later for the shop modules. The core works without WooCommerce.

= Source code =

The full source code and the build tools are in the public repository of the plugin family.

== Installation ==

1. Install the plugin from the Plugins screen, or upload the plugin folder to `/wp-content/plugins/`.
2. Activate the plugin on the Plugins screen.

== Frequently Asked Questions ==

= Does the plugin send data to an external server? =

Only one request: when an administrator opens the module catalog, the plugin asks wordpress.org for the list of DEXTORA plugins. The request sends no data about your site. See "External services".

Usage statistics (telemetry) are disabled in this version. They need your opt-in in a later version.

== External services ==

= WordPress.org Plugins API =

* What: the module catalog asks `https://api.wordpress.org/plugins/info/1.2/` for the plugins of the author "dextora" (name, version, short description, tags).
* When: only when an administrator opens the module catalog. The answer is cached for 12 hours.
* Data sent: fixed values only (author name, list of fields, the user agent `DEXTORA-Catalog/1.0`). No site address, no store data, no personal data.
* Why: new DEXTORA modules show in the catalog without a core update.
* Terms: https://wordpress.org/about/privacy/ (WordPress.org privacy policy).

Installation of a module from the catalog uses the standard WordPress installer and downloads the package from `downloads.wordpress.org`.

== Changelog ==

= 0.1.0 =
* Core backend: module registry (core API 1.0), settings, secrets, event log, diagnostics, Site Health tests, support report, module catalog, onboarding state.
* REST API under `dextora/v1` for the admin screens.
* HPOS and checkout blocks compatibility declaration.
