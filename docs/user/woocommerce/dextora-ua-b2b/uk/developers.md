---
title: "DEXTORA B2B Invoices for WooCommerce для розробників"
nav_title: "Розробникам"
description: "Хуки, ключі метаданих замовлення і покупця, ідентифікатори полів, опції, константа папки рахунків і дії адмінки модуля B2B."
order: 90
updated: "2026-12-15"
applies_to: ">=0.1.0"
---

> [!NOTE]
> Версія 0.1.0 — тестовий випуск (0.x). Назви можуть змінитися до версії 1.0.

## Хуки

| Хук | Тип | Аргументи | Призначення |
|---|---|---|---|
| `dextora_ua_b2b_invoice_unit` | фільтр | `string $unit`, `WC_Order_Item_Product $item` | Одиниця виміру рядка товару в рахунку. Типово: `шт.` або атрибут товару `unit`. |
| `dextora_ua_b2b_invoice_generated` | дія | `WC_Order $order`, `string $path` | Спрацьовує після того, як модуль створив PDF рахунку. |
| `dextora_ua_b2b_build_invoice` | дія Action Scheduler | `int $order_id` | Фонове створення рахунку. Група `dextora-ua-b2b`. |

> [!WARNING]
> Не давайте посилань на `$path` з `dextora_ua_b2b_invoice_generated` і не публікуйте його. Це приватний шлях до файлу рахунку.

```php
add_filter( 'dextora_ua_b2b_invoice_unit', function ( $unit, $item ) {
	$product = $item->get_product();
	return ( $product && $product->is_virtual() ) ? 'посл.' : $unit;
}, 10, 2 );
```

## Метадані замовлення

Модуль записує ті самі канонічні ключі для класичних і блокових замовлень. Читайте лише ці ключі. Використовуйте CRUD API `WC_Order` (сумісно з HPOS).

| Ключ | Значення |
|---|---|
| `_dextora_b2b_is_business` | `yes` або `no` |
| `_dextora_b2b_tax_code` | ЄДРПОУ або РНОКПП, цифри як рядок |
| `_dextora_b2b_vat_number` | ІПН платника ПДВ, 12 цифр як рядок |
| `_dextora_b2b_invoice_number` | Номер рахунку: префікс і порядковий номер |
| `_dextora_b2b_invoice_date` | Дата рахунку, `Y-m-d` |
| `_dextora_b2b_invoice_file` | Лише назва файлу PDF |
| `_dextora_b2b_payee_hash` | Хеш реквізитів постачальника на момент створення рахунку (для позначки «Застарілий») |
| `_dextora_b2b_order_hash` | Хеш даних замовлення на момент створення рахунку (для позначки «Застарілий») |
| `_dextora_b2b_qr_error` | Причина, чому рахунок не має QR-коду |

Зберігайте податкові коди як рядки: код ЄДРПОУ може починатися з нулів.

## Метадані покупця

Метадані користувача для автозаповнення в класичному оформленні замовлення: `_dextora_b2b_is_business`, `_dextora_b2b_tax_code`, `_dextora_b2b_vat_number`.

## Поля оформлення замовлення

| Оформлення | Ключі полів |
|---|---|
| Класичне | `dextora_ua_b2b_is_business`, `dextora_ua_b2b_tax_code`, `dextora_ua_b2b_vat_number` |
| Блокове (Additional Checkout Fields API, розташування `order`) | `dextora-ua-b2b/is-business`, `dextora-ua-b2b/tax-code`, `dextora-ua-b2b/vat-number` |

WooCommerce також зберігає власну копію значень блокових полів під `_wc_other/<id>`. Назва компанії — це стандартне поле `billing_company`.

## Опції

| Опція | Значення |
|---|---|
| `dextora_ua_b2b_settings` | Налаштування модуля |
| `dextora_ua_b2b_secrets` | Секрети модуля (ключ посилань на рахунки) |
| `dextora_ua_b2b_invoice_seq` | Останній виданий номер рахунку |
| `dextora_ua_b2b_storage` | Дані сховища рахунків |

Налаштування модуля використовують маршрут налаштувань ядра DEXTORA `dextora/v1/modules/ua-b2b/settings`.

## Платіжний шлюз

Ідентифікатор шлюзу: `dextora_ua_b2b_invoice`.

## Папка рахунків

Типово: `wp-content/uploads/dextora-ua-b2b/<random>/<random>.pdf` з файлами заборони `index.php`, `.htaccess` і `web.config`.

Щоб зберігати файли за межами кореня сайту, задайте константу у `wp-config.php`:

```php
define( 'DEXTORA_UA_B2B_INVOICE_DIR', '/home/example/private/invoices' );
```

## URL завантаження рахунку

```text
?dextora-ua-b2b-invoice=<order id>&exp=<unix time>&sig=<signature>
```

- Посилання дійсне 24 години. Ключа замовлення в посиланні немає.
- Покупець замовлення, що увійшов, і користувачі з правом `edit_shop_orders` завантажують рахунок без підпису.
- Після 20 невдалих перевірок з однієї IP-адреси за 10 хвилин модуль відповідає кодом 429.
- Відповідь — PDF як вкладення із заголовками `Cache-Control: private, no-store`, `noindex` і `X-LiteSpeed-Cache-Control: no-cache`.

Не створюйте цей URL самостійно. Модуль створює його на сторінці подяки і в «Мій обліковий запис».

## Дії адмінки

Блок **B2B** надсилає запити `admin-post.php` з nonce. Кожна дія потребує права `edit_shop_orders`.

| Дія | Що робить |
|---|---|
| `dextora_ua_b2b_download` | Завантажує PDF рахунку. |
| `dextora_ua_b2b_regenerate` | Створює новий PDF з тим самим номером. |
| `dextora_ua_b2b_send` | Надсилає лист «Рахунок клієнта / Деталі замовлення» з PDF. |

Модуль не має власних маршрутів REST і дій AJAX.

## Видалення

Видалення плагіна видаляє налаштування модуля, секрети, лічильник номерів, опцію сховища, блокування, транзієнти обмеження спроб і заплановані створення рахунків. Метадані й примітки замовлень залишаються. Файли PDF рахунків модуль видаляє, лише коли увімкнено «Видаляти створені файли рахунків під час видалення плагіна». Він видаляє лише власні файли `.pdf` з випадковими назвами і ніколи не переходить за посиланнями.
