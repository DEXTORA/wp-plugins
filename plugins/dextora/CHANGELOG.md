# Changelog

All notable changes of the `dextora` plugin. Format: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [Unreleased]

### Added

- Plugin bootstrap with the core hooks `dextora_loaded`, `dextora_register_modules`, `dextora_modules_booted`.
- PSR-4 autoloader for `Dextora\Core\`.
- Public API functions `dextora()` and `dextora_register_module()`.
- Module registry: required manifest fields and module id check.
- HPOS and cart/checkout blocks compatibility declaration.
