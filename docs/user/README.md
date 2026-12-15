# User docs: the contract with the site build

This folder holds the user documentation of every DEXTORA plugin and app.
The main site dextora.agency reads it at build time and renders the plugin section ([ADR 0011](../decisions/0011-user-docs-on-main-site.md)).
This file is the contract between this repo and the site build. Change it only with an ADR or with a site change in step.

Writing rules: [../handbook/DOCS-STYLE.md](../handbook/DOCS-STYLE.md). Page templates: [../handbook/templates/user-docs/](../handbook/templates/user-docs/).
Check: `node bin/check-user-docs.mjs` (CI job "Docs check").

## 1. URLs on the site

| URL | Source |
|---|---|
| `/<lang>/plugins/` | Catalog of all platforms: every `module.json` + [platforms.json](platforms.json) |
| `/<lang>/plugins/<platform>/` | Catalog of one platform |
| `/<lang>/plugins/<platform>/<slug>/` | Module page: `module.json` + `index.md` |
| `/<lang>/plugins/<platform>/<slug>/docs/` | Wiki contents, made from the page frontmatter (no own Markdown file) |
| `/<lang>/plugins/<platform>/<slug>/docs/<page>/` | `install`, `setup`, `faq`, `troubleshooting`, `developers`, `changelog` |
| `/<lang>/plugins/<platform>/<slug>/docs/guides/<guide>/` | `guides/<guide>.md` |

- `<lang>`: `uk` or `en` (en = US English).
- `<platform>`: an id from [platforms.json](platforms.json): `woocommerce`, `shopify`, `horoshop`, `prestashop`, `magento`. Only `woocommerce` is in development now.
- `<slug>`: the module slug. A slug is unique per platform. The same slug can exist on two platforms.
- hreflang: each page links its counterpart in the other language. `x-default` is `en`.
- Structured data: `SoftwareApplication` on the module page (from `module.json`), `FAQPage` on the FAQ page (from the `faq` frontmatter), `BreadcrumbList` on all pages.

## 2. Folder layout

```text
docs/user/
├── README.md                 # this contract
├── platforms.json            # all platforms (platforms.schema.json)
├── platforms.schema.json
├── module.schema.json        # schema of module.json
├── page.schema.json          # schema of the page frontmatter
└── <platform>/
    └── <slug>/
        ├── module.json
        ├── assets/           # images of this module (both languages)
        ├── uk/
        │   ├── index.md
        │   ├── install.md
        │   ├── setup.md
        │   ├── guides/<guide>.md
        │   ├── faq.md
        │   ├── troubleshooting.md
        │   ├── developers.md
        │   └── changelog.md
        └── en/               # same files as uk/
```

Rules:

- The `<platform>` folder name is the `platform` value in `module.json`. The `<slug>` folder name is the `slug` value.
- File and folder names: lower case `a-z`, digits and `-`. Only one sub-folder level: `guides/`.
- Only `.md` files in the language folders. Only images in `assets/`.

## 3. `module.json`

Schema: [module.schema.json](module.schema.json). Fields:

| Field | Type | Rule |
|---|---|---|
| `$schema` | string | `../../module.schema.json` |
| `slug` | string | Module slug. For `woocommerce`: the wordpress.org slug (ADR 0010). |
| `platform` | enum | `woocommerce`, `shopify`, `horoshop`, `prestashop`, `magento` |
| `name` | `{uk, en}` | Display name per language. |
| `short_description` | `{uk, en}` | 50–160 characters. Catalog card and meta description of the module page. |
| `category` | enum | `platform`, `b2b`, `payments`, `delivery`, `fiscal`, `crm`, `accounting`, `pricing`, `assistant` |
| `markets` | string[] | ISO 3166-1 alpha-2 codes in lower case, `eu`, or `*` (ADR 0010). |
| `status` | enum | `planned` (spec only), `beta` (public test version), `stable` |
| `languages` | string[] | Doc languages. Now always `["uk", "en"]`. |
| `distribution` | object | Where the merchant gets the module. Keys per platform (§3.1). |
| `github_path` | string | Path of the code in this repo, for example `plugins/dextora`. Empty for code outside this repo. |
| `service_url` | `{uk, en}` | Related DEXTORA service page: `/uk/services/…/` and `/en/services/…/` ([BUSINESS-FIT.md](../handbook/BUSINESS-FIT.md)). `TODO(owner)` until the owner confirms. |
| `version` | string | Latest released version (semver). Empty string before the first release. |
| `requires` | object | Minimum versions, keys per platform. `woocommerce`: `wordpress`, `php`, `woocommerce` (`null` = not required), `plugins` (required wordpress.org slugs). Other platforms: keys set in their first module. |

### 3.1 `distribution` per platform

| Platform | Key | Value |
|---|---|---|
| `woocommerce` | `wordpress_org_url` | `https://wordpress.org/plugins/<slug>/` or empty until listed |
| `shopify` | `app_store_url` | Shopify App Store URL or empty |
| `horoshop` | `note` | `{uk, en}` text about the integration or API connection; may be empty |
| `prestashop` | `marketplace_url` | PrestaShop Addons URL or empty |
| `magento` | `marketplace_url` | Adobe Commerce Marketplace URL or empty |

### 3.2 Rules by status

| Status | Rules |
|---|---|
| `planned` | `TODO(owner)` and `TODO(spec)` allowed. Pages may have `applies_to: "unreleased"`. |
| `beta`, `stable` | No `TODO(` anywhere in `module.json` or in pages without `draft: true`. `version` is set. `applies_to` is not `unreleased`. `stable` on `woocommerce` needs `wordpress_org_url`. |

## 4. `platforms.json`

Schema: [platforms.schema.json](platforms.schema.json). One entry per platform: `id`, `name` (brand name, same in all languages), `status` (`active` = modules in development or released; `planned` = data model and catalog filter only), `short_description` `{uk, en}`, `distribution_channel` (name of the store or channel). The `id` list must equal the `platform` enum in [module.schema.json](module.schema.json).

## 5. Pages

### 5.1 Required pages and order

Each language folder has these pages. The `order` value is fixed, so the wiki menu has the same order in every module.

| Page | `order` | Content |
|---|---|---|
| `index` | 1 | Overview: problem, what the module does, requirements, limits |
| `install` | 10 | Install and activate |
| `setup` | 20 | First setup, all settings |
| `guides/<guide>` | 30–79 (one or more) | One task per page, numbered steps |
| `faq` | 80 | Questions of a shop owner (`faq` frontmatter) |
| `troubleshooting` | 85 | Symptom → cause → fix |
| `developers` | 90 | Hooks, filters, REST routes, data keys |
| `changelog` | 99 | Mirror of the plugin `CHANGELOG.md` in user language |

A page with the same path in `uk/` and `en/` is a counterpart. Counterparts have the same `order`.

### 5.2 Frontmatter

Schema: [page.schema.json](page.schema.json).

| Key | Required | Rule |
|---|---|---|
| `title` | yes | 3–70 characters. The site renders it as the H1. |
| `description` | yes | 50–160 characters. Meta description. |
| `order` | yes | §5.1 |
| `updated` | yes | `"YYYY-MM-DD"`, the date of the last content change |
| `applies_to` | yes | Version range: `"*"`, `">=1.0.0"`, `">=1.0.0 <2.0.0"`, or `"unreleased"` (planned modules only) |
| `draft` | no | `true`: the prod build does not publish the page; the dev build shows it with a "Draft" badge and `noindex` |
| `translation` | no | `"pending"`: the page has no counterpart yet (§6) |
| `nav_title` | no | Short menu label, max 40 characters |
| `faq` | only in `faq.md` | List of `{q, a}`; 3–15 items; `q` ends with `?`, max 150 characters; `a` max 600 characters, plain text |

Frontmatter syntax is a strict YAML subset, so every YAML parser reads it the same way:

- `key: value` lines. Strings always in double quotes (JSON escapes). Numbers and `true`/`false` without quotes.
- Lists only in block form (`- item`), and only for `faq`.
- Full-line comments with `#` are allowed.

```markdown
---
title: "Set up the invoice"
description: "Enter the seller details, the invoice number and the payment purpose, so that the shop sends a correct invoice with the NBU QR code."
order: 20
updated: "2026-12-14"
applies_to: "unreleased"
draft: true
---
```

FAQ page: the site renders the `faq` list as visible questions and answers and as `FAQPage` JSON-LD. The same text appears in both. The Markdown body of `faq.md` holds only an optional short intro.

### 5.3 Markdown

Allowed:

- Headings `##` and `###` only. No `#` in the body: the title is the H1.
- Numbered lists for steps (one action per step), bullet lists, tables.
- Code blocks with a language tag (` ```php `, ` ```text `).
- Admonitions: `> [!NOTE]` and `> [!WARNING]` only. A warning is a command; the reason comes after it.
- Images: `![Alt text](../assets/<file>.png)` (`../../assets/` from `guides/`). The alt text is required. The file must exist in `assets/`. Formats: `png`, `jpg`, `jpeg`, `webp`.
- Internal links: relative `.md` links in the same language folder (`setup.md`, `../faq.md`, `guides/<guide>.md`). Links to another module: `../../<slug>/<lang>/<page>.md` (same platform). The site turns them into URLs.
- External links: full `https://` URLs. Do not write absolute links to dextora.agency: use relative links, so that the dev and prod builds both work.

Not allowed: raw HTML, `#` headings, other admonition types, images outside `assets/`, links into the other language.

## 6. Translation rule

- Each page exists in `uk/` and in `en/`.
- Exception: an extra page (a guide) may exist in one language only. Then its frontmatter has `translation: "pending"`. The site shows the page only in that language and gives it no hreflang pair.
- Required pages (§5.1, except extra guides) are never `pending`.
- Remove `translation: "pending"` when the counterpart is added. The check fails when both files exist and one is still `pending`.
- Ukrainian is natural Ukrainian (no Russian calques), with the STE rules. English is US English.

## 7. Related service (call to action)

Rules from [BUSINESS-FIT.md](../handbook/BUSINESS-FIT.md):

- The site template renders one calm block "Need setup or custom work?" on the module page and on the `setup` and `troubleshooting` pages. The block links to `service_url[<lang>]`.
- The block is not shown while `service_url` is `TODO(owner)`.
- No UTM tags on this link: it is an internal link, and UTM tags on internal links break the analytics session. The site tracks the click as an analytics event.
- The Markdown body has no sales text and no service links. The docs never say that a function of the module needs a paid service. A plugin has no locked functions (ADR 0002).

## 8. Facts and placeholders

- Write only facts from the module spec (`docs/modules/<id>.md`), the handbook and the code. Do not describe a function that the spec does not have.
- `TODO(owner)`: a value that the owner gives (URL, name, decision). `TODO(spec)`: a fact that the spec does not give yet.
- Placeholders are allowed only in `draft: true` pages and in `planned` modules (§3.2).
- Facts marked `UNVERIFIED` in a spec do not go into user docs as facts.
- Admin labels: write them as the plugin shows them in the page language. Before the Ukrainian plugin translation exists, `uk` pages give the planned Ukrainian label. The Ukrainian translation on translate.wordpress.org uses the same text, or the docs change with it.

## 9. Links from the plugins

- Manifest `docs_url` (MODULE-API.md §4): `https://dextora.agency/<lang>/plugins/<platform>/<slug>/`, language by the admin locale (`uk` for Ukrainian, else `en`).
- `readme.txt` links the `en` module page.

## 10. Build behaviour

| Build | Shows |
|---|---|
| dev (dev.dextora.agency) | All modules and pages; drafts with a "Draft" badge; `noindex` on all plugin pages |
| prod | All modules (status `planned` shows as "Coming soon"; owner 2026-12-14/15); pages without `draft: true`; every Markdown block (line, list item, table row) that contains `TODO(` is removed, and the build fails if a `TODO(` reaches the HTML; `noindex` for docs pages of `planned` modules |

The site build reads `docs/user/` from the `main` branch of this repo. Every user-visible change of a module updates these docs in the same pull request ([NEW-MODULE.md](../handbook/NEW-MODULE.md)).
