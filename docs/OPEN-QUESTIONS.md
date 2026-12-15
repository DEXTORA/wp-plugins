# Open questions for the owner

> **Resolved 2026-12-14:** the owner approved the docs and chose the recommended option for every item. See [decisions/0009](decisions/0009-owner-defaults-for-open-questions.md). Open now: owner actions only (security mailbox, message to the review team, provider test accounts).

Each item needs an owner decision. "Blocks" says which phase cannot finish without it (phase numbers of ADR 0015). Module-specific questions are also in each module spec §14.

## A. Names, accounts, channels

| # | Question | Options / notes | Blocks |
|---|---|---|---|
| A1 | Plugin display names and slugs | Proposed: DEXTORA (`dextora`, fallback `dextora-core`), DEXTORA B2B for Ukraine (`dextora-ua-b2b`), DEXTORA Payments for WayForPay (`dextora-wayforpay`), DEXTORA Installments for Ukraine (`dextora-ua-installments`), DEXTORA Delivery for Ukraine (`dextora-ua-delivery`), DEXTORA Assistant (`dextora-assistant`). Names must not start with a third-party mark (ARCHITECTURE.md §2.1). Slugs are permanent after approval. **Decided:** ADR 0009, then ADR 0010 (geo slugs `dextora-ua-*` and the name pattern "DEXTORA <Function> for <Country/Provider>"). | 0 |
| A2 | wordpress.org account | One organisation account for DEXTORA (multiple accounts are not allowed). Use an e-mail on dextora.agency (a free-mail address is likely flagged for brand plugins). Who holds it? 2FA is mandatory. | 0 |
| A3 | Ask the wordpress.org review team about the core + module model before submission? | Recommended (ARCHITECTURE.md §2.3). Who writes to plugins@wordpress.org? | 0 |
| A4 | Support channel | wordpress.org forums only, or also e-mail / form on dextora.agency? | 1 |
| A5 | Security contact for SECURITY.md | E-mail address (e.g. a dedicated mailbox on dextora.agency). | 1 |
| A6 | Vulnerability disclosure program | Patchstack mVDP (free), Wordfence vendor portal, both, or GitHub only. | 1 |
| A7 | GitHub organisation and repo | Create `DEXTORA/wp-plugins` (public; required reviewers on the Free plan work only for public repos). Who are the code owners and reviewers? | 0 |
| A8 | Translation editor (PTE) for Ukrainian | Who requests the PTE role on translate.wordpress.org? | 1 |
| A9 | `Contributors` list in readme.txt | Which wordpress.org user names? | 1 |

## B. Platform and policy

| # | Question | Options / notes | Blocks |
|---|---|---|---|
| B1 | Platform minimums | Proposal: PHP 7.4, WP 6.5, WooCommerce 9.9 (QUALITY.md §1). WooCommerce proposes PHP 8.1 from 11.5; follow it in the next major of shop modules? | 0 |
| B2 | WooCommerce support window | Proposal: latest + previous two majors. | 0 |
| B3 | Static analysis levels and coverage threshold | Proposal: PHPStan level 8 (10 for security-critical code), coverage ≥ 90 % for security-critical classes. | 0 |
| B4 | Fix targets by severity | Proposal in SECURITY.md G5 without day numbers; set numbers? | 1 |
| B5 | External security review vendor (G4) | Owner chooses before phase 3 1.0. | 3 |

## C. Telemetry and business fit

| # | Question | Options / notes | Blocks |
|---|---|---|---|
| C1 | Telemetry receiving endpoint | Host and owner of the service (can run next to DEXTORA Assistant). No IP storage. Retention period. | 1 |
| C2 | Privacy policy for the plugins | Public page on dextora.agency. | 1 |
| C3 | Client contract clause for telemetry on client sites | Consent text in service contracts. | 1 |
| C4 | Service page URLs per module for "Need setup or custom work?" | BUSINESS-FIT.md §2 table. | 1 |
| C5 | Opt-in invoice footer credit "Made with DEXTORA" | Keep as an opt-in (off by default) or drop. | 1 |
| C6 | Docs site paths and languages on dextora.agency | Decided: ADR 0009 C6, ADR 0011 (multi-platform URLs, source in `docs/user/`). No prod publishing before the first plugin release. | 1 |
| C7 | Code location for non-WooCommerce platforms (Shopify, Horoshop, PrestaShop, Magento) | Own repositories or top-level folders in this repo. This repo stays WooCommerce-only for code until decided (ADR 0011). | first non-WooCommerce module |
| C8 | User docs: `service_url` per language in each `module.json`; Ukrainian display names of modules | `/uk/services/…/` and `/en/services/…/` paths; the call-to-action block stays hidden while `TODO(owner)` (docs/user/README.md §7). | 1 (prod docs) |

## D. Provider access (test accounts and agreements)

| # | Question | Blocks |
|---|---|---|
| D1 | WayForPay: private test merchant (the docs test merchant is shared) and one production merchant for the live test | 3 |
| D2 | PrivatBank "Оплата частинами": merchant agreement, store id, test store, confirmed programmes (II, PP, others) and limits | 4 |
| D3 | monobank "Покупка частинами": store agreement, sandbox and production store ids | 4 |
| D4 | A-Bank: API docs (none public), test access, permission for a public plugin; ship without A-Bank if no answer? | 4 |
| D5 | Nova Poshta: business account and API key for tests; may CI create and delete real test waybills? | 7 |
| D6 | Rozetka Delivery: logistics contract (and COD payment partner contract), static partner token, tariff table (no price API) | 7 |
| D7 | Meest: current v3.0 docs access, test account, `contractID`, current status list and rate limit | 7 |
| D8 | Bank and carrier logos and wording: permission to use them in a public plugin | 4, 7 |
| D9 | Terms and privacy URLs of each provider for readme "External services" | 3–12 |
| D10 | IBAN payments: a monobank account (personal or ФОП) and a PrivatBank business account with Autoclient for tests; who holds the test tokens? | 6 |
| D11 | CRM bridge: test accounts for KeyCRM, SalesDrive and LP-CRM | 10 |
| D12 | CRM bridge: Ringostat project and Binotel account for tests (Binotel API key and secret come from Binotel support) | 10 |
| D13 | PRRO: Checkbox test cashier (test license key) and Vchasno.Kasa test cashier | 5 |
| D14 | Dilovod: test account on a tariff that includes the API | 11 |
| D15 | B2B v1.x EDRPOU autofill: default provider for the "bring your own key" adapter (Opendatabot, YouScore, or none by default); do we also offer the free official open data with its limits? | B2B v1.x |

## E. Module decisions

See §14 of each spec:

- B2B: [modules/ua-b2b.md §14](modules/ua-b2b.md#14-open-questions-for-the-owner) — QR format 002 vs 003, ₴ sign vector, delivery note/act, buyers without RNOKPP, accountant.
- WayForPay: [modules/wayforpay.md §14](modules/wayforpay.md#14-open-questions-for-the-owner) — currencies, apiVersion, refund in processing, unknown references, CI tunnel, expired orders.
- Installments: [modules/ua-installments.md §14](modules/ua-installments.md#14-open-questions-for-the-owner).
- Delivery: [modules/ua-delivery.md §14](modules/ua-delivery.md#14-open-questions-for-the-owner).
- Assistant: [modules/assistant.md §9](modules/assistant.md#9-open-questions-for-the-owner).
- IBAN payments: [modules/ua-iban-payments.md §14](modules/ua-iban-payments.md#14-open-questions-for-the-owner).
- CRM bridge: [modules/ua-crm-bridge.md §14](modules/ua-crm-bridge.md#14-open-questions-for-the-owner).
- PRRO: [modules/ua-prro.md §14](modules/ua-prro.md#14-open-questions-for-the-owner).
- Dilovod: [modules/dilovod.md §14](modules/dilovod.md#14-open-questions-for-the-owner).
- NBU pricing: [modules/ua-nbu-pricing.md §14](modules/ua-nbu-pricing.md#14-open-questions-for-the-owner).
- Module order (phases 1–12): set by the owner in ADR 0015 (demand and competition). The owner can change it with a new ADR.
- Core debug mode: one switch for all modules with a 24-hour timer is the 1.0 default (ADR 0013 item 7). Later idea: a debug switch per module. Not blocking.

## F. Competitive note

Independent plugins already cover WayForPay, the three-bank installments set and several delivery carriers on wordpress.org (some with paid upgrades), and monobank and Meest publish official plugins (sources S45, S110). Confirm the positioning: free in full, security gates, HPOS and blocks, one DEXTORA admin.
