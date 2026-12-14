# DEXTORA (core plugin)

The core plugin of the DEXTORA family: admin shell, module catalog, settings, log and diagnostics.
Architecture and the module contract: [docs/handbook/ARCHITECTURE.md](../../docs/handbook/ARCHITECTURE.md), [docs/handbook/MODULE-API.md](../../docs/handbook/MODULE-API.md).

Status: phase 1 backend (core API 1.0). Module registry, settings, secrets, log, diagnostics, catalog, onboarding and telemetry consent, with REST routes under `dextora/v1`. The React admin UI comes in a later PR. Contract details: [ADR 0011](../../docs/decisions/0011-core-api-1-0-contract-details.md), catalog: [ADR 0012](../../docs/decisions/0012-catalog-wordpress-org-query.md).

## Layout

| Path | Content |
|---|---|
| `dextora.php` | Plugin header and bootstrap only |
| `src/` | PSR-4 classes, namespace `Dextora\Core\` |
| `includes/functions.php` | Public API functions |
| `catalog/modules.json` | Bundled static module catalog |
| `languages/` | `.pot` file |
| `tests/unit/` | PHPUnit unit tests (Brain Monkey) |
| `tests/integration/` | Integration tests with the WordPress test library (wp-env, Docker) |
| `uninstall.php` | Removes the core options (log table only with "Delete data on uninstall") |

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

Regenerate `languages/dextora.pot` after string changes (WP-CLI with the i18n command):

```sh
wp i18n make-pot plugins/dextora plugins/dextora/languages/dextora.pot --domain=dextora --exclude=tests,vendor,node_modules,build
```
