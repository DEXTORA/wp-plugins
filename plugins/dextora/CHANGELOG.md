# Changelog

All notable changes of the `dextora` plugin. Format: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [Unreleased]

## [0.1.0] - 2026-12-14

### Added

- Admin app (React, `@wordpress/components`): one "DEXTORA" menu with Dashboard, Modules, Settings, Log and diagnostics, Getting started (UI.md §3).
- Modules screen: market filter (store country first, all markets, each market code with counts), category filter, search, status badges ("Available", "Coming soon"), install, activate and update through the REST routes, progress and error states.
- Settings screen drawn from the REST schema for the core and for each module (`?module=<id>`): all field types of core API 1.0, secret field (set, last 4 characters, locked by wp-config, replace, remove), read-only locked sections, audit note, save bar with unsaved changes, inline field errors.
- Log and diagnostics screen: checks with fix links, "Run remote checks", "Copy support report" with the text "DEXTORA never asks for keys or passwords", log filters (module, level, dates, order id, request id, code), pagination, entry details with the JSON context as text, CSV export, clear with typed confirmation.
- Onboarding wizard: welcome, shop profile, modules of the store market (nothing checked in advance), module setup links, telemetry consent step (inactive in this version, explained on screen), finish checklist; skippable.
- Ukrainian translation file for translate.wordpress.org (`translations/dextora-uk.po`), JS translations via `wp_set_script_translations()`.
- Build script `bin/build-plugin.sh` for the wordpress.org zip; wordpress.org icon and banners in `.wordpress-org/`.

- Plugin bootstrap with the core hooks `dextora_loaded`, `dextora_register_modules`, `dextora_modules_booted`.
- PSR-4 autoloader for `Dextora\Core\`.
- Public API functions `dextora()` and `dextora_register_module()`.
- Module registry: full manifest validation (markets, plugin folder, types, unknown fields), core API version check, `requires` check, enable/disable, upgrade callable, lifecycle hooks (ADR 0013).
- Settings framework: schema-driven sections, typed sanitizers (IBAN, EDRPOU, https URL, media, order status), per-section capability and audit (log line + admin e-mail).
- Secrets store: libsodium encryption at rest, wp-config constant override, masked status only.
- Event log: own table, PII redaction, levels, debug mode with 24 h timer, retention 7–90 days and 50 000-row cap (Action Scheduler or WP-Cron), CSV export with formula escaping.
- Diagnostics: core checks, Site Health tests (HPOS, checkout type, Action Scheduler, HTTPS, PHP extensions), copy-only support report.
- Module catalog: bundled static catalog plus the wordpress.org author query (ADR 0012), sorted by store country (ADR 0010); install, activate and update through the WordPress upgrader.
- Onboarding state and telemetry consent storage; telemetry client hard-disabled in this build.
- REST routes under `dextora/v1` with capability and nonce checks.
- Uninstall: exact core keys only, log table only with "Delete data on uninstall", multisite-aware.
- HPOS and cart/checkout blocks compatibility declaration.

### Changed

- Display name "DEXTORA for WooCommerce" (owner decision 2026-12-14); the slug stays `dextora`.
- Requires WordPress 6.6 or later (the admin app uses the `react-jsx-runtime` script of WordPress 6.6).
