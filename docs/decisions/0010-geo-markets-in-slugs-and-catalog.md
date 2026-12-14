# 0010. Geo markets in slugs and catalog

- Status: Accepted
- Date: 2026-12-14
- Decided by: owner
- Supersedes: [ADR 0009](0009-owner-defaults-for-open-questions.md) row A1 for slugs and display names

## Context

The plugin family will serve more markets than Ukraine (for example Bulgaria, Poland and EU-wide functions). Most planned modules are country-specific (Ukrainian tax codes, banks, carriers, PRRO). Slugs on wordpress.org are permanent after approval [S5], so the market must be in the slug from the start.

## Decision

### Slugs

| Kind | Slug rule | Examples |
|---|---|---|
| Market-agnostic | `dextora` or `dextora-<product>`; no market code | `dextora` (core), `dextora-assistant` |
| Provider-named | `dextora-<provider>`; no market code (the provider defines the market) | `dextora-wayforpay`, `dextora-dilovod` |
| Country-specific function | `dextora-<cc>-<function>`; `<cc>` = ISO 3166-1 alpha-2 in lower case; `eu` for EU-wide | `dextora-ua-b2b`, `dextora-ua-delivery`, `dextora-ua-installments`, `dextora-ua-prro`, `dextora-ua-iban-payments`, `dextora-ua-crm-bridge`, `dextora-ua-nbu-pricing` |

Examples only, not plans: `dextora-pl-delivery`, `dextora-bg-delivery`, `dextora-eu-vat`, `dextora-de-einvoice`.

All new slugs returned "Plugin not found" in the plugin info API on 2026-12-14 [S2].

### Display names

One pattern, which keeps DEXTORA as the first term (guideline 17 [S1]; FAQ naming rule [S5]):

| Kind | Pattern | Examples |
|---|---|---|
| Market-agnostic | `DEXTORA` or `DEXTORA <Product>` | DEXTORA; DEXTORA Assistant |
| Provider-named | `DEXTORA <Function> for <Provider>` | DEXTORA Payments for WayForPay; DEXTORA Sync for Dilovod |
| Country-specific | `DEXTORA <Function> for <Country>` (English country name; EU-wide: `for the EU`) | DEXTORA B2B for Ukraine; DEXTORA Delivery for Ukraine; DEXTORA Installments for Ukraine; DEXTORA PRRO for Ukraine; DEXTORA IBAN Payments for Ukraine; DEXTORA CRM Bridge for Ukraine; DEXTORA NBU Pricing for Ukraine |

Provider and carrier names (Nova Poshta, PrivatBank, Checkbox, …) go into the short description and tags, not into the name, unless the module is provider-named.

### Other rules

- Module id = slug without the `dextora-` prefix (`ua-b2b`). In option names, table names, hook names and PHP identifiers, write the id with underscores (`dextora_ua_b2b_settings`).
- Text domain = slug.
- Every manifest declares `markets` (MODULE-API.md §4).
- The core catalog and the onboarding wizard show the modules of the store country first (ARCHITECTURE.md §7, UI.md §3).

## Consequences

- All docs and spec file names use the new slugs (`docs/modules/ua-*.md`).
- Order meta keys keep their short internal prefixes (`_dextora_b2b_*`, `_dextora_dlv_*`, …); they are not public names.
- A new market needs a market study before any module (MODULES-REGISTRY.md §5).

## Sources

S1, S2, S5 in [../SOURCES.md](../SOURCES.md).
