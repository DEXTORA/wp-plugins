# 0008. Wave-2 modules

- Status: Accepted (slugs and names amended by [ADR 0010](0010-geo-markets-in-slugs-and-catalog.md); phase order superseded by [ADR 0015](0015-module-order-by-demand-and-competition.md))
- Date: 2026-12-14
- Decided by: owner

## Context

Two market studies of Ukrainian WooCommerce plugins (2026-12-14) compared demand, the free offer on wordpress.org and API access. They found these gaps:

- Automatic confirmation of IBAN payments from the bank statement exists only as paid add-ons.
- SalesDrive and LP-CRM have no plugin. KeyCRM plugins have 0–10 installs. Binotel and Ringostat have no plugin.
- The PRRO leader keeps UKTZED codes and key fiscal fields in a paid version.
- Dilovod has a public API but no wordpress.org plugin.
- No plugin stores prices in USD or EUR and sells in UAH at the NBU rate plus a margin.
- No plugin fills company data from the EDRPOU code.

Sources: see [../MODULES-REGISTRY.md](../MODULES-REGISTRY.md) and the module specs.

## Decision

Add five modules after the current phases 0–5. The owner can change the order:

| Phase | Module | Spec |
|---|---|---|
| 6 | `dextora-iban-payments` | [../modules/ua-iban-payments.md](../modules/ua-iban-payments.md) |
| 7 | `dextora-crm-bridge` | [../modules/ua-crm-bridge.md](../modules/ua-crm-bridge.md) |
| 8 | `dextora-prro` | [../modules/ua-prro.md](../modules/ua-prro.md) |
| 9 | `dextora-dilovod` | [../modules/dilovod.md](../modules/dilovod.md) |
| 10 | `dextora-nbu-pricing` | [../modules/ua-nbu-pricing.md](../modules/ua-nbu-pricing.md) |

The EDRPOU autofill goes into the B2B module as a v1.x feature (after 1.0). It uses a "bring your own key" adapter.

Wave-3 candidates and skipped niches are listed in [../MODULES-REGISTRY.md](../MODULES-REGISTRY.md).

## Consequences

- Each new module follows [../handbook/NEW-MODULE.md](../handbook/NEW-MODULE.md) and passes gates G0–G5.
- `iban-payments` and `prro` handle money state and fiscal data, so G4 applies to them.
- Only one wordpress.org submission can be in review at a time. The phase order is also the submission order.
- No dates or effort estimates are part of this decision.
