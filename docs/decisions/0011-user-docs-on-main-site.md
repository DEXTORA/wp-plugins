# 0011. User docs on the main site, source in this repo

- Status: Accepted
- Date: 2026-12-14
- Decided by: owner
- Refines: [ADR 0009](0009-owner-defaults-for-open-questions.md) row C6 (docs paths on dextora.agency)

## Context

Each module needs user documentation: overview, install, setup, step-by-step guides, FAQ, troubleshooting, developer reference and changelog (QUALITY.md §7). ADR 0009 C6 put the docs on dextora.agency under `/<lang>/plugins/<slug>/`. It did not say where the text lives, how it stays in step with the code, or how the section grows to other shop platforms.

The plugin family starts on WooCommerce. The owner also plans modules for Shopify, Horoshop, PrestaShop and Magento. dextora.agency is a static Next.js front that reads content at build time.

## Decision

### Location and URLs

The plugin section lives on the main site dextora.agency, in Ukrainian and US English:

| URL | Page |
|---|---|
| `/<lang>/plugins/` | Catalog of all platforms |
| `/<lang>/plugins/<platform>/` | Catalog of one platform |
| `/<lang>/plugins/<platform>/<slug>/` | Module page |
| `/<lang>/plugins/<platform>/<slug>/docs/<page>/` | Wiki page of the module (guides: `docs/guides/<guide>/`) |

`<platform>` is one of `woocommerce`, `shopify`, `horoshop`, `prestashop`, `magento`. Only `woocommerce` is in development. The other platforms exist in the data model and in the catalog filter only. OpenCart is not planned.

A slug is unique per platform. The same slug may exist on two platforms.

### Source of truth

- Markdown and JSON in this repo, folder `docs/user/<platform>/<slug>/<lang>/<page>.md`, plus `module.json` per module and `platforms.json` for all platforms.
- The site build reads `docs/user/` from `main` at build time. The contract (layout, schemas, frontmatter, Markdown rules, translation rule, call-to-action rule) is [../user/README.md](../user/README.md).
- Every module has the full page set and an FAQ, in both languages.
- A user-visible change updates the user docs in the same pull request as the code (Definition of Done in [../handbook/NEW-MODULE.md](../handbook/NEW-MODULE.md)).
- CI job "Docs check" (`bin/check-user-docs.mjs`) blocks a merge that breaks the contract.

### Release

The section is built on the dev site now. It goes to prod with the first plugin release. Prod shows only modules with status `beta` or `stable` and pages without `draft: true`.

### Code repositories for other platforms

This repo stays WooCommerce-only for code. The user docs of all platforms live here, so the site has one source. Where the code of other platforms lives (own repositories or top-level folders here) is an open question. Decide it before the first non-WooCommerce module ([../OPEN-QUESTIONS.md](../OPEN-QUESTIONS.md) row C7).

## Consequences

- Docs and code change together. A reviewer sees both in one diff.
- The plugin pages get the link equity of the main domain and use the one site design system.
- Writers work in Markdown with a fixed frontmatter. The site team owns rendering, navigation, hreflang and structured data.
- Module manifests use `docs_url` = `https://dextora.agency/<lang>/plugins/<platform>/<slug>/` (MODULE-API.md §4).
- A change of the contract needs a change of the site build in step.
- `service_url` values stay `TODO(owner)` until the owner confirms the service pages per language. The call-to-action block is hidden until then.

## Alternatives

| Option | Why rejected |
|---|---|
| Docs engine on a subdomain (for example `docs.dextora.agency` with Docusaurus or similar) | Splits link equity from the main domain. Needs a second design system and a second deploy. |
| WordPress custom post type on the site | Docs drift from the code: text changes are not in the code review. No CI check. |

## Sources

Owner decisions of 2026-12-14 (plugin section on the main site; multi-platform URLs). [ADR 0009](0009-owner-defaults-for-open-questions.md) C6, [ADR 0010](0010-geo-markets-in-slugs-and-catalog.md).
