# Changelog

All notable changes of the `dextora` plugin. Format: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [Unreleased]

### Added

- Plugin bootstrap with the core hooks `dextora_loaded`, `dextora_register_modules`, `dextora_modules_booted`.
- PSR-4 autoloader for `Dextora\Core\`.
- Public API functions `dextora()` and `dextora_register_module()`.
- Module registry: full manifest validation (markets, plugin folder, types, unknown fields), core API version check, `requires` check, enable/disable, upgrade callable, lifecycle hooks (ADR 0011).
- Settings framework: schema-driven sections, typed sanitizers (IBAN, EDRPOU, https URL, media, order status), per-section capability and audit (log line + admin e-mail).
- Secrets store: libsodium encryption at rest, wp-config constant override, masked status only.
- Event log: own table, PII redaction, levels, debug mode with 24 h timer, retention 7–90 days and 50 000-row cap (Action Scheduler or WP-Cron), CSV export with formula escaping.
- Diagnostics: core checks, Site Health tests (HPOS, checkout type, Action Scheduler, HTTPS, PHP extensions), copy-only support report.
- Module catalog: bundled static catalog plus the wordpress.org author query (ADR 0012), sorted by store country (ADR 0010); install, activate and update through the WordPress upgrader.
- Onboarding state and telemetry consent storage; telemetry client hard-disabled in this build.
- REST routes under `dextora/v1` with capability and nonce checks.
- Uninstall: exact core keys only, log table only with "Delete data on uninstall", multisite-aware.
- HPOS and cart/checkout blocks compatibility declaration.
