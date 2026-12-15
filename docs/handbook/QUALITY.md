# Quality: standards, tests, CI, release

This file applies to every DEXTORA plugin. Security checks are defined in [SECURITY.md](SECURITY.md); this file shows where they run.
Source ids `[Sx]` point to [../SOURCES.md](../SOURCES.md).

## 1. Platform minimums

Data checked on 2026-12-14:

- WordPress current release 7.2; minimum PHP for WordPress 7.4 [S13].
- WooCommerce current release 11.3.2: requires WordPress 7.0 and PHP 7.4 [S14]. WooCommerce recommends PHP 8.3+ [S15].
- WooCommerce proposal (not final): "Requires PHP: 8.1" from WooCommerce 11.5 [S16].
- WooCommerce support policy is now L-1: the latest and the previous WordPress release series [S17].

Proposal:

| Item | Minimum | Reason |
|---|---|---|
| PHP | **7.4** | Same as WordPress and the current WooCommerce [S13][S14]. Libraries chosen for 7.4 (dompdf 3.x, php-qrcode 5.x). When WooCommerce raises its minimum to 8.1, shop modules follow in their next major version, because a site with PHP 7.4 cannot run that WooCommerce anyway. Code is also tested on 8.1–8.4. |
| WordPress | **6.5** | First version with the `Requires Plugins` header [S3]. For shop modules the real minimum is the minimum of the oldest supported WooCommerce. |
| WooCommerce | **9.9** | Conditional `required`/`hidden` rules for additional checkout fields need 9.9 (B2B module) [S7]. The fields API itself needs 8.9 [S7]. One minimum for all shop modules keeps support simple. |
| WooCommerce support window | latest release + all releases of the previous two majors that are still in use (proposal) | WooCommerce ships often; a fixed window keeps the CI matrix small. Owner decides (OPEN-QUESTIONS.md). |

Headers in every shop module: `Requires at least`, `Requires PHP`, `WC requires at least`, `WC tested up to`. WooCommerce shows compatibility warnings only for plugins with `WC tested up to` [S7].

## 2. Coding standards

| Area | Tool | Rule |
|---|---|---|
| PHP style + security | PHPCS 3.13+, WPCS 3.x [S73] | Ruleset in `packages/coding-standards/phpcs.xml`: `WordPress` + security sniffs as errors (SECURITY.md G1), prefixes `dextora`, `Dextora`, text domain per plugin |
| PHP compatibility | PHPCompatibilityWP `^2.1`, `testVersion 7.4-` [S74] | 0 errors |
| Static analysis | PHPStan 2.x + `szepeviktor/phpstan-wordpress` + `php-stubs/woocommerce-stubs` [S75] | Level 8 minimum (proposal); level 10 for security-critical namespaces |
| Taint analysis | Psalm [S76] | SECURITY.md G1 |
| JS/TS | `@wordpress/scripts` lint (ESLint, Prettier config of WordPress) + TypeScript strict for admin and blocks code | 0 errors |
| CSS | `@wordpress/scripts` stylelint | 0 errors |
| Commits | Conventional Commits (`feat:`, `fix:`, `security:`) with scope = plugin slug | Changelog tooling reads them |

PHP rules:

- Namespace per plugin (`Dextora\Core`, `Dextora\B2B`, …). PSR-4 autoload through Composer (classmap in the build).
- Third-party runtime packages are prefixed with Strauss per plugin (`Dextora\B2B\Vendor\…`) [S29].
- No global functions except the documented public API (`dextora()`, `dextora_register_module()`).

## 3. Tests

| Level | Tool | Scope |
|---|---|---|
| Unit | PHPUnit 9.6 (last line that runs on PHP 7.4; UNVERIFIED for future patch releases) + Brain Monkey for WordPress function mocks | Pure logic: validators, signatures, status maps, payload builders, money |
| Integration | WordPress test suite (`wp-phpunit/wp-phpunit`) + WooCommerce, MariaDB in Docker | Hooks, options, order meta with HPOS on and off, REST routes, callbacks, uninstall |
| E2E | Playwright + `@wordpress/env` (wp-env) + `@wordpress/e2e-test-utils-playwright` | Admin screens, catalog, wizard, classic and block checkout, My Account, e-mails (via a mail catcher) |
| Accessibility | `@axe-core/playwright` in e2e; manual keyboard and screen reader pass before majors | WCAG 2.2 AA ([UI.md](UI.md)) |
| Visual | Playwright screenshots for admin screens; PDF snapshot compare (B2B) | Diff threshold set per screen |
| Contract | Provider fixtures from docs; sandbox runs where providers offer them | Payment, installments, delivery, Assistant |
| Security | Negative tests, callback suite, log redaction, DAST | SECURITY.md G1, G2 |

Checkout coverage rule: every shop module runs its e2e suite twice, on a page with the classic `[woocommerce_checkout]` shortcode and on a page with the Checkout block.

## 4. CI matrix

GitHub Actions, path filters per plugin (`plugins/<slug>/**`, plus `packages/**` triggers all).

| Job | Trigger | Matrix |
|---|---|---|
| Lint + static + security scans (G1) | pull request, push to `main` | PHP 8.3 runner (Psalm needs ≥ 8.2) |
| PHP lint | pull request | PHP 7.4, 8.1, 8.3, 8.4 |
| Unit | pull request | PHP 7.4, 8.1, 8.3, 8.4 |
| Integration | pull request | {PHP 7.4 + WP min + WC min}, {PHP 8.3 + WP latest + WC latest}, {PHP 8.4 + WP latest + WC latest}, HPOS on and off |
| E2E classic + blocks | pull request (changed plugin), nightly (all) | WP latest + WC latest; nightly adds WC min and the WooCommerce beta/RC (informational) |
| G2 pre-release | protected tag `<slug>@<version>` | full matrix + Plugin Check + ZAP + fuzz + reproducible build |
| G3 deploy | after G2, environment `wordpress-org` | — |
| G5 scheduled | weekly | scanners on `main` + latest release |

Deploy job: `10up/action-wordpress-plugin-deploy` with `BUILD_DIR=plugins/<slug>/build`, `ASSETS_DIR=plugins/<slug>/.wordpress-org`, `SLUG` and `VERSION` set from the tag [S6]. `BUILD_DIR` mode ignores `.distignore`, so the build step makes the clean folder [S6]. The 10up asset-update action expects the readme at the workspace root; for readme-only updates use a job that checks out the plugin folder as the workspace (UNVERIFIED pattern; test before first use) [S6]. Actions are pinned by SHA (SECURITY.md G3).

## 5. Release checklist (per plugin)

1. All open issues for the milestone closed or moved.
2. Version bumped in the main file header, `Stable tag`, constants, `package.json`; changelog entry in `readme.txt` and `CHANGELOG.md` ("Security:" lines for security fixes).
3. `Tested up to` = current WordPress; `WC tested up to` = current WooCommerce; tests ran on both.
4. `.pot` regenerated; no string changes after the string freeze without a note to translators.
5. Upgrade routine tested from the previous release with real data (HPOS on and off).
6. readme.txt "External services" section current.
7. G1 green on `main`; create the protected tag; G2 green.
8. Owner approves the `wordpress-org` environment; G3 deploy.
9. Check the wordpress.org page, the zip, and an update on a staging site.
10. GitHub release with zip, `SHA256SUMS`, attestation.
11. Update docs pages (when published).

## 6. wordpress.org submission checklist

Based on the Detailed Plugin Guidelines [S1], the readme standard [S4] and the Plugin Developer FAQ [S5].

- [ ] Account: one organisation account for DEXTORA, with an e-mail on the dextora.agency domain (a free-mail address is likely flagged for brand plugins [S5]); 2FA on [S86]; SVN password generated [S91].
- [ ] One submission in review at a time [S5]: submit the core first, then modules in roadmap order.
- [ ] Plugin Check "Plugin Repo" category: 0 errors [S86].
- [ ] Name and slug start with DEXTORA; no third-party trademark first (guideline 17) [S1].
- [ ] readme.txt: `Contributors` (wp.org user names), max 5 `Tags` (`woocommerce` allowed), `Requires at least`, `Tested up to`, `Requires PHP`, `Stable tag` (not `trunk`), `License`, short description ≤ 150 characters; size under 10 KB, old changelog in `changelog.txt` [S4].
- [ ] readme.txt follows the discovery rules: [DISCOVERY.md §2](DISCOVERY.md#2-readmetxt-rules).
- [ ] "External services" section: service, data, when, why, terms and privacy links (guidelines 6, 7) [S1].
- [ ] Source of built JS included or linked; build tools documented (guideline 4) [S1].
- [ ] No remote assets; no admin iframes; no update checks to other servers (guideline 8).
- [ ] No front-end credit by default (guideline 10); notices only where allowed (guideline 11).
- [ ] No bundled copies of WordPress-shipped libraries (guideline 13).
- [ ] GPL-compatible licenses for all files, fonts and images (guideline 1, SECURITY.md license check).
- [ ] Complete, working plugin; no placeholder features (guideline 16).
- [ ] For the core: a clear statement of its own function (ARCHITECTURE.md §2.3 framework risk).
- [ ] Assets in `.wordpress-org/`: icon 128/256, banner 772×250 and 1544×500, screenshots with captions in readme.

## 7. Documentation site plan (no publishing now)

Decided by [ADR 0011](../decisions/0011-user-docs-on-main-site.md): source in `docs/user/`, URLs `/<lang>/plugins/<platform>/<slug>/`, contract in [../user/README.md](../user/README.md). The table below lists the page types.

Pages on dextora.agency (owner decides the paths and languages; nothing is published in this phase):

| Page | Content |
|---|---|
| Plugins hub | Family overview, links to wordpress.org pages, "Need custom work?" contact. |
| Per plugin: overview | What it does, requirements, screenshots. |
| Per plugin: setup guide | Step by step with screenshots, provider cabinet steps (callback URL, keys). |
| Per plugin: FAQ and troubleshooting | Diagnostics messages and fixes. |
| Per plugin: changelog | Mirror of readme changelog. |
| Security | Disclosure policy, security contact, advisories list. |
| Privacy | Data each plugin stores and sends (from the module `privacy` manifest). |

Languages: Ukrainian and English first. Rules for each page come from [DOCS-STYLE.md](DOCS-STYLE.md).
