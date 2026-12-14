# 0013. Core API 1.0: contract details from the implementation

- Status: Accepted (records details; the owner can change them before the 1.0 release)
- Date: 2026-12-14
- Decided by: core implementation (phase 1 backend)
- Changes: MODULE-API.md §3, §4, §7; ARCHITECTURE.md §9 (no change of intent)

## Context

The phase 1 backend of the core implements MODULE-API.md and the core threat model. Some details were open or not possible as written. This ADR records each detail, so the contract does not change silently.

## Decision

1. **Manifest `name`** is a string **or a callable that returns a string**. A module registers on `plugins_loaded`, which is before `init`. A `__()` call at that time breaks I18N.md rule 4 and gives the WordPress 6.7 "translation loaded too early" notice. The callable is called when the name is shown. The core strips tags from the result.
2. **New optional manifest field `upgrade`**: callable `( string $old_version, string $new_version )`. The core calls it once in `boot_all()` when the stored module version differs from the manifest version, then stores the new version (ARCHITECTURE.md §5 upgrade routine). The hook `dextora_module_upgraded( $id, $old, $new )` fires after it.
3. **Manifest checks**:
   - The ids `core` and `dextora` are reserved.
   - `plugin_file` must be `dextora-<id>/<file>.php`. A module cannot claim the id of another folder.
   - An unknown manifest field rejects the manifest (`unknown_field:<name>`), so typos do not pass silently.
   - An invalid optional `docs_url` (not https) or `icon` (not an `.svg` inside the module folder) is dropped and logged (`core.module.field_dropped`). The manifest stays valid.
4. **Lifecycle hooks** (all with the module id first): `dextora_module_registered`, `dextora_module_upgraded`, `dextora_module_booted`, `dextora_module_boot_failed( $id, 'exception' )`, `dextora_module_enabled_changed( $id, $enabled )`, `dextora_settings_saved( $owner_id, $new, $old, $changed )`. A boot exception sets the status `error`; the other modules still boot.
5. **Encryption key**: `DEXTORA_ENCRYPTION_KEY` is input key material for HKDF-SHA256 (label `dextora/secrets/v1`), not a raw key. Any string works; 32 or more characters are recommended, and diagnostics warns below that. Without the constant the core uses `wp_salt( 'auth' )`. When the key or salt changes, stored secrets become unreadable: the status shows "not readable" and the module needs setup (SR-CORE-11). Stored format: `v1:<base64 nonce>:<base64 ciphertext>` (libsodium `crypto_secretbox`).
6. **Secret status** shows the last 4 characters only when the value has 8 or more characters. Shorter secrets show only "set".
7. **Debug mode** is one core setting for all modules, with a 24-hour timer (option `dextora_debug_until`). A per-module debug switch is not in 1.0.
8. **Telemetry consent** while telemetry is disabled in the build (ROADMAP phase 1 exit criterion 4): POST "allow" returns 409 and stores nothing; "no thanks" is stored.
9. **CSV export of the log** runs through `admin-post.php?action=dextora_log_export` (capability, then `check_admin_referer`), not through REST, because the file is streamed in pages of 500 rows.
10. **Audit e-mail** goes to the site admin e-mail. Subject: `DEXTORA: <module> — <section> changed`. The body has module, section, user id, UTC time, changed field ids, last 4 characters for IBAN and secret fields, the request id and a link `wp-admin/admin.php?page=dextora#/modules/<id>` (core: `#/settings`).
11. **Diagnostics check class**: `\Dextora\Core\Diagnostics\Check( id, label, callable, remote = false, fix_url = '' )` (MODULE-API.md §10).
12. **Database access**: the log classes get `wpdb` injected. The WPCS direct-database sniffs look only for the variable name `$wpdb`, so they do not fire there; the Psalm taint stubs treat all `wpdb` query methods as SQL sinks, so the G1 gate still covers them. All SQL is static with `prepare()` placeholders (`%i` for the table name).
13. **Test tooling**:
    - `phpcs.xml.dist` excludes `*/tests/*` from `WordPress.WP.AlternativeFunctions`, `WordPress.NamingConventions.PrefixAllGlobals` and `WordPress.WP.GlobalVariablesOverride`. Unit tests model WordPress with plain PHP and set `$GLOBALS['wpdb']` and WordPress constants as fixtures. Production code keeps all sniffs. The orchestrator accepted these exclusions; the owner adds the matching entries to `.security/suppressions.yml` (only the owner may approve entries there).
    - Psalm knows the core cron hooks and `dextora_settings_saved` from `packages/coding-standards/psalm/hooks/dextora/actions.json`.
    - Integration tests (`plugins/*/tests/integration`, WordPress test library) are excluded from PHPStan, because no stubs exist for the test library. Dev dependency `yoast/phpunit-polyfills` added for them; CI job `Integration (wp-env)` runs them.
    - Dev dependency `wp-cli/i18n-command` makes the POT file (`composer make-pot`); CI job `POT up to date` checks it.

## Consequences

- Module authors use `'name' => static fn () => __( '…', 'dextora-<id>' )` in new modules. A plain string still works.
- The UI PR reads the payloads described here; no other contract change is needed for it.
