# 0015. Module order by demand and competition (Ukraine)

- Status: Accepted
- Date: 2026-12-15
- Decided by: owner
- Supersedes: [ADR 0006](0006-module-order.md); the phase order of [ADR 0008](0008-wave-2-modules.md)

## Context

ADR 0006 and ADR 0008 set the module order from the market studies of 2026-12-14. Two new studies give numbers for each module:

- Search demand in Ukraine from Google Keyword Planner, ranges only ([research/ua-keyword-demand-2026-12-15.md](../research/ua-keyword-demand-2026-12-15.md)) [S172].
- Competitors on wordpress.org, paid vendors and official service plugins, with a competition score from 1 (no real competitor) to 5 (strong free plugin with many users) ([research/ua-competitors-2026-12-15.md](../research/ua-competitors-2026-12-15.md)) [S149]–[S171].

wordpress.org allows one submission in review at a time per account [S5]. The order is also the submission order.

## Data

"Plugin" = plugin-intent queries ("<service> woocommerce", "<service> api"). "Service" = demand for the service or brand. "—" = no data or not measured.

| Order | Module | Demand: plugin / service | Best competitor | Gap type | Score |
|---|---|---|---|---|---|
| 1 | `dextora` (core) | n/a | n/a (platform) | n/a | n/a |
| 2 | `dextora-ua-b2b` | 10–100 / 100–1K (рахунок на оплату) | morkva IBAN Gateway: NBU QR only, 0 installs | Nothing exists (UA invoice + EDRPOU); weak free (NBU QR) | 2 |
| 3 | `dextora-wayforpay` | 10–100 / 10K–100K (wayforpay) | CatCode WayForPay, 30 installs; official plugin GitHub only, no HPOS or blocks | Weak free; official outdated | 2 |
| 4 | `dextora-ua-installments` | 10–100 / 10K–100K (частинами) | CatCode Instalments, 0 installs, all 3 banks | Weak free; paid exists | 2 |
| 5 | `dextora-ua-prro` | 10–100 / 1K–10K (прро, вебчек) | morkva Checkbox, 400 installs, UKTZED codes paid | Freemium leader; weak free multi-provider | 3 |
| 6 | `dextora-ua-iban-payments` | 100–1K (monobank api) / — | CatCode IBAN Smart Invoice Pro (auto-confirm paid) | Only paid | 2 |
| 7 | `dextora-ua-delivery` | 10–100 / 100–1K (nova poshta api) | Nova Poshta: morkva UA Shipping, 1,000 installs (COD labels, auto labels, price by weight, label email in Pro). Rozetka Delivery: SmartyParcel, 7,000 installs, paid SaaS, no Checkout block. Meest: official plugin, 100 installs, last update 2026-01-23 | Nova Poshta: strong free base, key functions paid; Rozetka Delivery: only paid / SaaS; Meest: outdated | 4 / 3 / 2 |
| 8 | `dextora-ua-rozetka-feed` (new) | — / 1K–10K (розетка маркетплейс) | morkva UA Marketplaces, 100 installs (sale price, hourly update, per-product Rozetka category in Pro) | Freemium | 3 |
| 9 | `dextora-assistant` | 10–100 / — | AI Engine, 90,000 installs (global) | Strong free (global); nothing UA-specific | 4 |
| 10 | `dextora-ua-crm-bridge` | 10–100 / 1K–10K (keycrm) | SalesDrive and KeyCRM official free plugins outside wordpress.org; paid morkva and CatCode | Official free off-directory (SalesDrive, KeyCRM); nothing exists (LP-CRM, Binotel, Ringostat) | 3 / 1 |
| 11 | `dextora-dilovod` | 10–100 (dilovod api) / — | morkva Dilovod Integration, paid | Only paid | 2 |
| 12 | `dextora-ua-nbu-pricing` | — / — | FOX Currency Switcher, 50,000 installs (generic, NBU source not stated) | Nothing UA-specific; strong generic free | 3 |
| — | General SEO / GEO plugin (not planned) | 100–1K (yoast seo, llms txt) / — | Yoast SEO 10,000,000; Rank Math 4,000,000; AIOSEO 2,000,000 | Strong free (llms.txt, AI crawler rules) | 4 |

## Decision

1. Build and submit the modules in this order. The roadmap phase number is the order number:

   | Phase | Module |
   |---|---|
   | 1 | `dextora` (core) |
   | 2 | `dextora-ua-b2b` |
   | 3 | `dextora-wayforpay` |
   | 4 | `dextora-ua-installments` |
   | 5 | `dextora-ua-prro` |
   | 6 | `dextora-ua-iban-payments` |
   | 7 | `dextora-ua-delivery` |
   | 8 | `dextora-ua-rozetka-feed` (new) |
   | 9 | `dextora-assistant` |
   | 10 | `dextora-ua-crm-bridge` |
   | 11 | `dextora-dilovod` |
   | 12 | `dextora-ua-nbu-pricing` |

2. `dextora-ua-delivery` scope (owner correction, 2026-12-15):
   - Nova Poshta in full, with all functions free. The leader (morkva UA Shipping) keeps COD labels, automatic labels, price by weight and label email in its paid Pro version [S149][S150]. A free and complete Nova Poshta module is still useful.
   - Nova Global (Nova Poshta international).
   - Rozetka Delivery and Meest: the main gap (paid SaaS or outdated plugins).
   - Nova Poshta Cargo stays out of scope.
3. New module `dextora-ua-rozetka-feed` ("DEXTORA Rozetka Feed for Ukraine", name to confirm with the spec): product feed for Rozetka Marketplace. Rozetka first; other marketplaces later. It takes the Rozetka part of the candidate "Marketplace feeds" (MODULES-REGISTRY.md §2). The slug returned "Plugin not found" in the plugin info API on 2026-12-15 [S2].
4. `dextora-ua-crm-bridge` keeps its scope. SalesDrive and KeyCRM have official free plugins outside wordpress.org [S156][S159]. LP-CRM, Binotel and Ringostat have no plugin, but search demand is low (no data, binotel wordpress 10–100).
5. No general SEO / GEO plugin. Yoast SEO, Rank Math and AIOSEO give llms.txt and AI crawler rules for free [S165]–[S167].

## Consequences

- Phases 0–12 in [ROADMAP.md](../ROADMAP.md). Phase 0 (design approval) does not change.
- The core and the B2B module are now two phases. The core must be live on wordpress.org before the B2B module is submitted (dependency rule [S3]).
- PRRO and IBAN payments move before delivery. The Assistant moves after delivery and the Rozetka feed.
- The "Roadmap phase" line of each module spec changes to the new number. Other spec content does not change in this ADR. The delivery spec needs an update for Nova Global and the full free Nova Poshta set before G0 of phase 7.
- `dextora-ua-rozetka-feed` needs a module spec and a threat model (G0) before code.
- The owner can change the order again with a new ADR.
- No dates or effort estimates are part of this decision (ROADMAP.md).

## Sources

S2, S3, S5, S149–S172 in [../SOURCES.md](../SOURCES.md). Studies: [ua-keyword-demand-2026-12-15.md](../research/ua-keyword-demand-2026-12-15.md), [ua-competitors-2026-12-15.md](../research/ua-competitors-2026-12-15.md).
