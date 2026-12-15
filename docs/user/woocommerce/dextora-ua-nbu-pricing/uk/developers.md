---
title: "DEXTORA NBU Pricing for WooCommerce: для розробників"
nav_title: "Розробникам"
description: "Ключі даних товару, таблиці курсів і перерахунків, маршрут налаштувань, запити до API НБУ і правила роботи з грошима."
order: 90
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

> [!NOTE]
> Модуль заплановано. Назви нижче взято зі специфікації. Остаточні назви з'являться разом із кодом модуля.

## Хуки і фільтри

TODO(spec)

## Маршрут REST для налаштувань

| Маршрут | Для чого |
|---|---|
| `dextora/v1/modules/ua-nbu-pricing/settings` | Маршрут ядра для читання і збереження налаштувань модуля. |

Ручний запуск перерахунку потребує права `manage_woocommerce` і nonce.

## Ключі даних

| Де | Ключ або таблиця | Вміст |
|---|---|---|
| Мета товару | `_dextora_nbu_base_price`, `_dextora_nbu_base_sale_price`, `_dextora_nbu_base_currency`, `_dextora_nbu_margin` | Базові дані товару |
| Таблиця | `{prefix}dextora_nbu_rates` | Дата, валюта, курс, час отримання |
| Таблиця | `{prefix}dextora_nbu_runs` | Час перерахунку, курси, кількості, помилки |

Модуль не зберігає персональних даних.

## Запис цін

Модуль записує `regular_price` і `sale_price` через CRUD API `WC_Product`. Модуль робить це частинами через Action Scheduler. Повторний запуск частини дає той самий результат.

## Запити до API НБУ

API не потребує ключа. Модуль додає `&json`, бо типовий формат відповіді — XML.

```text
https://bank.gov.ua/NBUStatService/v1/statdirectory/exchange?date=YYYYMMDD&json
https://bank.gov.ua/NBUStatService/v1/statdirectory/exchange?valcode=EUR&date=YYYYMMDD&json
https://bank.gov.ua/NBU_Exchange/exchange_site?start=YYYYMMDD&end=YYYYMMDD&valcode=usd&sort=exchangedate&order=desc&json
```

- Модуль завжди передає `date` — поточну дату за Києвом. Без `date` API після 15:30 повертає курс на наступний робочий день.
- Модуль читає `units` і `rate_per_unit`, коли вони є. Модуль не вважає, що курс завжди на 1 одиницю.
- Модуль не використовує поле `txt` для логіки.

## Правила роботи з грошима

- Курси і ціни — десяткові рядки з фіксованою кількістю знаків. Модуль використовує BCMath, коли він є, інакше цілі мінімальні одиниці.
- Модуль не порівнює числа з плаваючою комою.
- Модуль перевіряє, що курс є числом, і порівнює його з останнім курсом перед перерахунком.
