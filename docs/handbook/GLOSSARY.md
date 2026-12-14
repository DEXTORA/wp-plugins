# Glossary

One term, one meaning. Use these terms in all docs and code comments.

| Term | Meaning |
|---|---|
| Core | The plugin `dextora`. It gives the admin shell, the shared PHP library and the module registry. |
| Module | A separate wordpress.org plugin that requires the core and registers with it. |
| Manifest | The array a module passes to `dextora_register_module()`. |
| Market | A country (ISO 3166-1 alpha-2 code in lower case, e.g. `ua`), `eu` for EU-wide, or `*` for all. Declared in the manifest `markets`. |
| Store country | The country part of the WooCommerce option `woocommerce_default_country`. |
| Core API version | `MAJOR.MINOR` version of the public core interface. Separate from the core plugin version. |
| Catalog | The core screen that lists all DEXTORA modules with install and activate actions. |
| Settings schema | The array that describes the settings of a module. The core renders it. |
| Secret | A setting that is a credential (key, password, token). Stored encrypted, never shown in full. |
| Gate | A security or quality check that blocks progress until it passes (G0–G5, SECURITY.md). |
| Suppression | An owner-approved, expiring exception for a false positive of a gate tool. |
| Provider | An external company whose API a module calls (payment provider, bank, carrier, SaaS). |
| Callback | An HTTP request from a provider to the site that reports a status. Some providers call it webhook or serviceUrl. |
| Hosted payment page | The provider page where the shopper enters payment data. The site never receives card data. |
| Classic checkout | The checkout page with the `[woocommerce_checkout]` shortcode. |
| Block checkout | The checkout page with the WooCommerce Checkout block. |
| HPOS | WooCommerce High-Performance Order Storage (custom order tables). |
| Additional Checkout Fields API | WooCommerce API for extra fields in the block checkout (`woocommerce_register_additional_checkout_field()`). |
| Order meta | Data saved on a `WC_Order` through the CRUD API. |
| EDRPOU | ЄДРПОУ, 8-digit identification code of a Ukrainian legal entity. |
| RNOKPP | РНОКПП, 10-digit registration number of a taxpayer's account card (individuals, ФОП). Often called ІПН. |
| VAT payer number | 12-digit ІПН платника ПДВ. |
| Invoice | Рахунок на оплату: a document with payee details, amount and goods, for a bank transfer. |
| NBU QR code | Payment QR code by NBU Resolution No. 97 of 19.08.2025 (formats 001, 002, 003). |
| Installments | Bank "pay in parts" products (Оплата частинами, Покупка частинами). |
| Hold | A state where the bank approved the payment and waits for the shop to confirm or cancel. |
| Waybill | ТТН / експрес-накладна: the carrier shipment document with a tracking number. |
| Point | A carrier branch, parcel locker or pickup point. |
| Register | Реєстр / scan sheet: a carrier list that groups waybills for handover. |
| COD | Cash on delivery (накладений платіж), including Nova Poshta "payment control". |
| Telemetry | Opt-in anonymous usage data from the core (TELEMETRY.md). |
| ADR | Architecture Decision Record in `docs/decisions/`. |
| Owner | The DEXTORA owner. Makes product, legal and override decisions. |
