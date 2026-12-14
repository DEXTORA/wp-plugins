# Module: <Display name> (`<slug>`)

<!--
Copy this file to docs/modules/<id>.md. Keep every heading. Write "None" when a section does not apply.
Write in ASD-STE100 English: short sentences, active voice, lists and tables. No dates, no effort estimates, no prices.
Every fact about an external API needs a source id from docs/SOURCES.md. Mark unverified facts as UNVERIFIED.
Never invent API fields. When docs are not public, write "Docs not public" and list what to request.
-->

| Item | Value |
|---|---|
| Module id | `<id>` |
| Slug / name (ADR 0010) | `<slug>` / <name> |
| Requires Plugins | `dextora`, `woocommerce` |
| Markets | `<cc>` list or `*` (ADR 0010) |
| Core API | `1.x` minimum |
| Roadmap phase | <n> |
| Supports DEXTORA service | <service name>: <page URL on dextora.agency> ([../BUSINESS-FIT.md](../BUSINESS-FIT.md)) |
| Threat model (G0) | `docs/modules/<id>-threat-model.md` (from `handbook/templates/threat-model.md`) |
| Status | Draft / Approved by owner |

## 1. Purpose

<Two to four sentences: the problem and the user.>

## 2. Scope v1

<Table: feature → short description.>

### 2.1 Not in v1

<List.>

## 3. Settings

<Table: id, type (MODULE-API §6), default, notes. Mark secrets.>

## 4. Front behaviour

### 4.1 Classic (shortcode) checkout
### 4.2 Block checkout
### 4.3 Other front parts (product page, My Account, e-mails)

## 5. Admin behaviour

<Order screen boxes, bulk actions, list columns, module screen panels.>

## 6. Order flow and statuses

<Mermaid state or sequence diagram + table: provider state → WooCommerce status → order note.>

## 7. External API

<Per call: endpoint, method, auth, request fields, response fields, signature, source id.>

## 8. Callbacks and webhooks

<URL, method, body, signature check, idempotency, answer format, retry behaviour of the provider.>

## 9. Data stored

<Table: where (order meta key, option, file), what, why, retention, personal data yes/no.>

## 10. External services disclosure (readme.txt)

<Service, data sent, when, terms URL, privacy URL.>

## 11. Security notes

<Key abuse cases from the threat model and how the design blocks them.>

## 12. Edge cases

<List.>

## 13. Test plan

<Unit, integration, e2e (classic + blocks), provider test environment, negative security tests (SECURITY.md G1/G2).>

## 14. Open questions for the owner

<Numbered list. Copy each one to docs/OPEN-QUESTIONS.md.>

## 15. Sources

<Source ids used in this file.>
