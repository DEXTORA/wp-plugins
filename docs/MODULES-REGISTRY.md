# Modules registry

This file lists all DEXTORA modules: planned, candidates and skipped. Update it when a decision changes.
Gap verdicts come from two market studies made on 2026-12-14 with the wordpress.org plugin API, updated by the competitor study of 2026-12-15 ([research/ua-competitors-2026-12-15.md](research/ua-competitors-2026-12-15.md)). The order of §1 is set by [ADR 0015](decisions/0015-module-order-by-demand-and-competition.md) (demand and competition). Source ids `[Sx]` point to [SOURCES.md](SOURCES.md). Plugin slugs on wordpress.org: `https://wordpress.org/plugins/<slug>/`.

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
| `dextora-ua-b2b` | DEXTORA B2B for Ukraine | `ua` | Spec (v1.0); EDRPOU autofill in v1.x | 2 | Nothing exists for a UA invoice with EDRPOU fields; NBU QR alone in two new freemium gateways with 0 installs [S149] | NBU QR rules public [S20]; autofill APIs paid [S124] | ERP/accounting |
| `dextora-wayforpay` | DEXTORA WayForPay for WooCommerce | `ua` | In development (0.1.0) | 3 | Weak free (best: 30 installs); official plugin outdated, GitHub only, no HPOS or blocks [S149][S158] | Yes [S40] | Payments |
| `dextora-ua-installments` | DEXTORA Installments for Ukraine | `ua` | Spec | 4 | Weak free: CatCode has all 3 banks with HPOS and blocks, but 0 installs; paid 990 UAH/yr [S149][S151] | PrivatBank yes (Google Doc), monobank yes, A-Bank no [S51][S52][S55] | Payments |
| `dextora-ua-prro` | DEXTORA PRRO for Ukraine | `ua` | Spec | 5 | Freemium leader (morkva Checkbox, 400 installs, UKTZED codes paid, recommended by Checkbox); a free multi-provider plugin with UKTZED exists, 0 installs [S149][S150][S160] | See spec | Payments; ERP/accounting |
| `dextora-ua-iban-payments` | DEXTORA IBAN Payments for Ukraine | `ua` | Spec | 6 | Only paid (auto-confirm) [S149][S151] | monobank personal API yes; PrivatBank Autoclient docs only as unofficial copy [S120][S121] | Payments |
| `dextora-ua-delivery` | DEXTORA Delivery for Ukraine | `ua` | Spec (scope update: Nova Global, ADR 0015) | 7 | Nova Poshta: strong free base exists, but key functions are paid in the leader (morkva: COD labels, auto labels, price by weight, label email) → free full set. Rozetka Delivery: only paid / SaaS (SmartyParcel 7,000 installs, no Checkout block). Meest: outdated (official, last update 2026-01-23) [S149][S150] | NP yes, Rozetka yes, Meest partly [S111]–[S113] | Online stores |
| `dextora-ua-rozetka-feed` | DEXTORA Rozetka Feed for Ukraine (name to confirm) | `ua` | Planned (Spec: to write) | 8 | Freemium (morkva UA Marketplaces, 100 installs; sale price, hourly update, per-product category paid) [S149][S150] | Rozetka feed requirements: to check in the spec | Online stores |
| `dextora-assistant` | DEXTORA Assistant | `*` | Scope only | 9 | n/a (own SaaS; plugin free, service paid, ADR 0014). Strong free chat plugins exist globally; nothing UA-specific [S149] | Own contract | Online stores (Assistant page: owner confirms) |
| `dextora-ua-crm-bridge` | DEXTORA CRM Bridge for Ukraine | `ua` | Spec | 10 | SalesDrive, KeyCRM: official free plugins outside wordpress.org, paid plugins from two vendors. LP-CRM, Binotel, Ringostat: nothing exists, low search demand [S149][S156][S159] | See spec | CRM; Lead routing |
| `dextora-dilovod` | DEXTORA Sync for Dilovod | `ua` | Spec | 11 | Only paid (one vendor) [S150] | Yes [S123] | ERP/accounting |
| `dextora-ua-nbu-pricing` | DEXTORA NBU Pricing for Ukraine | `ua` | Spec | 12 | Nothing UA-specific; strong generic free switchers without an NBU source [S149] | Yes (NBU open API) [S122] | Online stores |

## 2. Candidates (wave 3, not scheduled)

| Slug (proposed, ADR 0010) | Name | Market | Status | Phase | Gap verdict | API public? | Supports DEXTORA service |
|---|---|---|---|---|---|---|---|
| `dextora-ua-esign` | E-signature (Dubidoc, Vchasno EDO) | `ua` | Candidate | — | Nothing exists | Vchasno: API with paid access; Dubidoc: docs and auth UNVERIFIED [S110b] | ERP/accounting |
| `dextora-kasta` | Kasta marketplace sync | `ua` | Candidate | — | Only paid (CatCode Market Feeds Pro) [S151] | Hub API behind login, enabled by a manager (UNVERIFIED) [S110b] | Online stores |
| extension of `dextora-ua-delivery` | Delivery and SAT carriers | `ua` | Candidate | — | Nothing exists | Delivery: public PDF API; SAT: no public docs [S110b] | Online stores |
| extension of `dextora-ua-delivery` | Street-level address autocomplete (NP Address API, Ukrposhta classifier, Visicom option) | `ua` | Candidate | — | Nothing UA-specific at street level | NP yes; Ukrposhta PDF docs; Visicom key [S110b] | Online stores |
| `dextora-bas-exchange` | BAS / 1C exchange in Ukrainian (CommerceML) | `ua` | Candidate | — | Strong free exists, but only in Russian | CommerceML; BAS support UNVERIFIED [S110b] | ERP/accounting |
| `dextora-olx` | OLX.ua listings sync | `ua` | Candidate | — | Only paid (WP Desk $79/yr, CatCode); weak free (Tidelist, 0 installs) [S149][S151][S153] | Partner API, OAuth 2, per-merchant app [S110b] | Online stores |
| `dextora-ua-notify` | SMS / Viber / Telegram notifications (TurboSMS, AlphaSMS, SMSClub) | `ua` | Candidate | — | Outdated or only in bundles | TurboSMS yes; AlphaSMS UNVERIFIED; SMSClub token [S110b] | Online stores |
| `dextora-ua-feeds` | Marketplace feeds: Prom, Epicentr, Hotline, Price.ua, Allo (Rozetka moved to `dextora-ua-rozetka-feed`, ADR 0015) | `ua` | Candidate | — | Freemium (Prom); weak free or paid (Epicentr, Hotline, Price.ua); nothing (Allo) [S149][S151] | Hotline spec public; Allo spec not public [S110b] | Online stores |
| `dextora-monopay` | Plata by mono gateway | `ua` | Candidate | — | Freemium; official plugin outdated [S110a] | Yes [S54] | Payments |
| `dextora-flitt`, `dextora-portmone` | Flitt (ex Fondy), Portmone gateways | `ua` | Candidate | — | Flitt: weak free (official, 200 installs); Portmone: official current module outside wordpress.org (GitHub) [S149][S158] | UNVERIFIED | Payments |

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
| Nova Poshta Cargo | The NP API and existing plugins cover it [S110b]. Nova Global moved into `dextora-ua-delivery` (ADR 0015). |
| General SEO / GEO plugin (llms.txt, AI crawler rules) | Strong free exists: Yoast SEO, Rank Math and AIOSEO give llms.txt and AI crawler rules for free [S165]–[S167] (ADR 0015). |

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
