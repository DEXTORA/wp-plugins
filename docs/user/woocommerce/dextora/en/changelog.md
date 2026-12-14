---
title: "DEXTORA core: changelog"
description: "Changes of the DEXTORA core plugin by version. The plugin has no public release yet. The list shows the changes in development."
order: 99
updated: "2026-12-14"
applies_to: "unreleased"
draft: true
---

The plugin has no public release yet.

## In development

### Added

- Plugin start with the core hooks `dextora_loaded`, `dextora_register_modules` and `dextora_modules_booted`.
- Class autoloader for the core code.
- Public functions `dextora()` and `dextora_register_module()`.
- Module registry: check of the required manifest fields and of the module id.
- Compatibility with WooCommerce HPOS and with the Cart and Checkout blocks.
