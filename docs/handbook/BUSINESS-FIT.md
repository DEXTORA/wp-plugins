# Business fit: plugins and DEXTORA services

Owner decision 2026-12-14. The plugins complement DEXTORA services. They never replace them.

## 1. Principle

- A plugin solves the standard 80 % of a task for free, in full, with no locked feature (guideline 5 [S1], ADR 0002).
- DEXTORA services cover the rest: custom setup, integration with the client's CRM, ERP or BAS, custom checkout, migrations, support with an SLA, audits, and the end-to-end flow order → payment → receipt → waybill → CRM → AI.

## 2. Every module spec must answer

1. Which DEXTORA service does this module support?
2. Where does the module link to it (page URL on dextora.agency)?

The module spec template has the field "Supports DEXTORA service: <page URL>" ([templates/module-spec.md](templates/module-spec.md)).

| Module | Supports service (URLs checked in the production sitemap on 2026-12-14) |
|---|---|
| Core | Online stores: https://dextora.agency/en/services/online-stores/ |
| B2B | ERP and accounting integration: https://dextora.agency/en/services/integrations/erp-accounting-integration/ |
| WayForPay, Installments, IBAN payments | Payment integration: https://dextora.agency/en/services/integrations/payment-integration/ |
| PRRO | Payment integration: https://dextora.agency/en/services/integrations/payment-integration/; ERP and accounting integration: https://dextora.agency/en/services/integrations/erp-accounting-integration/ |
| Delivery, Rozetka feed, NBU pricing | Online stores: https://dextora.agency/en/services/online-stores/ |
| CRM bridge | CRM integration: https://dextora.agency/en/services/integrations/crm-integration/; lead routing: https://dextora.agency/en/services/performance-marketing/lead-routing/ |
| Dilovod | ERP and accounting integration: https://dextora.agency/en/services/integrations/erp-accounting-integration/ |
| Assistant | Assistant page: owner confirms (none in the sitemap) |

The full list is in [../MODULES-REGISTRY.md](../MODULES-REGISTRY.md).

## 3. Allowed

| Item | Rule |
|---|---|
| Hooks and filters | Documented public hooks so that DEXTORA (or anyone) can extend the module in client projects. |
| "Need setup or custom work?" block | One calm block in the module settings screen. It links to the matching service page on dextora.agency with UTM tags: `utm_source=wp-plugin&utm_medium=<module id>&utm_campaign=settings`. No tracking pixel; the link is a plain link (guideline 11 forbids ad referral tracking, own-site links are encouraged [S1]). |
| Plugin row meta link | "Docs" and "Need custom work? DEXTORA" on the Plugins screen. |
| User docs on dextora.agency | Linked from readme.txt and the module screen. |
| Copy diagnostics report | Manual button; the admin pastes the report into an e-mail or form. No auto-send. |

## 4. Not allowed

- Feature locks, "Pro" teasers, limits that push to paid services (guideline 5 [S1]).
- Admin-wide notices or ads; notices outside DEXTORA screens and the Plugins screen (guideline 11 [S1]).
- Telemetry without consent ([TELEMETRY.md](TELEMETRY.md)).
- Front-end credits by default (guideline 10 [S1]).
- Referral or affiliate tracking in links.

## 5. Check in review

The pull request template has a checkbox: "Business-fit rules followed (BUSINESS-FIT.md §3–§4)". The wordpress.org submission checklist ([QUALITY.md §6](QUALITY.md#6-wordpressorg-submission-checklist)) repeats the guideline checks.
