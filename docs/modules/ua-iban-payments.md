# Module: DEXTORA IBAN Payments for Ukraine (`dextora-ua-iban-payments`)

| Item | Value |
|---|---|
| Module id | `ua-iban-payments` |
| Slug / name (ADR 0010) | `dextora-ua-iban-payments` / DEXTORA IBAN Payments for Ukraine |
| Requires Plugins | `dextora`, `woocommerce` (the NBU QR builder is in the core library, ADR 0009) |
| Markets | `ua` |
| Core API | `1.x` minimum |
| Roadmap phase | 6 (ADR 0008) |
| Supports DEXTORA service | Payment integration: https://dextora.agency/en/services/integrations/payment-integration/ |
| Threat model (G0) | `docs/modules/ua-iban-payments-threat-model.md` (to write before code) |
| Status | Draft |

Source ids `[Sx]` point to [../SOURCES.md](../SOURCES.md).

## 1. Purpose

Many Ukrainian shops take payment by bank transfer to their IBAN. Today the manager checks the bank statement and marks orders paid by hand. Free IBAN gateways on wordpress.org confirm only by hand; automatic confirmation exists only as paid add-ons or paid services [S110b]. The module gives a free bank-transfer method and confirms orders automatically from the shop's own bank statement (monobank, PrivatBank).

## 2. Scope v1

| Feature | Description |
|---|---|
| Payment method "Bank transfer (IBAN)" | For all buyers (not only business). Shows IBAN, recipient, amount, purpose and the NBU QR code on the thank-you page and in e-mails; the PDF invoice only when `dextora-ua-b2b` is also active (optional; B2B §7.5–§7.6). The QR payload follows B2B §7.4 and comes from the core library. |
| Payment reference | Each order gets a short unique reference in the payment purpose (e.g. `DX-12345-7Q`). It is part of the QR payload and the invoice text. |
| monobank statement | Shop's own personal API token (personal or ФОП account) [S120]. Webhook for new transactions + polling fallback. |
| PrivatBank statement | Shop's own Autoclient token from Privat24 for Business [S121]. Polling. |
| Matching | Incoming credit + UAH + exact amount + reference in the purpose → order paid. Other cases → review queue (§6). |
| Review queue | Admin list of unmatched and ambiguous transactions with "Assign to order" and "Ignore". |
| Order expiry | Unpaid orders go to Cancelled after N days (setting), with a reminder e-mail before (optional). |

### 2.1 Not in v1

- Other banks (Raiffeisen has a corporate Open API with sandbox [S110b]; later candidate).
- monobank provider (corporate) API (needs a contract; not needed for self-hosted use, §7.1).
- PSD2 open banking (needs NBU QWAC certificates; does not fit a plugin [S110b]).
- Refunds by transfer (the manager refunds in the bank app; the plugin records a manual refund).

## 3. Settings

| Id | Type | Default | Notes |
|---|---|---|---|
| `recipient_name`, `recipient_code`, `iban`, `bank_name` | text, edrpou/rnokpp, iban, text | from B2B settings | |
| `reference_format` | text template | `DX-{order}-{check}` | Short; letters A–Z and digits only (bank apps may change case or Cyrillic) |
| `purpose_template` | text | `Оплата замовлення {reference}, без ПДВ` | Max 140 characters (QR field limit, B2B §7.4) |
| `mono_enabled` | toggle | off | |
| `mono_token` | secret | — | `X-Token` from the monobank personal cabinet |
| `mono_account` | select (loaded with `client-info`) | — | Account id; FOP accounts have `type: fop` [S120] |
| `mono_webhook` | toggle | on | |
| `privat_enabled` | toggle | off | |
| `privat_token` | secret | — | Autoclient token |
| `privat_account` | text (IBAN) | — | `acc` parameter |
| `poll_interval` | select: 5 / 15 / 30 min | 15 | monobank limit still applies (§7.1) |
| `match_rules` | group | exact amount, reference required | Option: accept a match by amount + payer EDRPOU when the reference is missing (B2B orders only) — goes to review by default |
| `hold_days` | number | 5 | Days before an unpaid order is cancelled |

## 4. Front behaviour

### 4.1 Classic checkout
Standard `WC_Payment_Gateway` (like BACS). Order → On hold. Thank-you page: payment details block, QR code, "Copy IBAN" and "Copy purpose" buttons, invoice link (B2B).

### 4.2 Block checkout
`AbstractPaymentMethodType` integration with no input fields [S7]. The thank-you page is the same.

### 4.3 Other front parts
"Order on-hold" e-mail with the details and the QR image (inline PNG or SVG fallback per e-mail client tests). My Account order view shows the same block until the order is paid.

## 5. Admin behaviour

- Order box: reference, expected amount, matched transaction (bank, time, amount, payer name, purpose), "Mark paid manually", "Unlink transaction".
- Module screen: bank connections (status, last poll, last webhook), review queue, matching log.

## 6. Order flow and statuses

```mermaid
sequenceDiagram
    participant B as Buyer
    participant S as Shop (WooCommerce)
    participant K as Bank (statement API)
    B->>S: Place order (bank transfer)
    S-->>B: IBAN, amount, purpose with reference, NBU QR
    B->>K: Pays by transfer (bank app scans QR)
    K-->>S: monobank webhook (trigger) or poll result
    S->>K: Fetch statement (rate-limited) to confirm
    S->>S: Match → payment_complete() or review queue
```

| Case | Action |
|---|---|
| Credit, UAH, amount = order total, reference found, order On hold | `payment_complete( <bank transaction id> )`, note with bank, time, payer |
| Reference found, amount lower | Order stays On hold; note "partial payment X of Y"; review queue |
| Reference found, amount higher | `payment_complete()`; note "overpayment"; admin warning |
| Amount matches, no reference | Review queue (never auto-paid by default) |
| Two orders match one transaction | Review queue |
| Transaction already linked | Ignore (idempotent by bank transaction id) |
| Order already paid or cancelled | Note on the order + review queue |
| Reversed or rejected transaction (PrivatBank `PR_PR` = `t` or `n`) | Unlink; order back to On hold; admin warning |

All amounts are compared as integers in kopiyky. Only posted transactions confirm an order (monobank: `hold` = false; PrivatBank: `PR_PR` = `r`, `TRANTYPE` = `C`).

## 7. External API

### 7.1 monobank personal API [S120]

- Server `https://api.monobank.ua`, header `X-Token` (the shop's own token).
- `GET /personal/client-info` — max 1 call per 60 s. Returns `clientId`, `name`, `webHookUrl`, `permissions`, `accounts[]` (`id`, `sendId`, `balance`, `creditLimit`, `type`, `currencyCode`, `cashbackType`, `maskedPan[]`, `iban`), `jars[]`.
- `GET /personal/statement/{account}/{from}/{to}` — Unix seconds; max range 31 days + 1 hour (2 682 000 s); max 1 call per 60 s. Items: `id`, `time`, `description`, `mcc`, `originalMcc`, `hold`, `amount`, `operationAmount`, `currencyCode`, `commissionRate`, `cashbackAmount`, `balance`, `comment`, `receiptId`, `invoiceId`, `counterEdrpou`, `counterIban`, `counterName` (the last three only for ФОП account items). Amounts in minor units. Which field holds the payer's purpose text for incoming transfers (`description` or `comment`) is UNVERIFIED: the matcher searches both.
- `POST /personal/webhook` with `{"webHookUrl": "…"}`. The bank first sends a GET that must return exactly HTTP 200. Then it POSTs `{type: "StatementItem", data: {account, statementItem}}`. On a 5 s timeout it retries after 60 s and 600 s; after the third failure it turns the webhook off [S120].
- No sandbox [S110b].

Rate-limit design: one queue per token; at most one monobank call per 61 s across all jobs (lock in the database); the poller asks only for the window since the last seen transaction time minus 10 minutes, capped at 31 days.

Terms [S120]: a service that connects clients centrally needs the provider API; "Розробка бібліотек або програм, які будуть використовувати клієнти особисто (дані клієнта не будуть проходити через вузли розробника), також не потребують використання корпоративного API". Thus:

- **Self-hosted only.** The token stays on the shop's server. No DEXTORA server, proxy, telemetry or support report ever receives the token or statement data.
- The module documents this rule in the readme and on the settings screen.

Webhook security: the personal webhook payload carries no signature in the docs (UNVERIFIED that none exists). Therefore:

- The webhook URL contains a random secret path token (rotatable).
- A webhook is only a trigger. The module confirms the transaction with a statement call (rate-limited) before it changes an order. A forged webhook can at most cause one extra statement call.

### 7.2 PrivatBank Autoclient [S121]

- Host `https://acp.privatbank.ua` (TLS 1.2+; TLS 1.0/1.1 not supported). Headers: `User-Agent`, `token`, `Content-Type: application/json;charset=utf8` (cp1251 is the default; utf8 is supported).
- Access: app "Інтеграція (Автоклієнт)" in Privat24 for Business → "Підключити API"; optional IP allowlist and limits. Legal entities need the tariff "Бізнес Комфорт" or "Бізнес ПРО"; ФОП any tariff. Recommended rate ≤ 1 request per second.
- Health: `GET /api/statements/settings`; when `phase` ≠ `WRK` the module waits and retries later.
- Transactions: `GET /api/statements/transactions/interim` (current day, `limit` ≤ 100) and `/api/statements/transactions` with `acc`, `startDate`, `endDate` (`DD-MM-YYYY`), `followId`, `limit` (max 500, recommended ≤ 100). Paging: when `exist_next_page` is true, send `next_page_id` as `followId`.
- Fields used: `OSND` (purpose), `SUM_E` (amount as decimal string), `CCY`, `TRANTYPE` (`C` credit), `PR_PR` (`r` posted, `p` in progress, `t` reversed, `n` rejected), `AUT_CNTR_CRF` (payer EDRPOU), `AUT_CNTR_NAM`, `AUT_CNTR_ACC`, `DAT_OD`, `TIM_P`, `REF` + `REFN` (unique key).
- Sandbox: none described; the doc examples use a test company. Ask the bank (OPEN-QUESTIONS.md D10).

## 8. Callbacks and webhooks

| Source | URL | Check | Answer |
|---|---|---|---|
| monobank GET validation | `?wc-api=dextora_iban_mono&t=<secret>` | secret matches | HTTP 200, empty body |
| monobank POST StatementItem | same | secret matches; JSON parse with size limit; `account` equals the configured account | HTTP 200 within 5 s (enqueue only) |

PrivatBank: no webhook (polling only).

## 9. Data stored

| Where | Key / table | What | Personal data |
|---|---|---|---|
| Order meta | `_dextora_iban_reference` | payment reference | no |
| Order meta | `_dextora_iban_txn` | bank, transaction id, time, amount | no |
| Order meta | `_dextora_iban_payer` | payer name and masked IBAN | yes |
| Table | `{prefix}dextora_iban_txns` | seen incoming transactions (id, bank, time, amount, currency, purpose, payer name, payer code, status, order id) for 90 days (setting) | yes |
| Secrets | `dextora_ua_iban_payments_secrets` | monobank token, PrivatBank token, webhook secret | n/a |

Only incoming credit transactions are stored. Debits and balances are never stored. Retention job deletes rows older than the setting.

## 10. External services disclosure (readme.txt)

- monobank (Universal Bank): the shop's server requests the shop's own account statement with the shop's token. No buyer data is sent to the bank.
- PrivatBank: the same for the Autoclient statement.
- No data goes to DEXTORA.

## 11. Security notes

- Bank tokens give read access to the shop's account history: G4 applies (encrypted at rest, wp-config override recommended, never in logs or support reports).
- Statement data contains third-party personal data (payer names, IBANs): store only what matching needs, mask in UI, retention limit, privacy export/erase hooks for buyers.
- Forged webhooks cannot mark orders paid (§7.1).
- A wrong auto-match is a money risk: default rules require the reference and the exact amount; all other cases go to review.
- Reference tokens avoid ambiguous characters (0/O, 1/I) and have a check character.

## 12. Edge cases

- Buyer pays from another person's account → match by reference still works; payer name differs (note only).
- Buyer removes or changes the purpose → review queue (amount match).
- One transfer for two orders → review queue with "Split" (assign to several orders, sum must match).
- Bank holiday or delayed posting → order stays On hold; expiry counts calendar days (setting).
- Token revoked → connection status "error"; admin e-mail once per day; manual confirmation still works.
- monobank webhook turned off by the bank after failures → the poller continues; diagnostics shows "webhook off" and offers "Re-register".
- Clock skew → windows overlap by 10 minutes; idempotency by transaction id.

## 13. Test plan

- Unit: reference generator and check character; purpose parser (Ukrainian text, case, spaces, Latin/Cyrillic look-alikes); matcher decision table (§6); kopiyky conversion from `SUM_E` strings.
- Integration: recorded statement fixtures for both banks; webhook flow with a fake bank (GET validation, POST, retries); rate-limit lock (never two monobank calls within 60 s); paging (`followId`); reversed transactions.
- E2E: classic and block checkout → thank-you page → simulated statement → order paid.
- Security: forged webhook (no secret, wrong secret, valid secret with fake transaction) never changes an order; token never in HTML, logs or reports.
- Manual: one real transfer per bank on owner-provided accounts.

## 14. Open questions for the owner

1. Resolved (ADR 0009): the NBU QR builder moves into the core library; this module does not require `dextora-ua-b2b`.
2. Test accounts and tokens for monobank and PrivatBank (OPEN-QUESTIONS.md D10).
3. Default: allow auto-confirm by amount + payer EDRPOU without a reference (B2B orders), or always review?
4. Raiffeisen as the next bank?
5. Retention of stored transactions (default 90 days).

## 15. Sources

S7, S20, S110b, S120, S121 in [../SOURCES.md](../SOURCES.md).
