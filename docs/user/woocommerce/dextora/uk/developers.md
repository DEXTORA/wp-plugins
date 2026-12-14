---
title: "Ядро DEXTORA: довідка для розробників"
description: "Хуки ядра, функція реєстрації модуля, маршрут REST для налаштувань, фільтри і константи wp-config ядра DEXTORA."
order: 90
updated: "2026-12-14"
applies_to: "unreleased"
draft: true
nav_title: "Розробникам"
---

> [!NOTE]
> Ядро в розробці. Остаточні назви з'являться разом із кодом ядра. Повний контракт модуля є в репозиторії: `docs/handbook/MODULE-API.md`.

## Хуки

Ядро запускає свої хуки на `plugins_loaded`. Файл модуля завантажується раніше за файл ядра. Не викликайте функції ядра під час завантаження файлу.

| Хук | Коли | Для чого |
|---|---|---|
| `dextora_loaded` | `plugins_loaded`, пріоритет 5 | Сервіси ядра готові. |
| `dextora_register_modules` | Одразу після `dextora_loaded` | Викличте `dextora_register_module()`. |
| `dextora_modules_booted` | Після запуску всіх сумісних модулів | Інтеграція між модулями. |

## Реєстрація модуля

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

Обов'язкові поля маніфесту: `id`, `markets`, `plugin_file`, `name`, `version`, `core_api`, `service_url`, `boot`. Ядро відхиляє маніфест без обов'язкового поля і записує причину в журнал.

## Сервіси ядра

Усі сервіси отримуйте через `dextora()`. Приклади:

```php
$settings = dextora()->settings( 'example' );
$value    = $settings->get( 'field_id' );
$secret   = dextora()->secrets( 'example' )->get( 'api_key' );
dextora()->log( 'example' )->error( 'example.code', 'Message' );
```

Інші сервіси: `http()`, `orders()`, `sign()`, `money()`, `blocks()`, `fields()`, `i18n()`, `validate()`, `rate_limit()`.

## Маршрут REST для налаштувань

| Маршрут | Для чого |
|---|---|
| `dextora/v1/modules/<id>/settings` | Читання і збереження налаштувань модуля. Маршрут перевіряє право модуля, право розділу і REST nonce. |

Якщо одне поле не проходить перевірку, не зберігається жодне.

## Фільтри

| Фільтр | Для чого |
|---|---|
| `dextora_<id>_settings_before_save( array $new, array $old )` | Змінити налаштування модуля перед збереженням. |
| `dextora_telemetry_enabled` | Хостинг може примусово вимкнути дані використання. Примусово увімкнути їх не можна. |

## Константи wp-config

| Константа | Для чого |
|---|---|
| `DEXTORA_ENCRYPTION_KEY` | Ключ шифрування секретів. Рекомендовано. |
| `DEXTORA_<ID>_<KEY>` | Значення одного секрету модуля, наприклад `DEXTORA_WAYFORPAY_SECRET_KEY`. Має пріоритет над збереженим значенням і блокує поле. |

## Зберігання даних

| Дані | Де |
|---|---|
| Прапорці модулів | Параметр `dextora_modules` |
| Налаштування модуля | Параметр `dextora_<id>_settings` |
| Секрети модуля | Параметр `dextora_<id>_secrets`, зашифровано |
| Журнал подій | Таблиця `{prefix}dextora_log` |

## Діагностичні перевірки

Модуль додає перевірки через поле маніфесту `diagnostics`. Перевірка повертає `pass`, `warn` або `fail`. Перевірка не повинна звертатися до зовнішнього API, крім перевірки з `remote => true`. Таку перевірку ядро запускає лише після натискання **Запустити віддалені перевірки**.
