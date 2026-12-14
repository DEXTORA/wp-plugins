---
title: "DEXTORA core: developer reference"
description: "Core hooks, the module registration function, the settings REST route, settings filters and wp-config constants of the DEXTORA core."
order: 90
updated: "2026-12-14"
applies_to: "unreleased"
draft: true
nav_title: "Developers"
---

> [!NOTE]
> The core is in development. Final names come with the core code. The full module contract is in the repository: `docs/handbook/MODULE-API.md`.

## Hooks

The core fires its hooks on `plugins_loaded`. A module file loads before the core file. Do not call core functions at file load.

| Hook | When | Use |
|---|---|---|
| `dextora_loaded` | `plugins_loaded`, priority 5 | Core services are ready. |
| `dextora_register_modules` | Right after `dextora_loaded` | Call `dextora_register_module()`. |
| `dextora_modules_booted` | After all compatible modules started | Integration between modules. |

## Register a module

```php
add_action( 'dextora_register_modules', static function () {
	dextora_register_module(
		array(
			'id'          => 'example',
			'plugin_file' => plugin_basename( __FILE__ ),
			'name'        => __( 'Example', 'dextora-example' ),
			'version'     => '1.0.0',
			'markets'     => array( '*' ),
			'core_api'    => '1.0',
			'service_url' => 'https://dextora.agency/',
			'boot'        => array( Plugin::class, 'boot' ),
		)
	);
} );
```

Required manifest fields: `id`, `markets`, `plugin_file`, `name`, `version`, `core_api`, `service_url`, `boot`. The core rejects a manifest without a required field and writes the reason to the log.

## Core services

Get all services from `dextora()`. Examples:

```php
$settings = dextora()->settings( 'example' );
$value    = $settings->get( 'field_id' );
$secret   = dextora()->secrets( 'example' )->get( 'api_key' );
dextora()->log( 'example' )->error( 'example.code', 'Message' );
```

Other services: `http()`, `orders()`, `sign()`, `money()`, `blocks()`, `fields()`, `i18n()`, `validate()`, `rate_limit()`.

## Settings REST route

| Route | Use |
|---|---|
| `dextora/v1/modules/<id>/settings` | Read and save the settings of a module. The route checks the module capability, the section capability and the REST nonce. |

The save fails as a whole when one field fails.

## Filters

| Filter | Use |
|---|---|
| `dextora_<id>_settings_before_save( array $new, array $old )` | Change the module settings before save. |
| `dextora_telemetry_enabled` | A host can force usage data off. It cannot force it on. |

## wp-config constants

| Constant | Use |
|---|---|
| `DEXTORA_ENCRYPTION_KEY` | Key for the encryption of secrets. Recommended. |
| `DEXTORA_<ID>_<KEY>` | Value of one module secret, for example `DEXTORA_WAYFORPAY_SECRET_KEY`. It wins over the stored value and locks the field. |

## Storage

| Data | Where |
|---|---|
| Module flags | Option `dextora_modules` |
| Module settings | Option `dextora_<id>_settings` |
| Module secrets | Option `dextora_<id>_secrets`, encrypted |
| Event log | Table `{prefix}dextora_log` |

## Diagnostics checks

A module adds checks with the manifest field `diagnostics`. A check returns `pass`, `warn` or `fail`. A check must not call an external API, except a check with `remote => true`. The core runs such a check only after the click on **Run remote checks**.
