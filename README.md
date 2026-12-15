# DEXTORA WordPress plugins

DEXTORA plugins are free, GPL-licensed WooCommerce plugins for the tasks of Ukrainian online stores: B2B checkout with EDRPOU and RNOKPP fields and NBU QR invoices, local payments, installments, delivery, fiscal receipts and CRM sync. One core plugin (`dextora`) gives the shared settings, encrypted secrets, event log, diagnostics and module catalog. Each function is a separate module plugin that requires the core. All functions are free: no Pro version, no locked features. Updates come only from wordpress.org. The plugins are made by [DEXTORA](https://dextora.agency/en/).

- Plugin pages and user docs: https://dextora.agency/en/plugins/ (Ukrainian: https://dextora.agency/uk/plugins/)
- Status: core backend in development; no plugin is on wordpress.org yet.

## Plugins

Status values: **In development** = code in this repo, not released; **Spec** = specification approved, no code yet; **Planned** = module decided, no spec yet. Phase = build and submission order ([ADR 0015](docs/decisions/0015-module-order-by-demand-and-competition.md)).

| Plugin | Slug | What it does | Phase | Status |
|---|---|---|---|---|
| DEXTORA for WooCommerce | `dextora` | Core: module catalog, settings framework, encrypted secrets, event log, diagnostics, onboarding, opt-in telemetry, shared PHP library | 1 | 0.1.0 release candidate (admin UI, core API 1.0) |
| DEXTORA B2B Invoices for WooCommerce | `dextora-ua-b2b` | EDRPOU / RNOKPP fields with checksums, company name, +380 phone check, invoice PDF with the NBU payment QR code | 2 | Spec (threat model approved, user docs draft) |
| DEXTORA WayForPay for WooCommerce | `dextora-wayforpay` | WayForPay gateway: hosted payment page, signed callbacks, refunds, status checks, HPOS, block checkout | 3 | In development (0.1.0 test release, threat model approved) |
| DEXTORA Installments for Ukraine | `dextora-ua-installments` | PrivatBank "Оплата частинами", monobank "Покупка частинами", A-Bank (when the API is available) | 4 | Spec |
| DEXTORA PRRO for Ukraine | `dextora-ua-prro` | Fiscal receipts through Checkbox and Vchasno.Kasa; UKTZED and tax codes free | 5 | Spec |
| DEXTORA IBAN Payments for Ukraine | `dextora-ua-iban-payments` | Bank transfer by invoice and NBU QR; automatic order confirmation from the monobank or PrivatBank statement | 6 | Spec |
| DEXTORA Delivery for Ukraine | `dextora-ua-delivery` | Nova Poshta (all functions free), Nova Global, Rozetka Delivery, Meest: points, waybills, bulk, labels, prices, tracking, statuses | 7 | Spec |
| DEXTORA Rozetka Feed for Ukraine (name to confirm) | `dextora-ua-rozetka-feed` | Product feed for Rozetka Marketplace (other marketplaces later) | 8 | Planned (spec to write) |
| DEXTORA Assistant | `dextora-assistant` | Connector to the DEXTORA Assistant SaaS: chat widget, secure connect, catalog sync for CRM | 9 | Spec |
| DEXTORA CRM Bridge for Ukraine | `dextora-ua-crm-bridge` | Orders and leads to KeyCRM, SalesDrive, LP-CRM; website forms to Binotel and Ringostat | 10 | Spec |
| DEXTORA Sync for Dilovod | `dextora-dilovod` | Products, stock, prices and orders with Dilovod | 11 | Spec |
| DEXTORA NBU Pricing for Ukraine | `dextora-ua-nbu-pricing` | Prices in USD/EUR, sale in UAH at the NBU rate + margin | 12 | Spec |

Slugs and names follow [ADR 0010](docs/decisions/0010-geo-markets-in-slugs-and-catalog.md): `dextora-<cc>-<function>` and "DEXTORA <Function> for <Country>" for country-specific modules; provider-named and market-agnostic plugins have no market code. The core catalog shows the modules of the store country first.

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
| [docs/handbook/DISCOVERY.md](docs/handbook/DISCOVERY.md) | readme.txt rules for wordpress.org search, Ukrainian readme translation, GitHub, support SLA, AI assistants, what not to do |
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
| [docs/user/woocommerce/dextora-ua-b2b/](docs/user/woocommerce/dextora-ua-b2b/) | B2B Invoices for WooCommerce: starter pages (draft) |
| [docs/user/woocommerce/dextora-wayforpay/](docs/user/woocommerce/dextora-wayforpay/) | WayForPay for WooCommerce: pages for the 0.1.0 test release |
| [docs/user/woocommerce/dextora-ua-installments/](docs/user/woocommerce/dextora-ua-installments/) | Installments for WooCommerce: planned module card, pages draft |
| [docs/user/woocommerce/dextora-ua-iban-payments/](docs/user/woocommerce/dextora-ua-iban-payments/) | IBAN Payments for WooCommerce: planned module card, pages draft |
| [docs/user/woocommerce/dextora-ua-prro/](docs/user/woocommerce/dextora-ua-prro/) | PRRO for WooCommerce: planned module card, pages draft |
| [docs/user/woocommerce/dextora-ua-delivery/](docs/user/woocommerce/dextora-ua-delivery/) | Delivery for WooCommerce: planned module card, pages draft |
| [docs/user/woocommerce/dextora-ua-rozetka-feed/](docs/user/woocommerce/dextora-ua-rozetka-feed/) | Rozetka Feed for Ukraine (working name): planned module card, pages draft |
| [docs/user/woocommerce/dextora-assistant/](docs/user/woocommerce/dextora-assistant/) | Assistant for WooCommerce: planned module card, pages draft |
| [docs/user/woocommerce/dextora-dilovod/](docs/user/woocommerce/dextora-dilovod/) | Dilovod for WooCommerce: planned module card, pages draft |
| [docs/user/woocommerce/dextora-ua-nbu-pricing/](docs/user/woocommerce/dextora-ua-nbu-pricing/) | NBU Pricing for WooCommerce: planned module card, pages draft |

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

- [docs/decisions/](docs/decisions/) — ADR 0001–0015 (owner decisions of 2026-12-14; geo slugs: ADR 0010; user docs on the main site: ADR 0011; catalog wordpress.org query: ADR 0012; core API 1.0 contract details: ADR 0013; Assistant paid service: ADR 0014; module order by demand and competition: ADR 0015)
- [docs/MODULES-REGISTRY.md](docs/MODULES-REGISTRY.md) — planned modules, candidates, skipped niches
- [docs/ROADMAP.md](docs/ROADMAP.md) — phases 0–12 (module order of ADR 0015) and exit criteria (all security gates required)
- [docs/OPEN-QUESTIONS.md](docs/OPEN-QUESTIONS.md) — resolved by ADR 0009; owner actions left
- [docs/SOURCES.md](docs/SOURCES.md) — primary sources for all facts
- [docs/research/](docs/research/) — market and discovery research (wordpress.org search, AI assistants: [ai-and-directory-discovery-2026-12-14.md](docs/research/ai-and-directory-discovery-2026-12-14.md); UA competitors: [ua-competitors-2026-12-15.md](docs/research/ua-competitors-2026-12-15.md); UA search demand: [ua-keyword-demand-2026-12-15.md](docs/research/ua-keyword-demand-2026-12-15.md))
- [docs/modules/readme-drafts/](docs/modules/readme-drafts/) and [docs/i18n/readme-uk/](docs/i18n/readme-uk/) — readme drafts of planned modules and Ukrainian readme texts for translate.wordpress.org

## Security

Do not report a vulnerability in a public issue. Use GitHub private vulnerability reporting ("Security" tab → "Report a vulnerability") or write to security@dextora.agency. Policy and fix targets: [SECURITY.md](SECURITY.md). Security process (gates G0–G5): [docs/handbook/SECURITY.md](docs/handbook/SECURITY.md).

## Contributing

1. Open an issue first. Describe the problem or the change.
2. Read the rules: [ARCHITECTURE.md](docs/handbook/ARCHITECTURE.md), [MODULE-API.md](docs/handbook/MODULE-API.md), [SECURITY.md](docs/handbook/SECURITY.md) §9, [DOCS-STYLE.md](docs/handbook/DOCS-STYLE.md).
3. Make a branch and send a pull request to `main`. Direct pushes to `main` are not allowed.
4. Make sure that all CI checks pass ([CI.md](docs/handbook/CI.md)).
5. Update the user docs in `docs/user/` in the same pull request for every user-visible change.
6. For a new module, follow [NEW-MODULE.md](docs/handbook/NEW-MODULE.md).

Write code comments, commit messages and internal docs in English. By contributing, you agree to license your work under GPL-2.0-or-later.

## License

GPL-2.0-or-later.
