# Threat model: DEXTORA core (`dextora`)

<!--
Gate G0 (handbook/SECURITY.md §3). Written before any code of the core.
Update this file when a data flow, an endpoint or an external service changes. The reviewer approves it in a pull request.
-->

| Item | Value |
|---|---|
| Module | `dextora` (core plugin, core API 1.x) |
| Version of this model | 1 |
| Author / reviewer | DEXTORA team / owner or named security reviewer (SECURITY.md §3) |
| Status | Draft. G0 status: **Approved by the owner on 2026-12-14** |
| Scope | Core 1.0 deliverables of ROADMAP phase 1: admin shell, catalog, settings framework, secrets store, log and viewer, diagnostics and Site Health, onboarding wizard, opt-in telemetry, shared PHP library |
| Related | [../handbook/ARCHITECTURE.md](../handbook/ARCHITECTURE.md), [../handbook/MODULE-API.md](../handbook/MODULE-API.md), [../handbook/SECURITY.md](../handbook/SECURITY.md), [../handbook/TELEMETRY.md](../handbook/TELEMETRY.md), ADR [0004](../decisions/0004-security-gates.md), [0007](../decisions/0007-opt-in-telemetry.md), [0009](../decisions/0009-owner-defaults-for-open-questions.md), [0010](../decisions/0010-geo-markets-in-slugs-and-catalog.md) |

Source ids `[Sx]` point to [../SOURCES.md](../SOURCES.md). "UNVERIFIED" marks a statement about WordPress or a third party that has no source id yet.

### Rating scale

| Rating | Impact | Likelihood (before the mitigation) |
|---|---|---|
| H | Site takeover, code execution, secret disclosure, money loss, personal data of many users | Easy: no account or a low-privilege account, known attack pattern |
| M | One module broken, partial data disclosure, admin work needed to recover | Needs a specific role, a victim action (CSRF, phishing) or a second flaw |
| L | Cosmetic, small information leak, short outage | Needs full admin rights, server access or a rare configuration |

Residual risk = risk after the mitigation and its test.

### Id scheme

- `SR-CORE-nn` — security requirement (§9). Phase 1 code must satisfy each one.
- `AC-CORE-nn` — abuse case (§6).
- `T-CORE-nn` — planned test. Layer: U = unit, I = integration (WP + WooCommerce test suite), E = e2e (Playwright), G2 = pre-release suite (SECURITY.md §5).

## 1. Assets

| Id | Asset | Where | Property to protect |
|---|---|---|---|
| A1 | Secrets store: module secrets and the encryption key | options `dextora_<id>_secrets` (`v1:<nonce>:<ciphertext>`); key from `DEXTORA_ENCRYPTION_KEY` or HKDF from `wp_salt( 'auth' )` (ARCHITECTURE.md §9) | Confidentiality, integrity |
| A2 | Settings: core settings and module settings | options `dextora_<id>_settings`, core settings (log retention, debug, data on uninstall) | Integrity (a changed URL, status or flag changes module behaviour) |
| A3 | Module registry | in-memory manifests; option `dextora_modules` (enabled flags, last known versions) | Integrity, availability |
| A4 | Event log | table `{prefix}dextora_log`; WooCommerce logger with `source` = `dextora-<id>` [S8] | Confidentiality (redacted personal data, request ids), integrity (audit trail), availability |
| A5 | Telemetry consent state and payload | option `dextora_telemetry`; weekly payload (TELEMETRY.md §3) | Consent correctness, payload minimality |
| A6 | Catalog actions: install, activate, update | WordPress upgrader (`plugins_api()`, `Plugin_Upgrader`) | Integrity: a plugin install is code execution on the site |
| A7 | Diagnostics and support report | check results; text report with versions, modules, checks, last 50 log lines | Confidentiality (no secrets, no personal data) |
| A8 | Shared PHP library | HTTP client, signatures, validators (EDRPOU, RNOKPP, UA IBAN, UA phone), money, rate limit, order helpers (MODULE-API.md §8); NBU QR payload builder (ADR 0009) | Correctness: every module relies on it for its own controls |
| A9 | Core REST surface | namespace `dextora/v1` | Authorisation |
| A10 | Site availability | checkout, wp-admin, payment callbacks of modules | Availability: a core fault must not stop the shop (MODULE-API.md §5) |
| A11 | Data kept or deleted on uninstall | options, secrets, transients, scheduled actions, log table | Integrity: no deletion without intent, no deletion of other plugins' data |

## 2. Actors

| Id | Actor | Trust | Capabilities of interest |
|---|---|---|---|
| P1 | Site administrator | Trusted; can be the target of CSRF or phishing | `manage_options`, `install_plugins`, `activate_plugins`, `update_plugins` on a single site |
| P2 | Network (super) administrator, multisite | Trusted | Network install, network activation |
| P3 | Sub-site administrator, multisite | Trusted for its own site only | `manage_options` on its site. WordPress keeps plugin install for super admins on multisite (UNVERIFIED, no source id yet) |
| P4 | Shop manager | Partly trusted | `manage_woocommerce`, `edit_shop_orders`; no `manage_options` and no `install_plugins` by WooCommerce defaults (UNVERIFIED, no source id yet) |
| P5 | Customer | Untrusted | `read`; own orders only |
| P6 | Anonymous visitor | Untrusted | Public front, public REST index, `admin-ajax.php`, `admin-post.php` |
| P7 | Malicious or vulnerable plugin or module | Untrusted code inside the same PHP process | Same rights as WordPress itself: database, files, all hooks |
| P8 | Network attacker | Untrusted | Reads or changes traffic without TLS; DNS tricks against outbound requests |
| P9 | Compromised dependency | Untrusted | Malicious Composer or npm package, GitHub Action, or a compromised wordpress.org release of a DEXTORA module |
| P10 | Attacker with a database copy | Untrusted | Leaked backup or SQL injection in another plugin; no `wp-config.php` |
| P11 | Third-party support channel | Semi-trusted | Receives the support report that the admin pastes |

## 3. Data-flow diagram

```mermaid
flowchart LR
    subgraph ZB["Trust zone: browser"]
        AB[Admin browser]
        CB[Clipboard / support channel]
    end
    subgraph ZS["Trust zone: WordPress site - core code"]
        REST[REST dextora/v1]
        UI[Admin app and catalog]
        REG[Module registry]
        SEC[Secrets store]
        LOG[Log service]
        DIAG[Diagnostics]
        TEL[Telemetry builder]
        HTTP[HTTP client]
        INST[WP upgrader]
        UNI[uninstall.php]
        CRON[WP-Cron]
    end
    subgraph ZP["Trust zone: same PHP process - other code"]
        MOD[Module plugins]
        OTH[Other plugins]
    end
    subgraph ZD["Trust zone: storage"]
        DB[(Database: options, log table)]
        FS[(Filesystem: wp-content/plugins)]
    end
    subgraph ZX["Trust zone: external services"]
        WPORG[wordpress.org API and downloads]
        TELX[Telemetry endpoint]
        PROV[Provider APIs]
    end
    AB -- "1. settings save (REST, nonce)" --> REST
    AB -- "2. secret set / replace / remove (REST, nonce)" --> REST
    REST -- "1. sanitised values" --> DB
    REST -- "2. secret value" --> SEC
    SEC -- "2. ciphertext" --> DB
    MOD -- "3. manifest" --> REG
    REG -- "3. flags, versions" --> DB
    REG -- "3. manifest strings" --> UI
    UI -- "3. catalog page" --> AB
    AB -- "4. install / activate / update (REST, nonce)" --> INST
    INST -- "5. plugin info + zip (HTTPS)" --> WPORG
    INST -- "4. plugin files" --> FS
    MOD -- "6. log lines" --> LOG
    LOG -- "6. redacted rows" --> DB
    DB -- "7. rows" --> REST
    REST -- "7. view, filter, CSV export" --> AB
    AB -- "8. run checks / run remote checks" --> DIAG
    DIAG -- "8. remote check" --> HTTP
    DIAG -- "9. support report" --> CB
    AB -- "10. consent (Allow / No, thanks)" --> REST
    CRON -- "11. weekly event" --> TEL
    TEL -- "11. allowlisted JSON (HTTPS)" --> TELX
    MOD -- "12. request" --> HTTP
    HTTP -- "12. HTTPS" --> PROV
    UNI -- "13. delete own data" --> DB
```

Flow list:

| # | Flow | Initiator | Crosses boundary |
|---|---|---|---|
| 1 | Settings save through `dextora/v1/settings` and `dextora/v1/modules/<id>/settings` | P1, P4 (module screens) | Browser → site (REST) |
| 2 | Secret set, replace or remove; encryption; storage | P1, P4 | Browser → site (REST); site → storage |
| 3 | Module manifest registration; registry state; catalog render of manifest strings | module code | Same process; site → storage |
| 4 | Catalog action: install, activate, update | P1, P2 | Browser → site (REST); site → filesystem |
| 5 | Plugin info and package download from wordpress.org | core on admin action | Site → outbound API |
| 6 | Log write by core and modules | core, modules | Same process; site → storage |
| 7 | Log read, filter, CSV export, clear | P1 | Storage → site → browser |
| 8 | Diagnostics checks, Site Health tests, "Run remote checks" | P1 | Browser → site; site → outbound API |
| 9 | Support report to the clipboard and to a support channel | P1 → P11 | Site → browser → third party |
| 10 | Telemetry consent: wizard step or settings checkbox | P1 | Browser → site (REST) |
| 11 | Weekly telemetry send | WP-Cron | Site → outbound API |
| 12 | Outbound request through the core HTTP client (module calls, URL settings) | modules | Site → outbound API |
| 13 | Uninstall of the core | P1, P2, WP-CLI | Site → storage |

## 4. Trust boundaries

| Boundary | Crossed by flows | Controls |
|---|---|---|
| Browser → site (REST / AJAX / admin-post) | 1, 2, 4, 7, 8, 10 | `permission_callback` with `current_user_can()` on every route; REST nonce for cookie requests; schema args with types and enums; sanitising per field type (MODULE-API.md §6); generic error + request id (SECURITY.md §9 rules 1, 2, 13) |
| WP admin → site (screens) | 3, 7, 9 | Capability per screen (`manage_options` for core screens, module `capability` for module screens); React text rendering, no raw HTML; `esc_url()` with an https allowlist for manifest URLs |
| Same PHP process (modules, other plugins) | 3, 6, 12 | No isolation is possible. Controls: manifest validation, id-to-folder binding, redaction in the log service, no secrets on public hooks (MODULE-API.md §11). Residual risk accepted (§7) |
| Site → storage (database, filesystem) | 2, 3, 6, 13 | `$wpdb->prepare()`; secrets encrypted with libsodium and key outside the database; `autoload` off; exact-key deletes; upgrader writes only through the WordPress filesystem API |
| Site → outbound APIs | 5, 8, 11, 12 | `wp_safe_remote_*()` only [S102]; HTTPS only; host allowlist for wordpress.org and the telemetry endpoint; timeouts; size limit; no redirects to other hosts; redacted log (SECURITY.md §9 rule 8) |
| Provider → callback | none in the core | The core has no public callback route. It gives `sign()->equals()` (`hash_equals` [S88]) and `rate_limit()` to modules. Each module threat model covers its own callbacks. Test T-CORE-01 checks that every core route has a non-public `permission_callback` |
| Site → browser → third party (support report) | 9 | Allowlist report builder; redaction; explicit user action; no automatic send |

## 5. STRIDE per flow

Columns: Imp = impact, Lik = likelihood (rating scale at the top). "Enforced by" names the SECURITY.md rule or gate check and the planned test.

### Flow 1 — Settings save (REST)

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 1-S | Spoofing | CSRF: a page that the admin visits posts to the settings route with the admin cookie | M | M | REST nonce required for cookie auth; capability check on every route | §9 rule 1; G1 negative tests; T-CORE-02 | L |
| 1-T | Tampering | Shop manager or customer writes core settings (data on uninstall, debug, retention) or another module's settings | H | M | Core settings need `manage_options`; module route checks the `capability` of that module id; unknown keys rejected; save fails as a whole on one bad field | §9 rule 1; G1 negative tests; T-CORE-03, T-CORE-04 | L |
| 1-T2 | Tampering | Type confusion or over-long input (array instead of string, float money, URL with `javascript:`) | M | M | Typed sanitiser per field (MODULE-API.md §6); `max_length`; integer money; `url` type with https check; `select` values from `options` only | §9 rules 2, 6; T-CORE-05 (U, data provider per type) | L |
| 1-R | Repudiation | Admin denies a settings change that broke payments | M | L | Log line `core.settings.changed` with user id, module id, changed keys (no values of secrets) | T-CORE-06 | L |
| 1-I | Information disclosure | GET of settings returns secret values or values of other modules | H | M | Settings GET returns the schema and non-secret values only; secrets as `set` / `not set` + last 4 characters | MODULE-API.md §7; T-CORE-07 | L |
| 1-D | Denial of service | Huge request body or deep JSON fills memory | L | L | Schema limits; `json_decode()` with a depth limit; one option per module | §9 rule 4; T-CORE-05 | L |
| 1-E | Elevation of privilege | A setting that lets a low role gain rights (for example a capability name stored in a setting) | H | L | Capabilities come only from the manifest, never from a setting | Design rule; T-CORE-04 | L |

### Flow 2 — Secrets

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 2-S | Spoofing | CSRF replaces a provider secret with an attacker value | H | M | Nonce + module capability; "Replace secret" needs a confirmation in the UI | §9 rule 1; T-CORE-02 | L |
| 2-T | Tampering | Ciphertext changed in the database | M | L | `crypto_secretbox` authenticates the ciphertext; a failed decrypt returns null; module goes to "needs setup" (ARCHITECTURE.md §9) | T-CORE-08 (U) | L |
| 2-R | Repudiation | Nobody knows who changed a secret | M | L | Log line with user id and module id, without the value or its last 4 characters | T-CORE-06 | L |
| 2-I | Information disclosure | Secret in REST response, page source, `wp_localize_script` data, log, error text, public hook, support report | H | M | Secret never leaves the store in plain text except to the module call `get()`; UI gets `set` / `not set` + last 4; redaction list in log and HTTP client | G4 "Secrets at rest"; G2 log redaction test; T-CORE-07, T-CORE-09 | L |
| 2-I2 | Information disclosure | Attacker with a database copy (P10) decrypts secrets | H | M | Key outside the database: `DEXTORA_ENCRYPTION_KEY` or HKDF from salts in `wp-config.php`; diagnostics recommend the constant | ARCHITECTURE.md §9; T-CORE-10 | M: a full server compromise exposes `wp-config.php` and all secrets |
| 2-D | Denial of service | Salt rotation makes every secret unreadable | M | M | Clear UI state "Secret cannot be read. Enter it again."; no fatal error; diagnostics check decryption | ARCHITECTURE.md §9; T-CORE-11 | L |
| 2-E | Elevation of privilege | Empty submit or a "Remove" request from a low role clears a secret | M | M | Remove needs nonce + capability; empty submit keeps the value | MODULE-API.md §7; T-CORE-03 | L |

### Flow 3 — Module registry and catalog render

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 3-S | Spoofing | A plugin registers with the id of another module (for example `wayforpay`) to take its screen or settings route | H | L | Registry rejects a second manifest with the same id; the id must equal the folder of `plugin_file` minus `dextora-`; reason goes to the log and the catalog | T-CORE-12 | M: code in the same process can bypass any in-process check (§7) |
| 3-T | Tampering | Manifest with bad types, unknown fields, `core_api` of another major | M | M | Manifest schema check; reject on a missing required field; no boot on API mismatch | MODULE-API.md §4, §5; T-CORE-13 (U) | L |
| 3-R | Repudiation | Module enabled or disabled without trace | L | L | Log line on enable or disable with user id | T-CORE-06 | L |
| 3-I | Information disclosure | Catalog shows file paths or PHP errors of a broken module | L | M | Catalog shows a reason code and a generic text; details in the log | §9 rule 13; T-CORE-14 | L |
| 3-D | Denial of service | A module throws in `boot()` and breaks wp-admin or checkout | H | M | `boot()` wrapped in try/catch for `Throwable`; module marked "error"; other modules keep their function | MODULE-API.md §5; T-CORE-15 (I) | L |
| 3-E | Elevation of privilege | Stored XSS through manifest strings (`name`, `docs_url`, `service_url`, `icon`) in the catalog; `javascript:` URL; icon path outside the module folder | H | L | Text rendered as text; URLs through `esc_url()` and an https check; icon path resolved with `realpath()` inside the module folder, `.svg` read as a static file and served as `<img>` only | §9 rules 2, 5; T-CORE-16 | L |

### Flow 4 — Catalog actions (install, activate, update)

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 4-S | Spoofing | CSRF makes the admin install or activate a plugin | H | M | REST nonce + `install_plugins` / `activate_plugins` / `update_plugins` per action (ARCHITECTURE.md §7) | §9 rule 1; AC-CORE-01; T-CORE-17 | L |
| 4-T | Tampering | Request carries a slug that is not a DEXTORA module (`evil-plugin`) or a path (`../`) | H | M | Slug must exist in the catalog (static catalog JSON of the release, or the checked wordpress.org author list, ADR 0012); slug pattern `dextora(-[a-z0-9-]{2,32})?`; plugin file must match `dextora-<id>/dextora-<id>.php` | AC-CORE-02; T-CORE-18 | L |
| 4-R | Repudiation | Install without trace | M | L | Log line with user id, slug, version, result | T-CORE-06 | L |
| 4-I | Information disclosure | Upgrader output (paths, FTP prompts) leaks to the browser | L | M | Capture upgrader skin output; return a status code and a request id | §9 rule 13; T-CORE-19 | L |
| 4-D | Denial of service | Parallel install requests or a half-installed plugin | M | L | One lock per slug (atomic `add_option`, not autoloaded, 10-minute expiry, released in `finally`); WordPress upgrader maintenance mode | T-CORE-20 (I) | L |
| 4-E | Elevation of privilege | Sub-site admin on multisite installs a plugin for the whole network, or a shop manager reaches the install route | H | M | On multisite, catalog install, update and activation only for super admins; install and update only in network admin; sub-site admin sees "Ask the network administrator" | §9 rule 18; AC-CORE-03; T-CORE-21 (I, multisite) | L |

### Flow 5 — wordpress.org API and downloads

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 5-S | Spoofing | Fake API answer points `download_link` to another host | H | L | HTTPS; `download_link` host must be in the allowlist (`downloads.wordpress.org`; final list from the plugin info API [S2] at implementation) | §9 rule 12 (allowlist pattern); T-CORE-22 | L |
| 5-T | Tampering | Network attacker (P8) changes the package | H | L | HTTPS with certificate check (`sslverify` stays on) | T-CORE-22 | L |
| 5-R | Repudiation | n/a: wordpress.org is the release authority; the log keeps slug and version (flow 4-R) | — | — | — | — | — |
| 5-T2 | Tampering | Author query answer (ADR 0012) carries hostile data: other slugs, HTML or JS in name or description, `javascript:` links, huge or malformed JSON | H | L | Fixed host and path; `wp_safe_remote_get`, no redirects, 1 MiB response limit, 10 s timeout; schema check (`plugins` list, max. 100); only `dextora`/`dextora-*` slugs; name plain text, description `wp_kses` with `<strong>`/`<em>`, https links, version format; cached copy checked again on read | SR-CORE-47; T-CORE-56 | L |
| 5-I | Information disclosure | Request leaks the site URL, the store country or the list of installed plugins | L | M | User agent of the core HTTP client has no site URL (MODULE-API.md §8). The author query has only fixed parameters (author, page size, field list) and the fixed user agent `DEXTORA-Catalog/1.0`. The WordPress upgrader request is WordPress behaviour and outside our control | T-CORE-23; T-CORE-56 | L |
| 5-D | Denial of service | Catalog calls wordpress.org on every admin page | L | M | Call only when the admin opens the catalog (`remote=true` from the catalog screen); 12-hour cache (ARCHITECTURE.md §7); no call on other screens; a failure falls back to the static list with a log line and is not cached | G1 "No phoning home"; T-CORE-24; T-CORE-56 | L |
| 5-E | Elevation of privilege | Compromised DEXTORA release on wordpress.org (P9) | H | L | G3: 2FA, owner approval, SHA-pinned actions, provenance, checksums | G3; process control | M: a wordpress.org account compromise stays possible (§7) |

### Flow 6 — Log write

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 6-S | Spoofing | A module writes log lines with another module id | L | L | Log service takes the module id from the service instance (`dextora()->log( $id )`), not from the line | T-CORE-25 (U) | L: same-process code can still forge lines |
| 6-T | Tampering | Attacker-controlled text (provider error, user agent, form field) carries HTML, CR/LF or very long values | M | H | Store as data; strip control characters except in JSON context; limit message to 1,000 characters and context to 16 KB (proposal); escape on output (flow 7) | §9 rule 2; T-CORE-26 | L |
| 6-R | Repudiation | Admin action without a log line | M | L | Required log codes for settings, secrets, catalog, consent, clear (SR-CORE-20) | T-CORE-06 | L |
| 6-I | Information disclosure | Secrets, signatures, full e-mail, phone or card number written to the log or to the WooCommerce log files | H | M | Redaction before the write with the default key list (MODULE-API.md §8) and value patterns (e-mail, phone, PAN); debug body only in debug mode; debug mode auto-off after 24 hours | G2 log redaction test; T-CORE-09 | L |
| 6-D | Denial of service | Unauthenticated events flood the log table | M | M | Cap 50,000 rows; daily cleanup in batches of 1,000; one log line per IP per code per minute for public events (proposal) | ARCHITECTURE.md §10; T-CORE-27 | L |
| 6-E | Elevation of privilege | SQL injection through log fields | H | L | `$wpdb->insert()` / `prepare()` only; table name from a constant | §9 rule 3; G1 PHPCS `PreparedSQL`; T-CORE-28 | L |

### Flow 7 — Log read, filter, export, clear

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 7-S | Spoofing | CSRF clears the log to hide an attack | M | M | Clear is a `DELETE` route with nonce + `manage_options` + typed confirmation in the UI | §9 rule 1; T-CORE-02 | L |
| 7-T | Tampering | Filter values reach SQL (module, level, date, order id, request id) | H | M | Enum for module and level; `absint` for order id; pattern for request id; `prepare()` | §9 rule 3; T-CORE-28 | L |
| 7-R | Repudiation | Log cleared without trace | M | L | A "log cleared" line (user id, module, row count) is written after the clear | T-CORE-06 | L |
| 7-I | Information disclosure | Shop manager or customer reads the log | M | M | Log routes need `manage_options` (ARCHITECTURE.md §9) | G1 negative tests; T-CORE-03 | L |
| 7-I2 | Information disclosure | Stored XSS in the viewer or the detail drawer (AC-CORE-04) | H | M | React text nodes only; no `dangerouslySetInnerHTML`, no `innerHTML` (lint rule); JSON context shown with `JSON.stringify` in a `<pre>` as text | CodeQL; ESLint rule; T-CORE-29 (E) | L |
| 7-I3 | Information disclosure | CSV export carries formulas (`=HYPERLINK(...)`) that run in a spreadsheet (AC-CORE-05) | M | M | Prefix cells that start with `=`, `+`, `-`, `@`, tab or CR with `'`; export redacted rows only | §9 rule 17; T-CORE-30 (U) | L |
| 7-D | Denial of service | Export of 50,000 rows with large context exhausts memory | L | M | Stream the CSV in pages; row cap per export | T-CORE-31 | L |
| 7-E | Elevation of privilege | n/a: read-only flow; write path covered by 7-S | — | — | — | — | — |

### Flow 8 — Diagnostics and Site Health

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 8-S | Spoofing | CSRF triggers "Run remote checks" | L | M | Nonce + `manage_options` | §9 rule 1; T-CORE-02 | L |
| 8-T | Tampering | A module check changes data | M | L | Contract: checks are read-only (MODULE-API.md §10); review rule | Code review; T-CORE-32 (I: DB snapshot before and after) | L |
| 8-R | Repudiation | n/a: no state change | — | — | — | — | — |
| 8-I | Information disclosure | Site Health shows secret values or full paths to users who can see Site Health | M | L | Check texts show status only; Site Health tests are added with `site_status_tests` [S12] and contain no secrets | T-CORE-09 | L |
| 8-D | Denial of service | Remote checks on page load slow wp-admin | M | M | Remote checks only on click (`remote => true`, MODULE-API.md §10); timeouts | G1 "No phoning home"; T-CORE-24 | L |
| 8-E | Elevation of privilege | Remote check target URL comes from a setting and hits an internal host (SSRF) | H | L | Remote checks use the core HTTP client (flow 12 controls) | §9 rule 8; T-CORE-33 | L |

### Flow 9 — Support report

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 9-S | Spoofing | Attacker poses as DEXTORA support and asks for the report | M | M | Report has no secrets by design; text in the UI: "DEXTORA never asks for keys or passwords" | T-CORE-34 | L |
| 9-T | Tampering | n/a: plain text that the admin copies; the admin can read it before the paste | — | — | — | — | — |
| 9-R | Repudiation | n/a: no state change | — | — | — | — | — |
| 9-I | Information disclosure | Report leaks secrets, salts, the encryption key, DB credentials, e-mails, phones, order data, domain (AC-CORE-06) | H | M | Allowlist builder: versions, module ids and versions, check codes and states, the last 50 log lines after a second redaction pass; no options dump, no `wp-config.php` constants, no `$_SERVER` dump | G2 log redaction test; T-CORE-35 | L |
| 9-D | Denial of service | n/a: local action | — | — | — | — | — |
| 9-E | Elevation of privilege | Shop manager opens the report | M | M | Diagnostics screen and report route need `manage_options` | T-CORE-03 | L |

### Flow 10 — Telemetry consent

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 10-S | Spoofing | CSRF forces an opt-in (AC-CORE-09) | M | M | Consent route needs nonce + `manage_options`; consent only from an explicit "Allow" click | TELEMETRY.md §1; T-CORE-36 | L |
| 10-T | Tampering | Wizard pre-checks consent or sets "Allow" as the default focus | M | L | UI test: no pre-check, equal button weight, no default focus on "Allow" | TELEMETRY.md §1; T-CORE-37 (E) | L |
| 10-R | Repudiation | No proof of who gave consent | L | L | `consent_at` and `consent_by` stored locally (never sent) | TELEMETRY.md §2; T-CORE-36 | L |
| 10-I | Information disclosure | "Show the last sent report" shows more than was sent | L | L | Show the exact stored payload | T-CORE-38 | L |
| 10-D | Denial of service | n/a: one option write | — | — | — | — | — |
| 10-E | Elevation of privilege | Host filter `dextora_telemetry_enabled` forces telemetry on | M | L | Filter can only force off; a `true` return is ignored | TELEMETRY.md §4; T-CORE-39 (U) | L |

### Flow 11 — Telemetry send

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 11-S | Spoofing | Payload sent to another host | M | L | Endpoint host is a constant; HTTPS; `wp_safe_remote_post()` | §9 rule 8; T-CORE-40 | L |
| 11-T | Tampering | A filter adds fields to the payload | M | L | No filter on the payload; JSON Schema with `additionalProperties: false` at every level | G1 "Telemetry consent (core)"; T-CORE-41 | L |
| 11-R | Repudiation | n/a: no state change on the site except `last_sent_at` | — | — | — | — | — |
| 11-I | Information disclosure | Request before consent or after opt-out; domain, e-mail or keys in the payload (AC-CORE-08) | H | M | Event registered only while enabled; removed at opt-out; builder works from the allowlist (TELEMETRY.md §3); telemetry stays disabled in code until the privacy policy is live (ADR 0009 C2) | G1 HTTP spy; G2 "Telemetry payload content"; T-CORE-42, T-CORE-43, T-CORE-44 | L |
| 11-D | Denial of service | Slow endpoint blocks cron | L | L | Timeout 5 s, `blocking => false`, no retries | TELEMETRY.md §4; T-CORE-40 | L |
| 11-E | Elevation of privilege | n/a: outbound only, the answer is ignored | — | — | — | — | — |

### Flow 12 — Outbound HTTP client

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 12-S | Spoofing | Man-in-the-middle answers as the provider | H | L | HTTPS only; certificate check on; module signatures where the provider has them | §9 rule 8; T-CORE-45 | L |
| 12-T | Tampering | SSRF: a `url` setting or a provider answer points to `127.0.0.1`, `169.254.169.254`, private ranges or odd ports (AC-CORE-10) | H | M | `wp_safe_remote_request()` only, which applies `wp_http_validate_url()` [S102]; no host added with `http_request_host_is_external`; `url` field type is https-only; redirects off by default, and each allowed hop is checked again | §9 rule 8; Semgrep rule "no `wp_remote_*` without `safe`"; T-CORE-33 | M: DNS rebind between the check and the connect (§7) |
| 12-R | Repudiation | Provider disputes a call | M | L | Log line per call with request id, host, path, status, time | MODULE-API.md §8; T-CORE-46 | L |
| 12-I | Information disclosure | Request or response body with secrets in the log | H | M | Body only in debug mode, after redaction | G2 log redaction test; T-CORE-09 | L |
| 12-D | Denial of service | Slow or huge answer; retry storm | M | M | Timeout 15 s (max 30 s); `limit_response_size`; max 2 retries with back-off; no retry on non-idempotent calls | MODULE-API.md §8; T-CORE-47 | L |
| 12-E | Elevation of privilege | `unserialize()` of a provider answer (object injection) | H | L | `json_decode()` with a depth limit only | §9 rule 4; Semgrep; T-CORE-48 | L |

### Flow 13 — Uninstall

| Id | STRIDE | Threat | Imp | Lik | Mitigation | Enforced by | Residual |
|---|---|---|---|---|---|---|---|
| 13-S | Spoofing | Direct HTTP request to `uninstall.php` | M | M | Check `defined( 'WP_UNINSTALL_PLUGIN' )` at the top; exit when it is false | T-CORE-49 | L |
| 13-T | Tampering | Low role or CSRF turns on "Delete data on uninstall" | M | M | Setting needs `manage_options` + nonce (flow 1) | T-CORE-03 | L |
| 13-R | Repudiation | n/a: the core log is gone after its own uninstall by design | — | — | — | — | — |
| 13-I | Information disclosure | Data stays after uninstall (secrets, consent record) | M | M | Secrets, options, transients and scheduled actions always deleted; log table dropped only when "Delete data on uninstall" is on (ARCHITECTURE.md §13) | T-CORE-50 | L |
| 13-D | Denial of service | Uninstall deletes data of other plugins or modules (wildcard `LIKE 'dextora_%'` also hits `dextora_ua_b2b_*`) (AC-CORE-12) | H | M | Delete an exact list of core keys; no wildcard delete across module prefixes; on multisite loop over sites | T-CORE-51 (I, single site and multisite) | L |
| 13-E | Elevation of privilege | n/a: runs in the WordPress uninstall context with its own checks | — | — | — | — | — |

## 6. Abuse cases

Template cases AC-1 … AC-3 are about provider callbacks. The core has no callback route, so these are n/a here; each payment module covers them. AC-4 and AC-5 of the template map to AC-CORE-07 and AC-CORE-06.

| Id | Abuse case | Expected result | Test id |
|---|---|---|---|
| AC-CORE-01 | CSRF on module install, activate or update: a page that the admin visits sends the catalog request | 403, no plugin installed or activated, no files written | T-CORE-17 |
| AC-CORE-02 | Admin request with a slug that is not in the catalog (`hello-dolly`, `../x`, a URL) | 400, nothing downloaded | T-CORE-18 |
| AC-CORE-03 | Sub-site admin on multisite uses the catalog to install, update or activate a plugin | 403; catalog actions only for super admins; install and update only in network admin | T-CORE-21 |
| AC-CORE-04 | Stored XSS in the log viewer: `<img src=x onerror=alert(1)>` in a provider error, user agent or form field reaches a log line | Shown as text in the table, the drawer and the CSV; no script runs | T-CORE-29 |
| AC-CORE-05 | CSV export cell starts with `=HYPERLINK(...)` | Cell prefixed with `'` | T-CORE-30 |
| AC-CORE-06 | Secrets leak through "Copy support report" or the diagnostics screen | Known test secret, salts, key, e-mail, phone, domain absent from the report | T-CORE-35 |
| AC-CORE-07 | Low-privilege user (subscriber, customer, shop manager) calls core REST routes: settings, secrets, log, catalog, consent, diagnostics | 401/403, no state change, no secret in any response | T-CORE-03 |
| AC-CORE-08 | Telemetry sends before consent, after opt-out, during the wizard before the click, or while the host filter forces off | 0 requests to the telemetry host | T-CORE-42, T-CORE-43 |
| AC-CORE-09 | CSRF forces telemetry opt-in | 403, `enabled` stays false, no event scheduled | T-CORE-36 |
| AC-CORE-10 | SSRF through a `url` setting or remote check: `http://127.0.0.1:6379/`, `https://169.254.169.254/`, `https://[::1]/`, a host that redirects to a private IP | Request refused by the HTTP client; log line `core.http.blocked_url` | T-CORE-33 |
| AC-CORE-11 | Privilege escalation through settings REST: shop manager saves `dextora/v1/settings` or a module route with a higher `capability` | 403 | T-CORE-04 |
| AC-CORE-12 | Uninstall of the core deletes data of an active module, or a module uninstall deletes core data | Only the exact keys of the uninstalled plugin are gone | T-CORE-51 |
| AC-CORE-13 | Plugin registers with the id of another DEXTORA module | Rejected; log line; the original module keeps its screen | T-CORE-12 |
| AC-CORE-14 | Manifest `docs_url` = `javascript:alert(1)`, `icon` = `../../../../wp-config.php` | URL dropped; icon refused | T-CORE-16 |
| AC-CORE-15 | Rate limit bypass with a forged `X-Forwarded-For` header | Rate limit keys on `REMOTE_ADDR`; a proxy header counts only when the admin names trusted proxies (setting or filter) | T-CORE-52 |
| AC-CORE-16 | Timing attack on a signature compare that uses `===` | Library uses `hash_equals( $known, $user )` [S88]; Semgrep rule blocks `==`/`===` on signature variables | T-CORE-53 |
| AC-CORE-17 | Module throws a fatal error in `boot()` after a core update | wp-admin and checkout work; module shows "error" in the catalog | T-CORE-15 |

## 7. Residual risks

| Id | Risk | Why it stays | Proposed acceptance |
|---|---|---|---|
| RR-CORE-1 | Malicious or vulnerable code in the same PHP process (P7) can read secrets, call `dextora()->secrets()`, forge log lines or register fake modules | WordPress has no process or permission isolation between plugins | Owner accepts. Document in readme: "Install only trusted plugins." |
| RR-CORE-2 | Full server compromise exposes `wp-config.php` and with it the encryption key and all secrets | Key must be readable by PHP | Owner accepts. Rotation path per provider (G4) limits the time of misuse. |
| RR-CORE-3 | DNS rebind between `wp_http_validate_url()` and the connection | WordPress resolves the host for the check and the transport resolves it again (UNVERIFIED detail of the WordPress HTTP API; no source id yet) | Owner accepts for admin-set URLs. Fixed provider hosts are constants. |
| RR-CORE-4 | Compromise of the wordpress.org account or SVN password | Outside the repo controls | G3 controls (2FA, generated SVN password, owner approval). Owner accepts. |
| RR-CORE-5 | Requests with application passwords or other non-cookie REST auth carry no nonce | WordPress REST behaviour (UNVERIFIED, no source id yet) | The capability check stays the control. Owner accepts. |
| RR-CORE-6 | Admin pastes the support report into a public forum | Human action | Report contains no secrets or personal data by design (SR-CORE-17). |

## 8. Review record

| Item | Value |
|---|---|
| G0 status | Approved by the owner on 2026-12-14 |
| Approval | Pending: owner or named security reviewer (SECURITY.md §3) |
| Pull request | Pending |
| Next review | When a flow, an endpoint or an external service of the core changes |

## 9. Security requirements for phase 1 code

Each requirement is testable. The test runs in CI (G1) unless the "Gate" column says G2.

| Id | Requirement | Test | Layer | Gate |
|---|---|---|---|---|
| SR-CORE-01 | Every `register_rest_route()` call in the core has a `permission_callback` that calls `current_user_can()`. None returns `true` for all users. | T-CORE-01: route inventory test over `rest_get_server()->get_routes()` for `dextora/v1`; anonymous request to each route → 401 | I | G1 |
| SR-CORE-02 | Every state-changing core route, AJAX action and `admin-post` action rejects a cookie request without a valid nonce. | T-CORE-02: per route: no nonce, wrong nonce, expired nonce → 403 and DB unchanged | I | G1 |
| SR-CORE-03 | Core settings, secrets of core, log, diagnostics, support report, consent and uninstall setting need `manage_options`. | T-CORE-03: subscriber, customer, shop manager on each route → 401/403, no state change, no secret in the body | I | G1 |
| SR-CORE-04 | A module settings route checks the `capability` of that module id. Capabilities come only from manifests. | T-CORE-04: shop manager vs a module with `manage_options`; customer vs a module with `manage_woocommerce` → 403 | I | G1 |
| SR-CORE-05 | Each settings field type has a sanitiser and a validator as in MODULE-API.md §6. Unknown keys are rejected. A save with one bad field changes nothing. | T-CORE-05: data provider with valid, invalid and hostile values per type (arrays, floats for `money`, `javascript:` for `url`, values outside `options`) | U, I | G1 |
| SR-CORE-06 | The core writes a log line with user id and request id for: settings change, secret change, module enable/disable, catalog action, consent change, log clear. Secret values and their last 4 characters are never in these lines. | T-CORE-06 | I | G1 |
| SR-CORE-07 | No REST response, localized script data, HTML source or public hook argument contains a secret value. The UI gets `set` / `not set`, last 4 characters and `locked by wp-config`. | T-CORE-07: set a known secret; crawl all core routes and admin screens; search for the value | I, E | G1 |
| SR-CORE-08 | Secrets use libsodium `crypto_secretbox` with a random nonce per write, format `v1:<nonce>:<ciphertext>`. A changed ciphertext or a wrong key returns null, never a partial value. | T-CORE-08 | U | G1 |
| SR-CORE-09 | The log service and the HTTP client redact secrets, signatures, e-mails, phones and card numbers before the write. | T-CORE-09 = G2 log redaction test (all flows in debug mode; scan log table, WooCommerce logs, order notes) | I | G2 |
| SR-CORE-10 | Diagnostics shows whether `DEXTORA_ENCRYPTION_KEY` is defined and recommends it. The key is never shown. | T-CORE-10 | I | G1 |
| SR-CORE-11 | A failed decrypt sets the module to "needs setup" and shows "Secret cannot be read. Enter it again." No fatal error. | T-CORE-11: change salts in the test, load admin and checkout | I | G1 |
| SR-CORE-12 | The registry rejects a duplicate module id and an id that does not match the folder of `plugin_file`. | T-CORE-12 | U | G1 |
| SR-CORE-13 | The registry rejects a manifest with a missing required field or a wrong type, and does not boot a module with an incompatible `core_api`. | T-CORE-13 | U | G1 |
| SR-CORE-14 | A module `boot()` that throws does not break wp-admin, the front or other modules. | T-CORE-15: fixture module that throws; e2e opens admin and checkout | I, E | G1 |
| SR-CORE-15 | Manifest strings are rendered as text. Manifest URLs pass `esc_url()` and must be https. The icon path must resolve inside the module folder. | T-CORE-16 | U, E | G1 |
| SR-CORE-16 | Catalog actions accept only slugs from the catalog: the static catalog JSON or the checked wordpress.org author list (ADR 0012); "update" also accepts the core slug `dextora`. Each action checks its own capability (`install_plugins`, `activate_plugins`, `update_plugins`) and a nonce. On multisite, install, update and activation are only for super admins, and install and update run only in network admin (SECURITY.md §9 rule 18). Settings, secrets and log rows are read and written only for the current blog id. | T-CORE-17, T-CORE-18, T-CORE-21 | I | G1 |
| SR-CORE-17 | The support report is built from an allowlist (versions, module ids, check codes and states, last 50 redacted log lines). It contains no option dump, no constants, no server variables, no domain, no e-mail. | T-CORE-35: site with known domain, e-mails, secrets, salts → none in the report | I | G2 |
| SR-CORE-18 | Package downloads go only to hosts in the wordpress.org allowlist over HTTPS with certificate check. | T-CORE-22: fake `plugins_api` answer with another host → refused | I | G1 |
| SR-CORE-19 | The core makes no outbound request on page load. Catalog data is fetched only on the catalog screen, cached 12 hours. | T-CORE-24 = G1 "No phoning home" HTTP spy over the e2e run | E | G1 |
| SR-CORE-20 | Log rows are written with `$wpdb->insert()` or `prepare()`. Message ≤ 1,000 characters, context ≤ 16 KB (proposal), control characters stripped. | T-CORE-26, T-CORE-28 | U, I | G1 |
| SR-CORE-21 | The log table never exceeds the cap. Cleanup deletes in batches. Repeated public events are throttled. | T-CORE-27 | I | G1 |
| SR-CORE-22 | The log viewer renders every field as text. The admin JS has no `dangerouslySetInnerHTML` and no `innerHTML`. | T-CORE-29: e2e with an XSS payload in message and context; ESLint rule in CI | E | G1 |
| SR-CORE-23 | The CSV export escapes formula prefixes and streams rows in pages. | T-CORE-30, T-CORE-31 | U, I | G1 |
| SR-CORE-24 | Diagnostics checks do not change data. Remote checks run only on the "Run remote checks" click. | T-CORE-32, T-CORE-24 | I | G1 |
| SR-CORE-25 | Telemetry is off on a fresh install. No request before an explicit "Allow". The opt-out removes the event at once. Code keeps telemetry disabled until the owner confirms the privacy policy is live (ADR 0009 C2). | T-CORE-42, T-CORE-43 = G1 telemetry consent tests | I | G1 |
| SR-CORE-26 | The consent route needs nonce + `manage_options`. The UI has no pre-check and no default focus on "Allow". | T-CORE-36, T-CORE-37 | I, E | G1 |
| SR-CORE-27 | The payload passes the JSON Schema with `additionalProperties: false`. No filter can add fields. The filter `dextora_telemetry_enabled` can only force off. | T-CORE-41, T-CORE-39 | U | G1 |
| SR-CORE-28 | The payload of a site with known domain, e-mails and keys contains none of them. | T-CORE-44 = G2 "Telemetry payload content" | I | G2 |
| SR-CORE-29 | The HTTP client uses `wp_safe_remote_request()` only, HTTPS only, a response size limit, and no redirect unless the call allows it; each allowed hop is checked again. | T-CORE-33: SSRF vectors of AC-CORE-10; T-CORE-45: `sslverify` false is impossible through options | U, I | G1 |
| SR-CORE-30 | The HTTP client logs one line per call (host, path, status, time, attempt, request id) and never the body outside debug mode. | T-CORE-46 | U | G1 |
| SR-CORE-31 | The HTTP client applies the timeout and retry rules of MODULE-API.md §8. | T-CORE-47 | U | G1 |
| SR-CORE-32 | No `unserialize()`, `maybe_unserialize()` or `eval` on request, provider or file data. JSON with a depth limit only. | T-CORE-48: Semgrep rules + unit test on the JSON helper | U | G1 |
| SR-CORE-33 | `uninstall.php` exits without `WP_UNINSTALL_PLUGIN`. It deletes an exact list of core keys, never a wildcard across module prefixes. It drops the log table only when "Delete data on uninstall" is on. It handles multisite. | T-CORE-49, T-CORE-50, T-CORE-51 | I | G1 |
| SR-CORE-34 | The rate limiter keys on `REMOTE_ADDR`. A proxy header counts only when the admin configures trusted proxies. | T-CORE-52 | U | G1 |
| SR-CORE-35 | `sign()->equals()` wraps `hash_equals( $known, $user )`. A Semgrep rule blocks `==`/`===` on variables named `*signature*`, `*hash*`, `*token*`. | T-CORE-53 | U | G1 |
| SR-CORE-36 | Errors to the browser show a generic text and the request id. Upgrader and PHP error details go to the log only. | T-CORE-14, T-CORE-19 | I | G1 |
| SR-CORE-37 | Admin screens load no remote JS, CSS, fonts or images and no iframes. | T-CORE-24 (HTTP spy) + Plugin Check | E | G1, G2 |
| SR-CORE-38 | `declare( strict_types = 1 );` in every new core PHP file except templates. Classes of the secrets store, signatures, validators, HTTP client and access checks carry `@security-critical` and reach ≥ 90 % line coverage. | PHPCS custom sniff; coverage job | U | G1 |
| SR-CORE-39 | Catalog actions take a lock per slug. A second parallel action on the same slug gets 409. | T-CORE-20 | I | G1 |
| SR-CORE-40 | The HTTP client user agent has no site URL and no domain. | T-CORE-23 | U | G1 |
| SR-CORE-41 | The log service takes the module id from its instance, never from the log call. | T-CORE-25 | U | G1 |
| SR-CORE-42 | The diagnostics screen shows the text "DEXTORA never asks for keys or passwords" next to "Copy support report". | T-CORE-34 | E | G1 |
| SR-CORE-43 | "Show the last sent report" shows the exact stored payload. | T-CORE-38 | I | G1 |
| SR-CORE-44 | Telemetry posts only to the constant endpoint host over HTTPS, with timeout 5 s, `blocking => false` and no retries. | T-CORE-40 | U | G1 |
| SR-CORE-45 | The settings schema supports `capability` and `audit` per section (MODULE-API.md §6.1). The REST route rejects (403, nothing saved) a save that changes a field of a section without its capability. The UI shows a locked section read-only. An audited change writes `core.settings.audit` and e-mails the site admin address without full values. | T-CORE-54: shop manager changes a `manage_options` section → 403, nothing saved; unchanged locked section + other sections save; audit log line and e-mail (mail catcher) without full values | I | G1 |
| SR-CORE-46 | Core validators and the NBU QR payload builder (ADR 0009): EDRPOU and RNOKPP checksums [S21][S22]; IBAN `UA` + 29 characters + mod-97; QR fields typed, CR/LF/control characters removed, field limits and the 475-byte payload limit for format 002 [S20], amount as `UAH` + shortest form from minor units, UAH only, Base64URL without padding. | T-CORE-55: unit vectors of ua-b2b.md §13 + hostile inputs (LF, NUL, over-long, non-UAH) | U | G1 |
| SR-CORE-47 | The wordpress.org author query (ADR 0012) runs only when the admin opens the catalog. It uses the fixed host `api.wordpress.org` over HTTPS, `wp_safe_remote_get`, timeout 10 s, no redirects, a 1 MiB response limit and the fixed user agent `DEXTORA-Catalog/1.0`. It sends no site data. The answer passes a schema check; only `dextora`/`dextora-*` slugs stay; text is sanitized (description: `<strong>`/`<em>` only). The answer is cached 12 h; a failure falls back to the static list, writes `core.catalog.remote_failed` and is not cached. | T-CORE-56: request URL and args (host, no site URL, UA, limits); merge (new slug, planned, foreign slug dropped, HTML/JS removed, market tag); cache hit without a second request, TTL 12 h; failure fallback per reason with the log line; tampered cache checked again | U | G1 |
