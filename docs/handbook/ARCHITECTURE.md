# Architecture (core + module model)

This file applies to every DEXTORA plugin, current and future.
It describes the repository, the core plugin, the link between core and modules, and the cross-cutting rules.

Related handbook files: [MODULE-API.md](MODULE-API.md) (module contract), [SECURITY.md](SECURITY.md) (gates), [QUALITY.md](QUALITY.md) (standards, CI, release), [UI.md](UI.md) (admin UI), [I18N.md](I18N.md), [TELEMETRY.md](TELEMETRY.md), [BUSINESS-FIT.md](BUSINESS-FIT.md), [DOCS-STYLE.md](DOCS-STYLE.md), [NEW-MODULE.md](NEW-MODULE.md), [GLOSSARY.md](GLOSSARY.md). Source ids `[Sx]` point to [../SOURCES.md](../SOURCES.md).

## 1. Goals and limits

- All plugins are free and GPL-2.0-or-later. There is no Pro version, no trial and no locked feature (guideline 5 [S1], ADR 0002).
- One core plugin gives the shared admin shell and the shared PHP library. Each module is a separate wordpress.org plugin (ADR 0001).
- Updates come only from wordpress.org SVN (guideline 8 [S1], ADR 0003).
- The core works without WooCommerce. Shop modules require WooCommerce.
- No request to a DEXTORA server without explicit opt-in (guideline 7 [S1]). Core telemetry is opt-in only ([TELEMETRY.md](TELEMETRY.md), ADR 0007).
- Plugins complement DEXTORA services and never replace them ([BUSINESS-FIT.md](BUSINESS-FIT.md)).
- Every plugin passes the security gates G0–G5 in [SECURITY.md](SECURITY.md) (ADR 0004).

## 2. Plugins and names

| Folder in monorepo | wp.org slug (ADR 0010) | Display name (ADR 0010) | Markets | Requires Plugins |
|---|---|---|---|---|
| `plugins/dextora` | `dextora` (fallback `dextora-core`) | DEXTORA | `*` | — |
| `plugins/dextora-ua-b2b` | `dextora-ua-b2b` | DEXTORA B2B for Ukraine | `ua` | `dextora, woocommerce` |
| `plugins/dextora-wayforpay` | `dextora-wayforpay` | DEXTORA WayForPay for WooCommerce | `ua` | `dextora, woocommerce` |
| `plugins/dextora-ua-installments` | `dextora-ua-installments` | DEXTORA Installments for Ukraine | `ua` | `dextora, woocommerce` |
| `plugins/dextora-ua-delivery` | `dextora-ua-delivery` | DEXTORA Delivery for Ukraine | `ua` | `dextora, woocommerce` |
| `plugins/dextora-assistant` | `dextora-assistant` | DEXTORA Assistant | `*` | `dextora` |
| `plugins/dextora-ua-iban-payments` | `dextora-ua-iban-payments` | DEXTORA IBAN Payments for Ukraine | `ua` | `dextora, woocommerce` |
| `plugins/dextora-ua-crm-bridge` | `dextora-ua-crm-bridge` | DEXTORA CRM Bridge for Ukraine | `ua` | `dextora` |
| `plugins/dextora-ua-prro` | `dextora-ua-prro` | DEXTORA PRRO for Ukraine | `ua` | `dextora, woocommerce` |
| `plugins/dextora-dilovod` | `dextora-dilovod` | DEXTORA Sync for Dilovod | `ua` | `dextora, woocommerce` |
| `plugins/dextora-ua-nbu-pricing` | `dextora-ua-nbu-pricing` | DEXTORA NBU Pricing for Ukraine | `ua` | `dextora, woocommerce` |
| `plugins/dextora-ua-rozetka-feed` | `dextora-ua-rozetka-feed` (free on 2026-12-15 [S2]) | DEXTORA Rozetka Feed for Ukraine (name to confirm, ADR 0015) | `ua` | `dextora, woocommerce` |

All modules, candidates and skipped niches: [../MODULES-REGISTRY.md](../MODULES-REGISTRY.md).

Slug and name convention ([ADR 0010](../decisions/0010-geo-markets-in-slugs-and-catalog.md)):

- Market-agnostic: `dextora`, `dextora-<product>` → "DEXTORA", "DEXTORA <Product>".
- Provider-named: `dextora-<provider>` → "DEXTORA <Function> for <Provider>".
- Country-specific: `dextora-<cc>-<function>` (ISO 3166-1 alpha-2, lower case; `eu` for EU-wide) → "DEXTORA <Function> for <Country>".
- Examples only, not plans: `dextora-pl-delivery`, `dextora-bg-delivery`, `dextora-eu-vat`, `dextora-de-einvoice`.

### 2.1 Naming rule (trademarks)

Guideline 17 [S1] prohibits "the use of trademarks or other projects as the sole or initial term of a plugin slug". The Plugin Developer FAQ [S5] gives the pattern: "you may call it 'My Service Integration for Amazorn', but you may not use 'Amazorn – My Service Integration'". It also says that a display name must not begin with another owner's trademark.

Result:

- Not allowed: "WayForPay for WooCommerce by DEXTORA". The name starts with the WayForPay trademark.
- Allowed: "DEXTORA WayForPay for WooCommerce". The name starts with DEXTORA; the slug starts with `dextora-`.
- The WooCommerce trademark guidelines [S9] say: "Use your distinctive product name immediately preceding the use of 'compatible with WooCommerce' or 'for WooCommerce.'" Our names start with DEXTORA, so "… for WooCommerce" at the end is acceptable when the owner wants it.
- Owner decision 2026-12-14: the core plugin shows the name "DEXTORA for WooCommerce". The slug stays `dextora`.

The final names are an owner decision (OPEN-QUESTIONS.md).

### 2.2 Slug status

Checked on 2026-12-14 with the plugin info API [S2]. The slugs `dextora`, `dextora-core`, `dextora-wayforpay`, `dextora-dilovod`, `dextora-assistant`, `dextora-ua-b2b`, `dextora-ua-delivery`, `dextora-ua-installments`, `dextora-ua-prro`, `dextora-ua-iban-payments`, `dextora-ua-crm-bridge`, `dextora-ua-nbu-pricing` return "Plugin not found". A closed plugin returns a different answer (`"closed": true`), so no public or closed plugin has these slugs. Pending submissions are not visible in that API (UNVERIFIED). The submission form gives the final check [S5].

Slugs are permanent after approval. A slug can be changed once, before approval [S5].

### 2.3 Review-team risk: "framework plugins"

The Plugin Developer FAQ [S5] says: "we do not accept framework plugins or library plugins … Frameworks and libraries should be packaged with each plugin … At least until core supports plugin dependencies." WordPress has supported plugin dependencies since 6.5 [S3]. It is UNVERIFIED how the review team applies this rule now.

Mitigation:

1. The core must give real function on its own: the DEXTORA dashboard, Site Health checks for WooCommerce shops (HPOS state, checkout type, Action Scheduler health, HTTPS, PHP extensions), the event log viewer and the support report.
2. Before submission, the owner asks the review team (plugins@wordpress.org) if the core + module model is acceptable. Record the answer in an ADR.
3. Fallback if the team refuses the core: each module bundles the shared library with a prefixed namespace (Strauss) and gets its own admin screen under a shared "DEXTORA" menu that the first active module creates. This fallback is documented, not built.

## 3. Plugin dependencies (WordPress 6.5+)

Behaviour of the `Requires Plugins` header [S3]:

- It takes a comma-separated list of wordpress.org slugs ("my-plugin", not "my-plugin/my-plugin.php").
- A dependent plugin "cannot be installed until its dependencies are installed" and "cannot be activated until its dependencies are activated".
- A dependency "cannot be deactivated while its dependents are activated" and "cannot be deleted while its dependents are installed".
- When a dependency disappears (for example deleted by FTP), WordPress shows admin notices. An update that adds a new dependency keeps the dependent active and shows a notice.
- Circular dependencies are detected, and those plugins cannot be activated.
- There is no version constraint and no load-order control. Defensive checks stay necessary.
- WP-CLI can install a plugin without its dependencies, but cannot activate it.
- A plugin on wordpress.org can declare only dependencies that are also on wordpress.org.

Consequences:

1. The core must be live on wordpress.org before the first module is submitted. wordpress.org also allows one submission in review at a time per account [S5]. Thus the order is: core → B2B → WayForPay → installments → PRRO → IBAN payments → delivery → Rozetka feed → Assistant → CRM bridge → Dilovod → NBU pricing (ADR 0015).
2. A module still checks at run time that the core booted (`did_action( 'dextora_loaded' )`).
3. Version requirements ("core API 1.2") are not in the header. The core checks them (MODULE-API.md §5).

## 4. Repository layout

```
wp-plugins/                       # future GitHub repo DEXTORA/wp-plugins
├── plugins/
│   ├── dextora/                  # core
│   │   ├── dextora.php           # header + bootstrap only
│   │   ├── src/                  # PSR-4 Dextora\Core\
│   │   ├── admin/                # React source of the admin app (built to build/)
│   │   ├── languages/            # .pot only (translations come from translate.wordpress.org)
│   │   ├── uninstall.php
│   │   ├── readme.txt
│   │   ├── CHANGELOG.md
│   │   ├── .wordpress-org/       # banners, icons, screenshots for SVN /assets
│   │   ├── zip-allowlist.txt     # files allowed in the release zip (SECURITY.md G2)
│   │   ├── composer.json         # runtime deps (prefixed with Strauss)
│   │   ├── package.json
│   │   └── tests/ (unit, integration, e2e)
│   ├── dextora-ua-b2b/
│   ├── dextora-wayforpay/
│   ├── dextora-ua-installments/
│   ├── dextora-ua-delivery/
│   └── dextora-assistant/
├── packages/                     # shared dev tooling, never shipped as is
│   ├── coding-standards/         # phpcs.xml, PHPStan and Psalm base config, Semgrep rules
│   ├── build/                    # clean build dir, zip, version sync, .pot, allowlist check
│   ├── e2e-utils/                # Playwright helpers: login, WooCommerce setup, classic + block checkout
│   ├── test-utils/               # PHPUnit base classes, HTTP fakes, callback fixtures
│   └── admin-theme/              # DEXTORA tokens and component styles; bundled into the core build only
├── .github/                      # workflows, CODEOWNERS, dependabot.yml
├── docs/                         # handbook, module specs, ADRs
├── SECURITY.md                   # disclosure policy (SECURITY.md G5)
└── composer.json, package.json   # workspace root: dev tools only
```

Rules:

- Each plugin folder is self-contained. The build makes `plugins/<slug>/build/` with only the allowed files. The 10up deploy action deploys all files of `BUILD_DIR` and ignores `.distignore` in that mode [S6]. Thus the build step, not `.distignore`, controls the zip content.
- Code under `packages/` is dev tooling. A plugin never loads a file from `packages/` at run time. Shared run-time code lives in the core plugin (§6).
- One version per plugin. Git tags: `<slug>@<version>` (for example `dextora-wayforpay@1.0.0`). The deploy job sets `SLUG` and `VERSION` explicitly, because the tag is not a plain version [S6].

## 5. How core and modules talk

```mermaid
sequenceDiagram
    participant WP as WordPress
    participant M as Module plugin
    participant C as Core plugin
    WP->>M: include main file (modules load first, MODULE-API §3)
    M->>WP: add_action('dextora_register_modules')
    WP->>C: include main file
    WP->>C: plugins_loaded (priority 5)
    C->>C: build services, fire dextora_loaded
    C->>M: dextora_register_modules
    M->>C: dextora_register_module(manifest)
    C->>C: check core_api, requires, enabled flag
    C->>M: boot() for each compatible module
    C->>WP: dextora_modules_booted
```

- The registry keeps the manifests in memory.
- The core keeps one small autoloaded option `dextora_modules`: enabled flags and the last known version per module.
- Each module has its own upgrade routine. The core calls it when the stored version differs from the manifest version.

## 6. Core components

| Component | Purpose |
|---|---|
| Admin shell | Top-level menu "DEXTORA", React app, routes per module ([UI.md](UI.md)). |
| Module catalog | All DEXTORA modules with status and actions (§7). |
| Settings framework | Schema, storage, sanitising, REST save (MODULE-API.md §6). |
| Secrets store | Encrypted secrets, wp-config overrides (§9). |
| Log | Event log with viewer, mirror to the WooCommerce logger (§10). |
| Diagnostics | Checks, Site Health tests, support report (§11). |
| Onboarding wizard | First-run steps, including the telemetry consent step ([UI.md](UI.md)). |
| Telemetry | Opt-in anonymous usage data ([TELEMETRY.md](TELEMETRY.md)). |
| PHP library | HTTP client, HPOS and blocks helpers, order notes and meta, signatures, money, validators, rate limit (MODULE-API.md §8). |

The PHP library is part of the core plugin. Modules call it through `dextora()`. A module never bundles its own copy (except in the fallback of §2.3). This keeps one version of the library per site. The core API version controls compatibility.

## 7. Module catalog

The catalog has two sources ([ADR 0012](../decisions/0012-catalog-wordpress-org-query.md)):

1. A static JSON file inside the core release (`catalog/modules.json`). It holds the curated data of each module: name, description, `markets` (MODULE-API.md §4), category, platform (`woocommerce` or `wp`), service link.
2. The wordpress.org Plugins API, query `query_plugins` for the author `dextora` [S2]. The core sends this request only when the admin opens the catalog screen, and caches the answer for 12 hours (transient `dextora_catalog_wporg`). The request carries no site data.

The core does not fetch the list from a DEXTORA server.

Merge:

- A static entry with a wordpress.org listing shows the wordpress.org version.
- A static entry without a wordpress.org listing shows as "Planned", without an action.
- A wordpress.org plugin with a `dextora-*` slug that the static file does not list shows automatically. The tag `dextora-market-<cc>` (or `dextora-market-all`) in its readme gives its market. Without such a tag, it shows under "All markets" only.
- Only slugs `dextora-*` are accepted. The core treats all API data as untrusted: plain-text name, `<strong>`/`<em>` only in the description, https links, version format check.
- When the query fails, the catalog shows the static list (no "Planned" marks) and the core writes `core.catalog.remote_failed` to the log.

Market order:

1. The core reads the store country from the WooCommerce option `woocommerce_default_country` (value `CC` or `CC:STATE`; the core takes the part before `:`). Without WooCommerce, the core uses the country chosen in the onboarding wizard, else no market.
2. The catalog shows first the modules whose `markets` contain the store country (lower case), then modules with `markets = ["*"]`.
3. Modules of other markets appear only under the filter "All markets". The filter also lists each market code with a count.
4. EU members also see modules with `eu`. The core keeps a static list of EU country codes.
5. The onboarding wizard proposes the module set for the store country (UI.md §3). The admin can change the set.

| Status | Main action | Capability |
|---|---|---|
| Planned (not on wordpress.org yet) | None | — |
| Not installed | Install (from wordpress.org) | `install_plugins` |
| Installed, inactive | Activate | `activate_plugins` |
| Active, needs newer core | Update DEXTORA | `update_plugins` |
| Active, needs setup | Set up | module `capability` |
| Active, ready | Settings | module `capability` |
| Active, not connected | Show the error from the log | module `capability` |
| Active, disabled by the admin | Settings | module `capability` |
| Active, error (`boot()` failed, `requires` missing, other API major) | Show the error from the log | module `capability` |

Install uses the WordPress installer (`plugins_api()` + `Plugin_Upgrader`). It downloads only from wordpress.org (host allowlist `downloads.wordpress.org`, https, no port). An action accepts only a slug of the catalog (static or wordpress.org entry); "update" also accepts the core slug `dextora`. One lock per slug (non-autoloaded option, 10 minutes) blocks a parallel action. On multisite, install, activation and update are for super admins only (SECURITY.md §9 rule 18).

REST routes (namespace `dextora/v1`):

| Route | Method | Permission |
|---|---|---|
| `/catalog` (params `market`: empty, `all`, `*` or a country code; `remote`: boolean) | GET | `manage_options` |
| `/catalog/<slug>/install` | POST | REST nonce + `install_plugins` |
| `/catalog/<slug>/activate` | POST | REST nonce + `activate_plugins` |
| `/catalog/<slug>/update` | POST | REST nonce + `update_plugins` |

`remote=true` is set only by the catalog screen. It allows the wordpress.org query; without it the core uses only the cached answer.

## 8. Versioning

- Semantic versioning for every plugin. A major version of a module may drop old settings only with a migration.
- The core API version is separate from the core plugin version (MODULE-API.md §5).
- The build script checks that the header `Version`, the readme `Stable tag` and the changelog head match. The trunk readme.txt must always show the current version (guideline 15 [S1]).
- When a module needs a newer core, it does not boot, and the catalog shows the reason. It never causes a fatal error.
- Payment and delivery callbacks keep their function in this case (MODULE-API.md §5).

## 9. Settings and secrets storage

| Data | Storage | Autoload |
|---|---|---|
| Module registry flags | option `dextora_modules` | yes (small) |
| Module settings | option `dextora_<id>_settings` | no |
| Module secrets | option `dextora_<id>_secrets`, encrypted | no |
| Order data | `WC_Order` meta via CRUD (HPOS-safe) | n/a |
| Log | table `{prefix}dextora_log` | n/a |
| Short caches | transients `dextora_<id>_*` with expiry | n/a |

All `add_option()` and `update_option()` calls pass the autoload argument explicitly.

Secret encryption (gate: SECURITY.md G4):

- Algorithm: libsodium `crypto_secretbox` (XSalsa20-Poly1305). PHP has had sodium in core since 7.2 [S11]. WordPress ships `sodium_compat` as a fallback (UNVERIFIED for every host; diagnostics check it).
- Key: the constant `DEXTORA_ENCRYPTION_KEY` in wp-config.php when it is defined (preferred). Else a key derived with HKDF-SHA256 from `wp_salt( 'auth' )` and the label `dextora/secrets/v1`.
- Stored format: `v1:<base64 nonce>:<base64 ciphertext>`.
- When the salts change, decryption fails. The UI then says "Secret cannot be read. Enter it again." The module goes to "needs setup".
- A wp-config constant per secret wins over the stored value (MODULE-API.md §7).

Capabilities:

- Core settings, catalog and log: `manage_options`.
- Module screens: the module `capability` (shop modules: `manage_woocommerce`).
- Sensitive settings sections (payout or supplier bank details, merchant ids, API base URLs): `manage_options`, with an audit log line and an admin e-mail on each change (MODULE-API.md §6.1).
- Every REST route has a `permission_callback`. Public callback routes check the provider signature (SECURITY.md).

## 10. Logging

Two outputs:

1. **WooCommerce logger** when WooCommerce is active: `wc_get_logger()` with the context key `source` = `dextora-<module id>` in every call [S8]. The merchant sees the lines in WooCommerce > Status > Logs. WooCommerce stores them in files (default) or in its database table, and applies its own retention setting [S8].
2. **Core event log** in the table `{prefix}dextora_log`: id, time (UTC), level, module, code, message, context (JSON, redacted), order id, request id. The DEXTORA > Logs screen reads this table.

Rules:

- Levels: `debug`, `info`, `warning`, `error`. `debug` lines go only when the debug mode of the module is on. Debug mode switches itself off after 24 hours.
- Retention: 30 days by default (setting 7–90 days), cap 50,000 rows. A daily job deletes old rows in batches of 1,000.
- Redaction happens before the write (MODULE-API.md §8, SECURITY.md G2 log-redaction test).
- Each callback or API call gets a request id. The order note and the log line show the same id.

## 11. Diagnostics

- Core checks: PHP version and extensions (`sodium`, `mbstring`, `json`, `openssl`), WordPress and WooCommerce versions, HPOS state, checkout type (classic or blocks), WP-Cron and Action Scheduler health, HTTPS, the log table, decryption of secrets.
- Module checks come from the manifest (MODULE-API.md §10).
- The core adds the checks to Site Health with the `site_status_tests` filter [S12].
- "Copy support report" makes a text report for the clipboard: versions, active modules, check results, the last 50 log lines (redacted). Nothing is sent automatically.

## 12. Performance

- Only the registry option autoloads.
- No remote request on page load in wp-admin. Remote requests happen only on user action on DEXTORA screens, in payment and delivery flows, and in scheduled jobs that the admin turned on.
- Admin assets load only on DEXTORA screens. Front assets load only where needed (product widget, checkout).
- Services are created lazily by the container.
- Heavy work (PDF build, bulk waybills, log cleanup, catalog sync, tracking polls) runs in Action Scheduler jobs.
- One custom table (log) with indexes on (time), (module, level), (order_id). All queries use `$wpdb->prepare()`.

## 13. Uninstall and data policy

- Each plugin has its own `uninstall.php`. A module uninstall does not need the core.
- Removed on uninstall: options, secrets, transients, scheduled actions of that plugin.
- Kept: order meta and order notes (accounting records of the shop), generated invoices (unless the admin turns on "Delete generated documents on uninstall").
- The core log table is dropped only when the core is uninstalled and "Delete data on uninstall" is on (default off).

## 14. wordpress.org rules that shape the design

| Guideline [S1] | Design rule |
|---|---|
| 4 Readable code | Ship the built JS with its source (or a link to the public repo in readme.txt) and the build tools. No obfuscation. |
| 5 Trialware | All features free. No locked UI, no "Pro" badges. Sandbox-only access counts as trialware, so every API feature works in live mode. |
| 6 Serviceware | Payment, delivery and Assistant modules call external services. Each readme.txt documents them: what is sent, when, why, links to terms and privacy policy. |
| 7 No tracking without consent | Telemetry only after an explicit "Allow" ([TELEMETRY.md](TELEMETRY.md)); no request at all when off. The SaaS exception covers data sent to a service that the admin configured. |
| 8 No third-party code | All non-service JS and CSS ship in the zip. No admin iframes. No updates from other servers. |
| 10 No front credits by default | No "Powered by DEXTORA" on the shop front. An invoice footer credit only as an opt-in, off by default. |
| 11 No dashboard hijack | Notices only on DEXTORA screens and the Plugins screen, dismissible, with a fix. One "Need custom work? DEXTORA" link on the DEXTORA dashboard and in the plugin row meta. Links to our own site are encouraged; ad referral tracking is not allowed. |
| 12 Readme | Max 5 tags; `woocommerce` is allowed for WooCommerce extensions. No competitor tags. |
| 13 Use WordPress libraries | Use the libraries that WordPress ships (React, jQuery, PHPMailer). Bundle only what WordPress does not ship (PDF, QR). |
| 14 SVN is for releases | Deploy only tagged releases. Readme-only updates for "Tested up to". |
| 16 Complete plugin | No slug reservation. Submit a plugin only when it is complete. |
| 17 Trademarks | Names and slugs start with DEXTORA (§2.1). |

## 15. Platform minimums

See [QUALITY.md §1](QUALITY.md#1-platform-minimums).
