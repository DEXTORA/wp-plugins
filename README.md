# DEXTORA WordPress plugins

A family of free, GPL WordPress and WooCommerce plugins by [DEXTORA](https://dextora.agency/).
One core plugin gives the shared admin, settings, log, diagnostics and PHP library. Each feature set is a separate wordpress.org plugin that requires the core.

Status: **phase 0**. Specification, CI skeleton ([docs/handbook/CI.md](docs/handbook/CI.md)) and a minimal core plugin skeleton in `plugins/dextora/`.

## Plugins

| Plugin | Slug | What it does | Phase |
|---|---|---|---|
| DEXTORA | `dextora` | Core: DEXTORA admin menu, module catalog, settings framework, log, diagnostics, onboarding, opt-in telemetry, shared PHP library | 1 |
| DEXTORA B2B for Ukraine | `dextora-ua-b2b` | EDRPOU / RNOKPP fields with checksums, company name, +380 phone check, invoice PDF with the NBU payment QR code | 1 |
| DEXTORA Payments for WayForPay | `dextora-wayforpay` | WayForPay gateway: hosted page, callbacks, refunds, HPOS, block checkout | 2 |
| DEXTORA Installments for Ukraine | `dextora-ua-installments` | PrivatBank "Оплата частинами", monobank "Покупка частинами", A-Bank (when the API is available) | 3 |
| DEXTORA Delivery for Ukraine | `dextora-ua-delivery` | Nova Poshta, Rozetka Delivery, Meest: points, waybills, bulk, labels, prices, tracking, statuses | 4 |
| DEXTORA Assistant | `dextora-assistant` | Connector to the DEXTORA Assistant SaaS: chat widget, secure connect, catalog sync for CRM | 5 |
| DEXTORA IBAN Payments for Ukraine | `dextora-ua-iban-payments` | Bank transfer by invoice and NBU QR; automatic order confirmation from the monobank or PrivatBank statement | 6 |
| DEXTORA CRM Bridge for Ukraine | `dextora-ua-crm-bridge` | Orders and leads to KeyCRM, SalesDrive, LP-CRM; website forms to Binotel and Ringostat | 7 |
| DEXTORA PRRO for Ukraine | `dextora-ua-prro` | Fiscal receipts through Checkbox and Vchasno.Kasa; UKTZED and tax codes free | 8 |
| DEXTORA Sync for Dilovod | `dextora-dilovod` | Products, stock, prices and orders with Dilovod | 9 |
| DEXTORA NBU Pricing for Ukraine | `dextora-ua-nbu-pricing` | Prices in USD/EUR, sale in UAH at the NBU rate + margin | 10 |

Slugs and names follow [ADR 0010](docs/decisions/0010-geo-markets-in-slugs-and-catalog.md): `dextora-<cc>-<function>` and "DEXTORA <Function> for <Country>" for country-specific modules; provider-named and market-agnostic plugins have no market code. The core catalog shows the modules of the store country first.

All plugins are free in full: no Pro version, no locked features. Updates come only from wordpress.org.

## Documentation

### Handbook (rules for every DEXTORA plugin, current and future)

| File | Content |
|---|---|
| [docs/handbook/ARCHITECTURE.md](docs/handbook/ARCHITECTURE.md) | Core + module model, repo layout, naming, dependencies, storage, logging, diagnostics, wordpress.org rules |
| [docs/handbook/MODULE-API.md](docs/handbook/MODULE-API.md) | The contract for module authors, with PHP examples |
| [docs/handbook/SECURITY.md](docs/handbook/SECURITY.md) | Security gates G0–G5 and secure coding rules |
| [docs/handbook/QUALITY.md](docs/handbook/QUALITY.md) | Platform minimums, standards, tests, CI matrix, release and wordpress.org checklists, docs site plan |
| [docs/handbook/CI.md](docs/handbook/CI.md) | Workflows, the gate of each check, required status checks, gate proof |
| [docs/handbook/UI.md](docs/handbook/UI.md) | Admin UI technology, principles, screens, components, accessibility (visuals in Figma) |
| [docs/handbook/I18N.md](docs/handbook/I18N.md) | Text domains, translation workflow |
| [docs/handbook/TELEMETRY.md](docs/handbook/TELEMETRY.md) | Opt-in telemetry: consent, data allowlist, transport, tests |
| [docs/handbook/BUSINESS-FIT.md](docs/handbook/BUSINESS-FIT.md) | How plugins support DEXTORA services; allowed and forbidden links |
| [docs/handbook/DOCS-STYLE.md](docs/handbook/DOCS-STYLE.md) | Writing rules, files per plugin, ADRs, changelogs |
| [docs/handbook/NEW-MODULE.md](docs/handbook/NEW-MODULE.md) | Step-by-step checklist for a new module |
| [docs/handbook/templates/module-spec.md](docs/handbook/templates/module-spec.md) | Module spec template |
| [docs/handbook/templates/threat-model.md](docs/handbook/templates/threat-model.md) | Threat model template (gate G0) |
| [docs/handbook/GLOSSARY.md](docs/handbook/GLOSSARY.md) | Terms |
| [docs/handbook/templates/user-docs/](docs/handbook/templates/user-docs/) | User docs page templates (uk, en) |

### User docs (dextora.agency plugin section)

Source of the plugin section on dextora.agency: `/<lang>/plugins/<platform>/<slug>/` ([ADR 0011](docs/decisions/0011-user-docs-on-main-site.md)). The site reads these files at build time.

| Path | Content |
|---|---|
| [docs/user/README.md](docs/user/README.md) | Contract with the site build: layout, `module.json`, frontmatter, Markdown, translation and call-to-action rules |
| [docs/user/platforms.json](docs/user/platforms.json) | Platforms: WooCommerce (active); Shopify, Horoshop, PrestaShop, Magento (planned) |
| [docs/user/woocommerce/dextora/](docs/user/woocommerce/dextora/) | Core: starter pages (draft) |
| [docs/user/woocommerce/dextora-ua-b2b/](docs/user/woocommerce/dextora-ua-b2b/) | B2B for Ukraine: starter pages (draft) |

Check: `node bin/check-user-docs.mjs` (CI job "Docs check"). This repo holds code for WooCommerce only. The code location for other platforms is open ([docs/OPEN-QUESTIONS.md](docs/OPEN-QUESTIONS.md) C7).

### Module specs

[B2B](docs/modules/ua-b2b.md) · [WayForPay](docs/modules/wayforpay.md) · [Installments](docs/modules/ua-installments.md) · [Delivery](docs/modules/ua-delivery.md) · [Assistant](docs/modules/assistant.md) · [IBAN payments](docs/modules/ua-iban-payments.md) · [CRM bridge](docs/modules/ua-crm-bridge.md) · [PRRO](docs/modules/ua-prro.md) · [Dilovod](docs/modules/dilovod.md) · [NBU pricing](docs/modules/ua-nbu-pricing.md)

All modules, wave-3 candidates and skipped niches: [docs/MODULES-REGISTRY.md](docs/MODULES-REGISTRY.md).

### Threat models (gate G0)

| File | Plugin | Status |
|---|---|---|
| [docs/threat-models/core.md](docs/threat-models/core.md) | `dextora` (core) | G0: approved by the owner on 2026-12-14 |
| [docs/threat-models/ua-b2b.md](docs/threat-models/ua-b2b.md) | `dextora-ua-b2b` | G0: approved by the owner on 2026-12-14 |

### Decisions, plan, questions

- [docs/decisions/](docs/decisions/) — ADR 0001–0013 (owner decisions of 2026-12-14; geo slugs: ADR 0010; user docs on the main site: ADR 0011; catalog wordpress.org query: ADR 0012; core API 1.0 contract details: ADR 0013)
- [docs/MODULES-REGISTRY.md](docs/MODULES-REGISTRY.md) — planned modules, candidates, skipped niches
- [docs/ROADMAP.md](docs/ROADMAP.md) — phases 0–10 and exit criteria (all security gates required)
- [docs/OPEN-QUESTIONS.md](docs/OPEN-QUESTIONS.md) — resolved by ADR 0009; owner actions left
- [docs/SOURCES.md](docs/SOURCES.md) — primary sources for all facts

## Security

See [docs/handbook/SECURITY.md](docs/handbook/SECURITY.md). A public disclosure policy (`SECURITY.md` in the repo root) comes with the first release; the security contact is an owner decision.

## License

GPL-2.0-or-later.
