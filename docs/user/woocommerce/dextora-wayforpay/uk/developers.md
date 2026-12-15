---
title: "DEXTORA WayForPay for WooCommerce для розробників"
nav_title: "Розробникам"
description: "Хук, URL зворотного виклику, маршрут REST, ключі метаданих замовлення, опції, константи wp-config і заплановані дії модуля WayForPay."
order: 90
updated: "2026-12-15"
applies_to: ">=0.1.0"
---

> [!NOTE]
> Версія 0.1.0 — тестовий випуск (0.x). Назви можуть змінитися до версії 1.0.

## Хук

| Хук | Аргументи | Коли |
|---|---|---|
| `dextora_wayforpay_payment_approved` | `WC_Order $order`, `array $event` (`reference`, `status`, `payment_system`, `mode`) | Після того, як перевірена подія «Approved» завершує оплату замовлення. Масив не містить секрету, підпису і даних картки. |

## Кінцеві точки

| Кінцева точка | Метод | Доступ |
|---|---|---|
| `/?wc-api=dextora_wayforpay` | POST | Зворотний виклик WayForPay. Підписане тіло JSON, максимум 64 КБ. Відповідає `accept` лише після перевірки підпису. |
| `/wp-json/dextora-wayforpay/v1/order-status?order=<id>&key=<order key>` | GET | Статус замовлення для сторінки подяки: `pending`, `paid` або `failed`. Потрібен ключ замовлення. |
| `/?dextora-wayforpay-pay=<order key>` | GET | Резервна сторінка з підписаною формою переходу на сторінку оплати WayForPay, коли серверний запит до WayForPay не вдається. |
| `admin-post.php?action=dextora_wayforpay_check&order_id=<id>` | GET | Кнопка **Check status**. Потрібні право `edit_shop_orders` і nonce. |

## Метадані замовлення

| Ключ | Значення |
|---|---|
| `_dextora_wfp_reference` | Поточний референс WayForPay `<order id>-<attempt number>` |
| `_dextora_wfp_references` | Останні 20 референсів замовлення |
| `_dextora_wfp_attempt` | Номер останньої спроби |
| `_dextora_wfp_mode` | `live` або `test` |
| `_dextora_wfp_status`, `_dextora_wfp_reason_code` | Останній статус і код причини WayForPay |
| `_dextora_wfp_card_mask`, `_dextora_wfp_payment_system`, `_dextora_wfp_fee` | Дані WayForPay для показу |
| `_dextora_wfp_history` | Останні 20 подій (джерело, статус, код причини, референс, час, ідентифікатор запиту) |
| `_dextora_wfp_refund_unknown` | Модуль задає його після повернення коштів з невідомим результатом |
| `_dextora_wfp_checks` | Кількість автоматичних перевірок статусу |

Модуль використовує лише API `WC_Order` (HPOS і зберігання в записах).

## Опції і константи

| Назва | Значення |
|---|---|
| `dextora_wayforpay_settings` | Налаштування модуля (API налаштувань ядра) |
| `dextora_wayforpay_secrets` | Зашифровані секретні ключі (API секретів ядра) |
| `woocommerce_dextora_wayforpay_settings` | Налаштування способу оплати (назва, опис) |
| `dextora_wayforpay_callbacks`, `dextora_wayforpay_sig_fails` | Останні 10 зворотних викликів, час помилок підпису |
| `DEXTORA_WAYFORPAY_SECRET_KEY`, `DEXTORA_WAYFORPAY_TEST_SECRET_KEY` | Необов'язкові константи `wp-config.php` для ключів |

## Заплановані дії

Хук Action Scheduler `dextora_wayforpay_check_status` (група `dextora-wayforpay`), аргумент: ідентифікатор замовлення. Максимум 3 перевірки для одного замовлення; для замовлень, старших за 7 днів, перевірок немає.

## Видалення

Під час видалення модуль видаляє опції, секретні ключі, налаштування способу оплати, блокування і заплановані дії. Метадані і примітки замовлень залишаються.
