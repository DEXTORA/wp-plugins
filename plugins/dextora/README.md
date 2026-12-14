# DEXTORA (core plugin)

The core plugin of the DEXTORA family: admin shell, module catalog, settings, log and diagnostics.
Architecture and the module contract: [docs/handbook/ARCHITECTURE.md](../../docs/handbook/ARCHITECTURE.md), [docs/handbook/MODULE-API.md](../../docs/handbook/MODULE-API.md).

Status: phase 0 skeleton. It has the bootstrap, the autoloader, the public API functions `dextora()` and `dextora_register_module()`, and the module registry (required fields and id check only).

## Layout

| Path | Content |
|---|---|
| `dextora.php` | Plugin header and bootstrap only |
| `src/` | PSR-4 classes, namespace `Dextora\Core\` |
| `includes/functions.php` | Public API functions |
| `languages/` | `.pot` file |
| `tests/unit/` | PHPUnit unit tests (Brain Monkey) |
| `uninstall.php` | Removes the core options |

## Test

Run the checks from the repo root (see [docs/handbook/CI.md](../../docs/handbook/CI.md)):

```sh
composer install
composer test
composer phpcs
composer phpstan
```
