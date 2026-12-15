---
title: "DEXTORA Dilovod for WooCommerce для розробників"
nav_title: "Розробникам"
description: "Ключі даних, таблиця черги, адреса вебхука і виклики API «Діловода» в запланованому модулі DEXTORA Dilovod for WooCommerce."
order: 90
updated: "2026-12-15"
applies_to: "unreleased"
draft: true
---

> [!NOTE]
> Модуль запланований. Назви можуть змінитися до першого випуску.

## Хуки

TODO(spec): специфікація ще не дає списку публічних хуків.

## Дані, які зберігає модуль

| Де | Ключ або таблиця | Що |
|---|---|---|
| Метадані товару | `_dextora_dilovod_id` | Ідентифікатор зіставленого товару «Діловода» |
| Метадані замовлення | `_dextora_dilovod_doc_id` | Ідентифікатор замовлення покупця в «Діловоді» |
| Метадані замовлення | `_dextora_dilovod_status` | Стан синхронізації |
| Метадані покупця | `_dextora_dilovod_person_id` | Ідентифікатор зіставленого покупця в «Діловоді» |
| Таблиця | `{prefix}dextora_dilovod_queue` | Завдання і результати. Дані покупця зберігаються в завданні лише до надсилання. |
| Параметр | `dextora_dilovod_secrets` | Ключ API і секрет вебхука, зашифровані ядром DEXTORA |

## Адреса вебхука

| Адреса | Перевірка | Для чого |
|---|---|---|
| `?wc-api=dextora_dilovod&t=<secret>` | Секретний токен в адресі, ліміт розміру JSON `packet` | Лише сигнал. Перед зміною даних модуль знову зчитує об'єкт через `getObject`. |

## Виклики API «Діловода»

- Транспорт: `POST` на адресу API, `application/x-www-form-urlencoded`, поле форми `packet` з JSON `{version, key, action, params}`.
- Дії: `getObject`, `saveObject`, `setDelMark`, `request`, `listMetadata`, `getMetadata`, `call` (наприклад, `saleOrderCreate`).
- Об'єкти: `catalogs.goods`, `catalogs.persons`, `documents.saleOrder` та інші. Назви полів модуль зчитує з `listMetadata` і `getMetadata` під час роботи.
- Паралельність: один обробник із блокуванням у базі даних. «Діловод» не дозволяє паралельних викликів.
