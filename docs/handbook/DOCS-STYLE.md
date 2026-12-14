# Documentation style

This file applies to every DEXTORA plugin and to this handbook.

## 1. Language

- Internal docs, code comments, commit messages: English, ASD-STE100 style.
  - Short sentences: procedures max 20 words, descriptions max 25 words.
  - One instruction per sentence, imperative form, active voice, simple tenses.
  - One word for one meaning (see [GLOSSARY.md](GLOSSARY.md)).
  - Lists and tables for complex text.
  - Warnings as commands, reason after the command.
- User docs: English (US spelling) and Ukrainian. Same STE rules applied to Ukrainian. Ukrainian must be natural Ukrainian, without Russian calques (§6).
- No AI attribution in any file, commit or pull request (owner rule).
- No dates or effort estimates for future work. No prices.
- Facts about third-party APIs need a source id from [../SOURCES.md](../SOURCES.md). Mark unverified facts as `UNVERIFIED`. Never invent API fields.

## 2. Files each plugin keeps

| File | Audience | Content |
|---|---|---|
| `plugins/<slug>/README.md` | developers | What the plugin is, how to build, test and release it, link to its module spec |
| `plugins/<slug>/readme.txt` | wordpress.org users | Standard readme [S4]: header, short description (≤ 150 characters), description, installation, FAQ, screenshots, "External services", changelog (latest entries; older in `changelog.txt`); under 10 KB |
| `plugins/<slug>/CHANGELOG.md` | developers, users | Keep a Changelog format, sections Added / Changed / Fixed / Security / Removed |
| `docs/modules/<id>.md` | team | Module spec from [templates/module-spec.md](templates/module-spec.md) |
| `docs/threat-models/<id>.md` | team | From [templates/threat-model.md](templates/threat-model.md) (gate G0) |
| `docs/user/<platform>/<slug>/` | merchants | User docs for dextora.agency in `uk` and `en`: overview, install, setup, guides, FAQ, troubleshooting, developers, changelog (§6, [../user/README.md](../user/README.md)) |

## 3. Architecture Decision Records (ADR)

- Folder: `docs/decisions/`. File name: `NNNN-short-title.md`, numbers never reused.
- Write an ADR for every decision that is hard to change: public API, storage, external service choice, security exception, process rule.
- Status values: Proposed, Accepted, Superseded by NNNN, Rejected.
- Template:

```markdown
# NNNN. Title

- Status: Accepted
- Date: YYYY-MM-DD
- Decided by: owner | team

## Context
## Decision
## Consequences
## Sources
```

- Do not edit an accepted ADR's decision. Write a new ADR that supersedes it.

## 4. Changelog entries

- One line per change, user language, starting with a verb: "Add …", "Fix …".
- Security fixes: "Security: Fix …" without exploit detail.
- Link the issue or pull request in `CHANGELOG.md`, not in `readme.txt`.

## 5. Code comments and docblocks

- English. Explain why, not what.
- Every public hook has a docblock with `@since`, parameters and an example.
- Every function that touches money, signatures or secrets has a docblock that names the rule it follows (for example "Signature order per WayForPay Purchase, see docs/modules/wayforpay.md §7.1").

## 6. User docs

Contract: [../user/README.md](../user/README.md) ([ADR 0011](../decisions/0011-user-docs-on-main-site.md)). Templates: [templates/user-docs/](templates/user-docs/). Check: `node bin/check-user-docs.mjs` (CI job "Docs check").

- Write for a shop owner or manager, not for a developer (except `developers.md`).
- One task per guide. One action per numbered step. Give the result after the last step.
- Use the labels of the admin screens exactly as the plugin shows them, in the language of the page.
- Write only facts from the module spec and the code. Use `TODO(owner)` or `TODO(spec)` for unknown values, only in draft pages of planned modules.
- FAQ: real questions of a shop owner, 6–10 items, short answers from the spec.
- No sales text and no service links in the body. The site template adds the "Need setup or custom work?" block (BUSINESS-FIT.md).
- Ukrainian: modern standard Ukrainian. Examples: "такі кроки" (not "наступні кроки"), "є" (not "являється"), "протягом" (not "на протязі"), "правильний" (not "вірний"), "збігається" (not "співпадає"), "прапорець" (not "галочка").
- English: US spelling (catalog, behavior, license).
- Update the user docs in the same pull request as every user-visible change.
