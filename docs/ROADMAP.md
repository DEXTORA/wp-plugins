# Roadmap

Thirteen phases: phase 0 (design approval) and phases 1–12, one module each, in the order of [ADR 0015](decisions/0015-module-order-by-demand-and-competition.md) (demand and competition, owner 2026-12-15). It supersedes the order of ADR 0006 and ADR 0008. The owner can change the order with a new ADR. No dates and no effort estimates (owner rule).
The list of all modules, candidates and skipped niches is in [MODULES-REGISTRY.md](MODULES-REGISTRY.md).
A phase starts only when the exit criteria of the phase before it are met.

**Rule for every phase that ships code:** all security gates G0–G5 in [handbook/SECURITY.md](handbook/SECURITY.md) pass for every plugin of the phase. This rule is part of each exit list below as item 1.

## Phase 0 — Design approval

Deliverables:

- This documentation set approved by the owner (handbook, module specs, ADRs).
- Answers to the blocking items in [OPEN-QUESTIONS.md](OPEN-QUESTIONS.md) (names, slugs, wordpress.org account, support channel, security contact, privacy policy, review-team question on the core model).
- Figma page "WP Plugins · Admin" with the screens and components of [handbook/UI.md](handbook/UI.md) (design agent).
- G0 for the core and the B2B module: threat models approved.
- GitHub repo `DEXTORA/wp-plugins` created by the owner with rulesets, CODEOWNERS, secret scanning, push protection, private vulnerability reporting, environment `wordpress-org`.
- CI skeleton with all G1 checks.

Exit criteria:

1. G0 passes for core and B2B.
2. The owner approves the docs and the Figma screens.
3. The owner confirms plugin names and slugs.
4. The CI skeleton blocks a test pull request that breaks a rule of each G1 check.
5. The wordpress.org review team has answered the question on the core + module model, or the owner accepts the risk (handbook/ARCHITECTURE.md §2.3).

## Phase 1 — Core

Deliverables:

- `dextora` 1.0: admin shell, catalog, settings framework, secrets store, log and viewer, diagnostics and Site Health, onboarding wizard (with telemetry consent step), opt-in telemetry, PHP library, core API 1.0.
- readme.txt, assets, `.pot` file.

Exit criteria (numbers 2 and 3 moved to phase 2; the other numbers do not change, because other docs refer to them):

1. G1, G2, G3, G5 pass (G4 does not apply).
2. Moved to phase 2.
3. Moved to phase 2.
4. Telemetry tests pass (no request before consent or after opt-out). The privacy policy and the receiving endpoint exist before the telemetry feature ships; else the core ships with telemetry code disabled.
5. The core is approved and live on wordpress.org. The B2B module is submitted only after this.

## Phase 2 — B2B

Deliverables: `dextora-ua-b2b` 1.0 ([modules/ua-b2b.md](modules/ua-b2b.md)); readme.txt, assets, `.pot` file; user docs drafted (not published).

Exit criteria:

1. G1, G2, G3, G5 pass (G4 does not apply).
2. The B2B test plan passes on the CI matrix, classic and block checkout.
3. An accountant checks a sample invoice. Banking apps scan the QR code and fill the transfer correctly.
4. Plugin approved on wordpress.org.

## Phase 3 — WayForPay

Deliverables: `dextora-wayforpay` 1.0 ([modules/wayforpay.md](modules/wayforpay.md)); core API minor additions if needed.

Exit criteria:

1. G0 before code; G1, G2, G3, G5 pass; G4 passes before 1.0 (external review, PCI note, secrets).
2. Test plan passes against the WayForPay test environment, classic and block checkout, refunds, failed and duplicate callbacks.
3. One real payment and one real refund on a production merchant account succeed.
4. Plugin approved on wordpress.org.

## Phase 4 — Installments

Deliverables: `dextora-ua-installments` 1.0 with the providers that have confirmed API access ([modules/ua-installments.md](modules/ua-installments.md)).

Exit criteria:

1. G0 before code; G1, G2, G3, G5 pass; G4 passes before 1.0.
2. Each included provider has a merchant agreement and test credentials. A provider without access stays out of 1.0.
3. Test plan passes per provider in its test environment.
4. Plugin approved on wordpress.org.

## Phases 5–12

| Phase | Module | Spec | G4 applies |
|---|---|---|---|
| 5 | `dextora-ua-prro` | [modules/ua-prro.md](modules/ua-prro.md) | yes (fiscal receipts, cashier credentials) |
| 6 | `dextora-ua-iban-payments` | [modules/ua-iban-payments.md](modules/ua-iban-payments.md) | yes (order payment state, bank tokens) |
| 7 | `dextora-ua-delivery` | [modules/ua-delivery.md](modules/ua-delivery.md) | yes (carrier keys, personal data) |
| 8 | `dextora-ua-rozetka-feed` | Spec: to write | to decide in the spec (G0) |
| 9 | `dextora-assistant` | [modules/assistant.md](modules/assistant.md) | yes (SaaS connection, personal data) |
| 10 | `dextora-ua-crm-bridge` | [modules/ua-crm-bridge.md](modules/ua-crm-bridge.md) | yes (personal data to third parties, API keys) |
| 11 | `dextora-dilovod` | [modules/dilovod.md](modules/dilovod.md) | yes (writes stock and prices) |
| 12 | `dextora-ua-nbu-pricing` | [modules/ua-nbu-pricing.md](modules/ua-nbu-pricing.md) | no (public rate data, no secrets) |

Deliverables per phase: the module 1.0 as in its spec; core API minor additions if needed.

Exit criteria for each of the phases 5–12:

1. G0 before code; G1, G2, G3, G5 pass; G4 passes before 1.0 where the table says "yes".
2. Each external service in the module has a test account or a documented test method (OPEN-QUESTIONS.md D5–D15). A provider without access stays out of 1.0.
3. The test plan of the spec passes, classic and block checkout where the module touches checkout.
4. Plugin approved on wordpress.org.

Extra exit criteria for phase 7 (delivery):

- Scope: Nova Poshta in full with all functions free, Nova Global, Rozetka Delivery and Meest where access is confirmed (ADR 0015). The spec is updated for Nova Global before G0.
- The test plan passes per carrier (real-key test waybills deleted after tests, with owner approval).

Extra exit criteria for phase 9 (Assistant, a full rewrite, ADR 0005):

- G0 covers the SaaS and CRM partner boundaries.
- A versioned contract with the service exists. Contract tests pass against the service staging.
- The readme.txt "External services" section and the connect-screen disclosure are approved by the owner.

The B2B v1.x feature "EDRPOU autofill" ([modules/ua-b2b.md §16](modules/ua-b2b.md#16-v1x-edrpou-autofill-bring-your-own-key)) can ship in any phase after phase 2. It passes G1–G3 and G5 like any release.

## After each release

- Watch support threads on wordpress.org.
- Keep `Tested up to` and `WC tested up to` current (handbook/QUALITY.md §5).
- Run G5 weekly scans; handle advisories by SECURITY.md G5.
