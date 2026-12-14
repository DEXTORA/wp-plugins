# 0009. Owner defaults for the open questions

- Status: Accepted
- Date: 2026-12-14
- Decided by: owner ("follow the recommendations"); the docs set is approved by the owner on the same day

## Context

[../OPEN-QUESTIONS.md](../OPEN-QUESTIONS.md) listed decisions that block phases 0 and 1. The owner approved the documentation and told us to use the recommended option for each open item.

## Decision

| # | Decision |
|---|---|
| A1 | Names and slugs as proposed: DEXTORA (`dextora`, fallback `dextora-core`), DEXTORA B2B for Ukraine (`dextora-b2b`), DEXTORA Payments for WayForPay (`dextora-wayforpay`), DEXTORA Installments for Ukrainian Banks (`dextora-installments`), DEXTORA Delivery for Ukraine (`dextora-delivery`), DEXTORA Assistant (`dextora-assistant`); wave-2 slugs as in [../MODULES-REGISTRY.md](../MODULES-REGISTRY.md). **Superseded by [ADR 0010](0010-geo-markets-in-slugs-and-catalog.md) for slugs and display names** (country-specific modules get the `dextora-<cc>-` prefix). |
| A2 | wordpress.org account `dextora` exists (created by the owner, 2FA on). |
| A3 | Yes: ask the review team about the core + module model before the first submission. DEXTORA drafts the message; the owner sends it from the account e-mail. |
| A4 | Support: wordpress.org forums + the contact form on dextora.agency. |
| A5 | Security contact: `security@dextora.agency` (the owner creates the mailbox). |
| A6 | Disclosure: GitHub private vulnerability reporting (on) + Patchstack mVDP (free). |
| A7 | Repo `DEXTORA/wp-plugins`, public. Code owner: the GitHub organisation admin. Required approvals stay 0 while one person develops; raise to 1 when a second reviewer joins. |
| A8 | PTE for Ukrainian: DEXTORA requests it after the first plugin is live. |
| A9 | `Contributors: dextora`. |
| B1 | PHP 7.4, WP 6.5, WooCommerce 9.9. Follow WooCommerce's PHP 8.1 minimum in the next major of shop modules after WooCommerce 11.5 ships it. |
| B2 | WooCommerce support window: latest + previous two majors. |
| B3 | PHPStan level 8 (10 for security-critical code); coverage ≥ 90 % for security-critical classes. |
| B4 | Fix targets (proposal accepted): critical — release within 7 days; high — 14 days; medium — 30 days; low — next planned release. |
| B5 | External review vendor: the owner chooses before WayForPay 1.0. |
| C1 | Telemetry endpoint next to DEXTORA Assistant; no IP storage; retention 12 months. |
| C2 | Plugins privacy policy on dextora.agency; published after the site freeze ends (about 2027-01-13) or on a separate owner decision. Telemetry stays disabled in code until it is live. |
| C3 | Contract clause for telemetry on client sites: yes. |
| C4 | Service pages as in [../handbook/BUSINESS-FIT.md](../handbook/BUSINESS-FIT.md). |
| C5 | "Made with DEXTORA" invoice footer: opt-in, off by default. |
| C6 | Docs on dextora.agency under `/en/plugins/<slug>/` and `/uk/plugins/<slug>/`, after the site freeze. |
| D1–D15 | Provider test accounts: the owner arranges them per phase; a module without confirmed API access ships without that provider. |
| E | Module §14 questions: take the recommended option in each spec; record changes in the spec. |
| iban-payments | Move the NBU QR builder into the core library, so `dextora-iban-payments` does not depend on `dextora-b2b`. The invoice PDF stays in B2B. (Slugs after ADR 0010: `dextora-ua-iban-payments`, `dextora-ua-b2b`.) |

## Consequences

- Phase 0 can close when the CI skeleton, the review-team answer (or accepted risk) and G0 for core + B2B are done.
- Items marked "owner" still need an action by the owner: mailbox, message to the review team, provider accounts.
