# Modules registry

This file lists all DEXTORA modules: planned, candidates and skipped. Update it when a decision changes.
Gap verdicts come from two market studies made on 2026-12-14 with the wordpress.org plugin API. Source ids `[Sx]` point to [SOURCES.md](SOURCES.md). Plugin slugs on wordpress.org: `https://wordpress.org/plugins/<slug>/`.

Gap verdicts:

- **Nothing exists**: no plugin on wordpress.org, or only plugins with about 0 installs.
- **Only paid**: the function exists only in a paid version or a paid service.
- **Outdated**: plugins exist but are stale, untested on current WordPress, or without HPOS or block support.
- **Freemium**: a free plugin exists, but key functions are paid.
- **Strong free exists**: a maintained free plugin with users covers the need.

DEXTORA service pages (checked in the production sitemap on 2026-12-14):

| Short name | URL |
|---|---|
| Payments | https://dextora.agency/en/services/integrations/payment-integration/ |
| CRM | https://dextora.agency/en/services/integrations/crm-integration/ |
| ERP/accounting | https://dextora.agency/en/services/integrations/erp-accounting-integration/ |
| Online stores | https://dextora.agency/en/services/online-stores/ |
| Lead routing | https://dextora.agency/en/services/performance-marketing/lead-routing/ |

## 1. Planned

| Slug (ADR 0010) | Name | Market | Status | Phase | Gap verdict | API public? | Supports DEXTORA service |
|---|---|---|---|---|---|---|---|
| `dextora` | DEXTORA (core) | `*` | Spec | 1 | n/a (platform) | n/a | Online stores |
| `dextora-ua-b2b` | DEXTORA B2B for Ukraine | `ua` | Spec (v1.0); EDRPOU autofill in v1.x | 1 | Nothing exists for UA B2B fields, invoice and NBU QR [S110a] | NBU QR rules public [S20]; autofill APIs paid [S124] | ERP/accounting |
| `dextora-wayforpay` | DEXTORA Payments for WayForPay | `ua` | Spec | 2 | Outdated (official plugin GitHub-only, no HPOS or blocks) [S110a] | Yes [S40] | Payments |
| `dextora-ua-installments` | DEXTORA Installments for Ukraine | `ua` | Spec | 3 | Nothing established (all plugins about 0 installs) [S110a] | PrivatBank yes (Google Doc), monobank yes, A-Bank no [S51][S52][S55] | Payments |
| `dextora-ua-delivery` | DEXTORA Delivery for Ukraine | `ua` | Spec | 4 | Nova Poshta: strong free exists (owner keeps it for a full free set); Rozetka Delivery waybills: nothing exists; Meest: outdated [S110a] | NP yes, Rozetka yes, Meest partly [S111]–[S113] | Online stores |
| `dextora-assistant` | DEXTORA Assistant | `*` | Scope only | 5 | n/a (own SaaS; plugin free, service paid, ADR 0014) | Own contract | Online stores (Assistant page: owner confirms) |
| `dextora-ua-iban-payments` | DEXTORA IBAN Payments for Ukraine | `ua` | Spec | 6 | Only paid (auto-confirm) [S110b] | monobank personal API yes; PrivatBank Autoclient docs only as unofficial copy [S120][S121] | Payments |
| `dextora-ua-crm-bridge` | DEXTORA CRM Bridge for Ukraine | `ua` | Spec | 7 | Nothing exists (SalesDrive, LP-CRM, Binotel, Ringostat); KeyCRM plugins 0–10 installs [S110a][S110b] | See spec | CRM; Lead routing |
| `dextora-ua-prro` | DEXTORA PRRO for Ukraine | `ua` | Spec | 8 | Freemium (UKTZED codes paid in the leader) [S110a] | See spec | Payments; ERP/accounting |
| `dextora-dilovod` | DEXTORA Sync for Dilovod | `ua` | Spec | 9 | Only paid [S110b] | Yes [S123] | ERP/accounting |
| `dextora-ua-nbu-pricing` | DEXTORA NBU Pricing for Ukraine | `ua` | Spec | 10 | Nothing exists for WooCommerce prices [S110a] | Yes (NBU open API) [S122] | Online stores |

## 2. Candidates (wave 3, not scheduled)

| Slug (proposed, ADR 0010) | Name | Market | Status | Phase | Gap verdict | API public? | Supports DEXTORA service |
|---|---|---|---|---|---|---|---|
| `dextora-ua-esign` | E-signature (Dubidoc, Vchasno EDO) | `ua` | Candidate | — | Nothing exists | Vchasno: API with paid access; Dubidoc: docs and auth UNVERIFIED [S110b] | ERP/accounting |
| `dextora-kasta` | Kasta marketplace sync | `ua` | Candidate | — | Nothing exists | Hub API behind login, enabled by a manager (UNVERIFIED) [S110b] | Online stores |
| extension of `dextora-ua-delivery` | Delivery and SAT carriers | `ua` | Candidate | — | Nothing exists | Delivery: public PDF API; SAT: no public docs [S110b] | Online stores |
| extension of `dextora-ua-delivery` | Street-level address autocomplete (NP Address API, Ukrposhta classifier, Visicom option) | `ua` | Candidate | — | Nothing UA-specific at street level | NP yes; Ukrposhta PDF docs; Visicom key [S110b] | Online stores |
| `dextora-bas-exchange` | BAS / 1C exchange in Ukrainian (CommerceML) | `ua` | Candidate | — | Strong free exists, but only in Russian | CommerceML; BAS support UNVERIFIED [S110b] | ERP/accounting |
| `dextora-olx` | OLX.ua listings sync | `ua` | Candidate | — | Nothing exists for UA | Partner API, OAuth 2, per-merchant app [S110b] | Online stores |
| `dextora-ua-notify` | SMS / Viber / Telegram notifications (TurboSMS, AlphaSMS, SMSClub) | `ua` | Candidate | — | Outdated or only in bundles | TurboSMS yes; AlphaSMS UNVERIFIED; SMSClub token [S110b] | Online stores |
| `dextora-ua-feeds` | Marketplace feeds: Rozetka, Prom, Epicentr, Hotline, Price.ua, Allo | `ua` | Candidate | — | Freemium (Rozetka, Prom); outdated (Hotline); nothing (Epicentr, Price.ua, Allo) [S110a][S110b] | Hotline spec public; Allo spec not public [S110b] | Online stores |
| `dextora-monopay` | Plata by mono gateway | `ua` | Candidate | — | Freemium; official plugin outdated [S110a] | Yes [S54] | Payments |
| `dextora-flitt`, `dextora-portmone` | Flitt (ex Fondy), Portmone gateways | `ua` | Candidate | — | Flitt: weak official plugin; Portmone: nothing dedicated [S110a] | UNVERIFIED | Payments |

## 3. Skipped

| Niche | Reason |
|---|---|
| Ukrposhta | Strong free exists (morkva UA Shipping) [S110a]. |
| LiqPay | Strong free exists (morkva LiqPay) [S110a]. |
| Slug transliteration | Strong free exists (Cyr-To-Lat) [S110a]. |
| Loyalty, gift cards, one-click buy | Strong free global plugins exist (3,000–60,000 installs) [S110b]. |
| Google Merchant Center feeds | Strong free plugins exist (80,000–800,000 installs) [S110b]. |
| Job listings export (Work.ua, robota.ua, DOU) | No public posting API [S110b]. |
| State PRRO through the DPS fiscal server | High complexity and legal risk; the plugin would become PRRO software; Checkbox and Vchasno cover the need [S110b]. |
| Diia.Signature direct | Each merchant must onboard with the Diia team; no generic plugin is possible. Revisit through Dubidoc [S110b]. |
| M.E.Doc, Vchasno EDI | No public API found, or not a web-store use case [S110b]. |
| Autolux, Kidstaff, Kyivstar messaging | No public API found [S110b]. |
| YouControl as the default EDRPOU source | Too expensive for small shops; keep only as an optional adapter in B2B [S124]. |
| Nova Poshta Cargo, Nova Global | The NP API and existing plugins cover them [S110b]. |

## 4. Competition note

New freemium plugin families entered most UA niches in Q3–Q4 2026, mostly with 0–50 installs [S110a]. Our difference: fully free, public GitHub, tests, security gates, HPOS and blocks, one DEXTORA admin.

## 5. Other markets — candidates (research 2026-12-14)

Slugs and names follow [ADR 0010](decisions/0010-geo-markets-in-slugs-and-catalog.md). These rows are candidates, not plans. Development focus stays on Ukraine (owner, 2026-12-14). Full study with gap verdicts, APIs and sources: [research/bg-pl-eu-2026-12-14.md](research/bg-pl-eu-2026-12-14.md). Items marked "unverified" there need a check before a spec.

| Market | Rank | Slug (proposal) | Reason (one line) |
|---|---|---|---|
| BG | 1 | `dextora-bg-installments` | UniCredit Consumer Financing and BNP Paribas PF have no plugin |
| BG | 2 | `dextora-epaybg` | Provider-named payment module; weak free offer |
| BG | 3 | `dextora-borica` | Provider-named payment module; weak free offer |
| BG | 4 | `dextora-boxnow` | Official plugin has about 6k installs and a 48 % rating |
| BG | 5 | `dextora-bg-accounting-export` | Plus Minus and Ajur export |
| PL | 1 | `dextora-pl-ksef` | KSeF e-invoicing mandatory 2026-02-01 (large) and 2026-04-01 (all others) |
| PL | 2 | `dextora-pl-nip-lookup` | GUS REGON and VAT whitelist lookup |
| PL | 3 | `dextora-przelewy24` | Official plugin not in the wordpress.org directory |
| PL | 4 | `dextora-pl-invoicing-bridge` | wFirma, Fakturownia, inFakt (inFakt plugin closed 2026-08-03) |
| PL | 5 | `dextora-tpay` | Official plugin not in the wordpress.org directory |
| EU | 1 | `dextora-eu-import-duty` | EUR 3 per-item duty on low-value imports 2026-07-01 – 2028-07-01; affects non-EU sellers such as UA shops |
| EU | 2 | `dextora-eu-gpsr` | GPSR product safety information |
| EU | 3 | `dextora-eu-accessibility` | European Accessibility Act checks for shops |
| EU | 4 | `dextora-eu-vat-id` | VIES validation as a shared library for B2B modules |
| EU | 5 | `dextora-eu-einvoice` | Lowest priority: a free 300k-install plugin already covers formats |

Skip (strong free plugins or niche closed): BG — Econt, Speedy, Sameday, invoices, NRA audit file, BGN/EUR dual display (ended 2026-08-08), myPOS, TBI. PL — InPost, PayU, imoje, DHL, Allegro, Ceneo, Subiekt, Optima. EU — withdrawal button, Omnibus, OSS, cookie consent, geo-blocking, Peppol sending.

Risk: new free BG all-in-one plugins and the free PL plugin "Polski" have public GitHub repos, so "free" alone does not make a module stand out there.

UA market studies: [research/ua-wave1-2026-12-14.md](research/ua-wave1-2026-12-14.md), [research/ua-wave2-2026-12-14.md](research/ua-wave2-2026-12-14.md).

Default UI languages for a new market: MODULE-API.md §4.1.
