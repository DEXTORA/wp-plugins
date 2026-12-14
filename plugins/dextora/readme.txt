=== DEXTORA for WooCommerce ===
Contributors: dextora
Tags: woocommerce, diagnostics, site health, logging, settings
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Free core for DEXTORA WooCommerce modules: module catalog, encrypted settings, event log with data redaction and Site Health diagnostics.

== Description ==

DEXTORA is the free core plugin of the DEXTORA plugin family for WordPress and WooCommerce. Each DEXTORA module is a separate plugin that requires this core. The core gives the modules one set of settings, encrypted secrets, an event log and diagnostics.

The core adds one "DEXTORA" menu to wp-admin with a dashboard, the module catalog, settings, the event log with diagnostics and a short setup wizard.

= What the core does =

* Dashboard: module status, problems to fix and the site check on one screen.
* Module catalog with a market filter: the modules of your store country come first. Install and activate a module with one click.
* Setup wizard: shop profile, module choice for your country and a checklist. You can skip it.
* Module registration API with version checks (core API 1.0).
* Settings with typed fields, per-section permissions and an audit e-mail for sensitive sections.
* Encrypted secrets storage (libsodium). Secrets are never shown in full.
* Event log with filters, entry details, personal data redaction, retention of 7 to 90 days and CSV export.
* Diagnostics, Site Health tests and a support report that you copy with one button. Nothing is sent automatically.
* Module catalog sorted by the store country.
* Compatibility declaration for HPOS and for the cart and checkout blocks.

= What the core does not do =

* The core has no store functions itself. Payments, invoices, delivery and other functions come from the modules.
* This version makes no request to a DEXTORA server.
* There is no Pro version and no locked function.

= Encryption key =

The core encrypts secrets with a key from the WordPress salts. For a stronger, separate key, add this line to `wp-config.php` (32 or more random characters):

`define( 'DEXTORA_ENCRYPTION_KEY', 'your-long-random-string' );`

If you change the key or the salts later, enter the module secrets again.

= Requirements =

* WordPress 6.6 or later.
* PHP 7.4 or later.
* WooCommerce 9.9 or later for the shop modules. The core works without WooCommerce.

= Documentation and source code =

* User documentation: https://dextora.agency/en/plugins/woocommerce/dextora/
* Source code and build tools: https://github.com/DEXTORA/wp-plugins

== Installation ==

1. Install the plugin from the Plugins screen, or upload the plugin folder to `/wp-content/plugins/`.
2. Activate the plugin on the Plugins screen.

== Frequently Asked Questions ==

= Is the DEXTORA core free? =

Yes. The core and all DEXTORA modules are free and licensed under GPL-2.0-or-later. There is no Pro version and no locked function. One exception: the DEXTORA Assistant module is a free connector to the DEXTORA Assistant service, and that service is paid.

= Do I need WooCommerce for the core? =

No. The core works without WooCommerce. Store modules, for example B2B invoices or payment methods, require WooCommerce 9.9 or later.

= Why do I need the core for a module? =

Each module is a separate plugin that requires the core. The core gives the shared settings, encrypted secrets, the event log and diagnostics. WordPress does not activate a module while the core is not active.

= Does the plugin send data to an external server? =

Only one request: when an administrator opens the module catalog, the plugin asks wordpress.org for the list of DEXTORA plugins. The request sends no data about your site. See "External services".

Usage statistics (telemetry) are disabled in this version.

= Does the core support HPOS and the checkout blocks? =

Yes. The core declares compatibility with High-Performance Order Storage (HPOS) and with the cart and checkout blocks.

= How does the core keep API keys safe? =

The core encrypts the secrets of the modules and never shows a secret in full. You can also set a secret as a constant in `wp-config.php`.

= Can I use the core on a multisite network? =

Yes. We tested version 0.1.0 on a subdirectory network, with the core active per site and network-active. Each site has its own DEXTORA settings, event log and screens. On a network, only a super admin can install and activate modules.

= Does the core work with multilingual and cache plugins? =

We tested version 0.1.0 with Polylang 3.9.3, TranslatePress 3.4.2 and LiteSpeed Cache 7.9.5 active, on WordPress 7.2 with WooCommerce 11.3.2. The DEXTORA screens load, settings save, and the module catalog, event log and support report work. The core stores no texts that shoppers see, so it needs no multilingual setup.

= Where do updates come from? =

Only from wordpress.org. Update the core and the modules on the Plugins screen, like any other plugin.

= What happens to my data when I delete the core? =

The core removes its options, secrets, temporary data and scheduled tasks. It keeps order meta and order notes, because they are accounting records of the store. It removes the log table only when the setting "Delete data on uninstall" is on. This setting is off by default.

= Where do I get help? =

Use the support forum of the plugin on wordpress.org or the contact form on dextora.agency.

== Screenshots ==

1. Modules: the catalog with the market filter, categories, search and module status.
2. Dashboard: problems to fix, installed modules and the site check.
3. Log and diagnostics: environment checks and the "Copy support report" button.
4. Event log: filters, entries and the entry details.
5. Settings: event log retention, debug mode, data on uninstall and usage data.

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
* Admin screens: dashboard, module catalog with a market filter, settings, event log and diagnostics, setup wizard.
* Core backend: module registry (core API 1.0), settings, secrets, event log, diagnostics, Site Health tests, support report, module catalog, onboarding state.
* REST API under `dextora/v1` for the admin screens.
* HPOS and checkout blocks compatibility declaration.
