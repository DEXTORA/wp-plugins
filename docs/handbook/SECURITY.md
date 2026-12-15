# Security gates and secure coding rules

This file applies to every DEXTORA plugin. A gate blocks progress until it passes. No gate is optional.
Source ids `[Sx]` point to [../SOURCES.md](../SOURCES.md). Items marked UNVERIFIED need a check before the CI is built.

Links: [ARCHITECTURE.md](ARCHITECTURE.md), [QUALITY.md](QUALITY.md), [../ROADMAP.md](../ROADMAP.md) (each phase exit requires all gates), [templates/threat-model.md](templates/threat-model.md).

## 1. Override rule (all gates)

- Default: **nobody** can override a gate.
- Exception: the **owner only** can accept a documented false positive.
- Each accepted false positive goes into `.security/suppressions.yml` in the repo:

```yaml
- id: SUP-0001
  gate: G1
  tool: phpcs
  rule: WordPress.Security.EscapeOutput.OutputNotEscaped
  location: plugins/dextora-ua-b2b/src/Invoice/Template.php:42
  reason: "Value is the output of wp_kses_post() two lines above; sniff cannot follow it."
  approved_by: owner
  approved_on: 2026-12-14
  expires_on: 2027-06-14   # max 6 months, then review again
```

- Inline ignores (`// phpcs:ignore`, `@psalm-suppress`, `# nosemgrep`) must carry the suppression id. CI fails on an inline ignore without a valid, unexpired id in the file.
- CODEOWNERS makes the owner the required reviewer of `.security/`.
- An expired suppression fails CI.

## 2. Gates overview

| Gate | When | Blocks |
|---|---|---|
| G0 Design | Before the first code of a module | Any code pull request of that module |
| G1 Pull request | Every pull request to `main` | Merge |
| G2 Pre-release | On a protected release tag | Release build |
| G3 Release | Deploy to wordpress.org | SVN deploy |
| G4 Payment readiness | Before 1.0 of any payment, installments or delivery module, and of the Assistant | Version 1.0 |
| G5 After release | Continuous | Next release when open findings exceed the policy |

## 3. G0 — Design

| Check | Tool | Pass rule |
|---|---|---|
| Threat model per module | `docs/threat-models/<id>.md` (`<id>` = module id: `core`, `ua-b2b`, `wayforpay`, …) from [templates/threat-model.md](templates/threat-model.md) | All sections filled. STRIDE table for every numbered data flow. |
| Data-flow diagram | Mermaid in the threat model | Every flow numbered; every trust boundary drawn. |
| Trust boundaries | Threat model §4 | At least: browser, WP admin, REST/AJAX, provider callbacks, outbound APIs. Each has listed controls. |
| Abuse cases | Threat model §6 | Each abuse case has a planned test id. Payment modules include AC-1 … AC-5 of the template. |
| Approval | Pull request review | Owner or named security reviewer approves. |

Who can override: nobody.

## 4. G1 — Pull request

Repository controls (GitHub):

| Control | Setting | Source |
|---|---|---|
| Branch protection / ruleset on `main` | Require pull request, ≥1 approving review, review from Code Owners, required status checks, signed commits, no force push, no deletion | [S70] |
| CODEOWNERS | `.github/CODEOWNERS`; owner owns `.github/`, `.security/`, `packages/coding-standards/`, payment module folders | [S71] |
| Secret scanning + push protection | On for the repo (repository-level push protection is off by default; turn it on) | [S72] |

Required checks (all must pass):

| Check | Tool and config | Pass rule |
|---|---|---|
| PHP standards and security sniffs | PHPCS + WPCS 3.x [S73]; `WordPress.Security.EscapeOutput`, `WordPress.Security.ValidatedSanitizedInput`, `WordPress.Security.NonceVerification`, `WordPress.Security.SafeRedirect`, `WordPress.DB.PreparedSQL`, `WordPress.DB.PreparedSQLPlaceholders` set to **error** | 0 errors, 0 warnings |
| PHP version compatibility | PHPCompatibilityWP, `testVersion 7.4-` [S74]. Pin `^2.1` until 3.0 is stable (2.1 runs on PHPCompatibility 9.3.5) | 0 errors |
| Static analysis | PHPStan 2.x with `szepeviktor/phpstan-wordpress` [S75]; level 8 for new code (proposal), level 10 for `Security`, `Http`, `Payments` namespaces where practical | 0 errors; baseline file only for vendor stubs |
| Taint analysis | Psalm (taint analysis on by default in current Psalm; or `--taint-analysis`) [S76]; runner needs PHP ≥ 8.2, target `phpVersion=7.4`; `humanmade/psalm-plugin-wordpress` for stubs. WordPress sanitizers are likely not marked as taint escapes in that plugin (UNVERIFIED): ship our own `@psalm-taint-escape` stubs for `esc_*`, `sanitize_*`, `absint`, `wp_kses*` | 0 taint errors |
| Pattern scan | Semgrep: `p/php`, `p/wordpress`, `p/secrets`, `p/owasp-top-ten` [S77] + our rules in `packages/coding-standards/semgrep/` (no `unserialize`, no `eval`, no `wp_remote_*` without `safe`, no `$_REQUEST`) | 0 findings at error level |
| JS/TS analysis | CodeQL `javascript-typescript` and `actions` (CodeQL does not support PHP) [S78] | 0 high/critical alerts |
| Secrets | gitleaks (gitleaks-action v3; an organisation repo needs a free `GITLEAKS_LICENSE` key [S79]) + GitHub secret scanning | 0 findings |
| Dependencies | `composer audit --locked` [S80], `npm audit --audit-level=high` [S81], OSV-Scanner reusable workflow [S82] | 0 high or critical; moderate needs an issue |
| Licenses | `dominikb/composer-license-checker check --allowlist` and `@lizenz/checker --onlyAllow` (successor of the deprecated `license-checker-rseidelsohn`) [S83] | Only GPL-compatible licenses: GPL-2.0-or-later, GPL-2.0-only (only when the plugin stays GPL-2.0), LGPL-2.1+, LGPL-2.1-only (approved by owner 2026-12-15, dompdf), LGPL-3.0+ (only for GPLv3-compatible use, see note), MIT, BSD-2/3, ISC, Apache-2.0 (only when the plugin is GPL-2.0-or-later, because Apache-2.0 is compatible with GPLv3 only), MPL-2.0 (not "Incompatible With Secondary Licenses") [S84] |
| Unit + integration tests | PHPUnit, WP test suite + WooCommerce (QUALITY.md §3) | All pass |
| Negative security tests | For every REST route, AJAX action, `admin-post` action and admin form: no nonce, wrong nonce, logged-out user, user with a low capability (subscriber, customer, shop manager when admin is needed) | Each case returns 401/403 or `wp_die`, and no state change |
| Coverage of security-critical classes | PHPUnit coverage (pcov) on classes tagged `@security-critical` (signatures, callbacks, secrets, validators, access checks) | ≥ 90 % lines (proposal for owner) |
| Workflow lint | Actions pinned by full commit SHA; `permissions:` set per job (§6) | Script check passes |
| Telemetry consent (core) | Integration tests with an HTTP spy ([TELEMETRY.md §6](TELEMETRY.md#6-security-gate-checks-added-to-securitymd-g1g2)) | 0 requests before consent and after opt-out; payload passes the JSON Schema with `additionalProperties: false` |
| No phoning home | HTTP spy over the full e2e run with no provider configured | 0 outbound requests except wordpress.org API calls on the catalog screen |

Note on LGPL-3.0 (php-svg-lib in dompdf): LGPL-3.0 is GPLv3-compatible. A plugin under GPL-2.0-or-later can include it, as the combined work can be used under GPLv3. Confirm with the license check report (UNVERIFIED legal reading; owner may ask a lawyer).

Who can override: nobody; owner only for a documented false positive (§1).

## 5. G2 — Pre-release (protected tag only)

Runs on a tag `<slug>@<version>` that matches a tag protection rule.

| Check | Tool | Pass rule |
|---|---|---|
| Plugin Check | `wordpress/plugin-check-action` (or `wp plugin check`) on the built folder, category "Plugin Repo" + all others [S85]. wordpress.org runs this check on every new submission and blocks on errors [S86]. | 0 errors; warnings reviewed and listed in the release notes |
| E2E | Playwright on wp-env: classic and block checkout, all module flows (QUALITY.md §3) | All pass |
| DAST baseline | OWASP ZAP baseline scan (`zaproxy/action-baseline`) against the wp-env site with the plugin active; passive scan with spider [S87]; rules file in `.security/zap-rules.tsv` | 0 FAIL rules; WARN reviewed |
| REST/AJAX fuzzing | Schemathesis on the plugin's REST routes (OpenAPI generated from route args) + a PHPUnit data-provider fuzzer for AJAX actions (proposal; tool choice UNVERIFIED for WP) | No 5xx, no PHP warnings, no state change without auth |
| Payment callback suite | PHPUnit integration | Must reject: bad signature, missing signature, replayed callback (no second state change), wrong amount, wrong currency, unknown order, wrong merchant id. Must be idempotent on duplicates. Signature compare uses `hash_equals()` (Semgrep rule checks it) [S88] |
| Telemetry payload content | PHPUnit on a site with known domain, e-mails and keys | None of these strings in the payload |
| Log redaction test | PHPUnit: run all flows with debug on, scan the core log table, WooCommerce log files and order notes | No secret, no full card number, no full e-mail or phone, no signature value |
| Zip content allowlist | `packages/build` compares the zip with `zip-allowlist.txt` | No tests, no `node_modules`, no `.git`, no dev configs, no source maps unless the allowlist names them, no `.env`, no `composer.lock` of dev tools |
| Reproducible build | Build twice in clean containers with `SOURCE_DATE_EPOCH`, sorted file list, `zip -X` [S89] | Same SHA-256 |

Who can override: nobody; owner only for a documented false positive (§1).

## 6. G3 — Release

| Control | Rule | Source |
|---|---|---|
| GitHub Environment `wordpress-org` | Required reviewer = owner; "prevent self-review" on. Required reviewers on Free plans work only for public repos. | [S90] |
| SVN credentials | `SVN_USERNAME`, `SVN_PASSWORD` stored only as environment secrets of `wordpress-org`. Use the SVN password generated in the wordpress.org profile (not the account password). | [S91] |
| Actions pinning | Every `uses:` pinned to a full commit SHA from the action's own repo; Dependabot updates the SHAs. | [S92] |
| Token permissions | Workflow default `permissions: contents: read`; raise per job only. No `pull_request_target` with checkout of fork code. Pass `github.event.*` values through env variables. | [S92] |
| Provenance | `actions/attest@v4` (the newer form of `attest-build-provenance`) on each zip; needs `id-token: write`, `attestations: write`. Verify with `gh attestation verify`. Available for public repos. | [S93] |
| Checksums | Publish `SHA256SUMS` with each GitHub release. | — |
| 2FA | Mandatory on wordpress.org for plugin owners and committers since 2024-10-01 [S86]; required by owner policy on GitHub for all members. | [S86] |
| Changelog | readme.txt changelog lists security fixes as "Security:" lines without exploit detail. | — |

Who can override: nobody.

## 7. G4 — Payment readiness (before 1.0)

Applies to: WayForPay, installments, delivery (handles personal data and carrier keys), Assistant (signed write API).

| Check | Pass rule |
|---|---|
| Independent external security review | Done by a vendor that the owner chooses. All critical and high findings fixed and re-tested. Medium findings fixed or accepted by the owner in writing. |
| PCI scope note | readme.txt and docs state: payments use a full redirect to the provider's hosted page; the site never receives card data. PCI SSC removed requirements 6.4.3 and 11.6.1 from SAQ A in 2025 and added an eligibility criterion for embedded payment forms; FAQ 1588 says it does not apply to redirects [S60][S61]. The plugin does not claim PCI compliance for the merchant. |
| Secrets at rest | Encrypted with libsodium; key from `DEXTORA_ENCRYPTION_KEY` (wp-config) or derived from WP salts (ARCHITECTURE.md §9); `autoload` off; masked in UI (last 4 characters); never in REST responses, logs or support reports. |
| Rotation path | UI action "Replace secret"; support for two active secrets during rotation where the provider allows; documented steps per provider. |

Who can override: nobody.

## 8. G5 — After release

| Control | Rule | Source |
|---|---|---|
| Disclosure policy | `SECURITY.md` in the repo root: scope, how to report, response steps. Security contact: **owner decides** (placeholder). | — |
| Private vulnerability reporting | Turned on in GitHub for the public repo. | [S94] |
| wordpress.org path | Reporters may also use plugins@wordpress.org; the team may close a plugin until a fix ships, and does not file CVEs. | [S95] |
| Disclosure program | Enrol in Patchstack mVDP (free for plugin vendors, triage and CVE coordination) [S96]; optional: Wordfence vendor portal [S97]. Patchstack, Wordfence and WPScan are CVE CNAs [S98]. Owner decides. | [S96]–[S98] |
| Dependabot | Version and security updates for `composer`, `npm`, `github-actions`. | [S99] |
| Scheduled scans | Weekly: all G1 scanners on `main`, OSV-Scanner, ZAP baseline on the latest release. | — |
| Advisory process | Triage → private fix branch → GitHub security advisory → release → readme "Security:" line → CVE through the CNA. | — |
| Fix targets by severity | **Proposal for owner:** critical — next possible release, release blocks all other work; high — before the next feature release; medium — within the next two releases; low — backlog. No day numbers until the owner sets them. | — |

Who can override: nobody.

## 9. Secure coding rules

These rules apply to all code. Semgrep and PHPCS enforce most of them (G1).

1. **Capability + nonce on every state change.** Every admin form, AJAX action, `admin-post` action and REST route that changes data checks `current_user_can()` and a nonce. A nonce is not an authorisation check [S100].
2. **Sanitise in, escape out.** Sanitise input at the boundary (`sanitize_text_field`, `absint`, our typed sanitisers). Escape as late as possible with the function for the context (`esc_html`, `esc_attr`, `esc_url`, `wp_kses` with a strict allowlist) [S100].
3. **SQL.** Always `$wpdb->prepare()`. Table and column names come only from constants. Use `%i` for identifiers on WP ≥ 6.2 only behind a version check (UNVERIFIED need).
4. **No eval, no unserialize of external data.** Do not call `unserialize()` or `maybe_unserialize()` on request data, provider data or files. `maybe_unserialize()` calls `unserialize()` without `allowed_classes` [S101]. Use `json_decode()` with a depth limit.
5. **No remote code or assets.** No remote JS, CSS, fonts or images in admin. Front: only the provider script that is the service itself, disclosed in readme.txt (guideline 8 [S1]).
6. **Money is integer.** Amounts in minor units (`int`), currency code checked on every compare. Convert to the provider format only at the API boundary. No float compare.
7. **Timing-safe compare.** Signatures with `hash_equals( $known, $user )` (user value second) [S88].
8. **SSRF guard.** Every outbound URL that is not a fixed provider constant goes through `wp_safe_remote_*()`. This applies `wp_http_validate_url()`, which blocks private and link-local ranges and limits ports [S102]. Do not add hosts with `http_request_host_is_external`. Limit response size.
9. **File uploads (invoice logo, signature image, media).** Use the media library only. Check the type by content with `wp_check_filetype_and_ext()` and `wp_get_image_mime()` [S103]. Allow PNG and JPEG only. No SVG. Limit size and pixel dimensions.
10. **PDF and QR output.** Templates print only escaped values. dompdf runs with remote access, PHP and JavaScript off. Its `chroot` is a dedicated temporary folder that holds only the template and validated, re-encoded copies of the images; delete the folder after the render. No user HTML goes into a template. QR payloads are built from validated fields only.
11. **Rate limits on public endpoints.** Callback and download endpoints count failures per IP (transient or object cache). After the limit: HTTP 429 and a log line. Valid signed requests are never blocked.
12. **Redirects.** Use `wp_safe_redirect()` for internal targets. External provider URLs come only from provider responses over HTTPS and are checked against an allowlist of provider hosts.
13. **Errors.** Show the user a generic message and the request id. Put details in the log (redacted).
14. **Secrets.** Never in code, tests, fixtures, screenshots, issues or logs. Test credentials from public provider docs are referenced by link, not copied.
15. **Strict types.** `declare( strict_types = 1 );` in all new PHP files except templates. Typed properties and return types where PHP 7.4 allows.
16. **Download endpoints (invoices, exports, any generated file).**
    - Serve files only through a PHP endpoint. Never link the file path.
    - Guest access: a signed link `HMAC-SHA256( object id | object key | expiry )` with a module secret from the secrets store. Compare with `hash_equals()` [S88]. Reject an expired link. Make a fresh link on each page view.
    - Logged-in access: check ownership (for example `$order->get_customer_id() === get_current_user_id()`) or the staff capability. A nonce is not an access check.
    - Take the file path only from stored data. Resolve it with `realpath()` and require it inside the module folder. Refuse stream wrappers (`phar://`, `file://`).
    - Send `Content-Type` of the file, `Content-Disposition: attachment` with a sanitised file name, `X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store`.
    - Store files outside the web root when the host allows it. Else use a folder and file names with at least 128 random bits, not derived from object data, with `index.php`. Do not rely on `.htaccess` deny rules: Nginx ignores them. A diagnostics check requests a probe file directly and warns when the server serves it.
    - Count failed checks per IP (rule 11).
17. **CSV and spreadsheet exports.** Prefix with `'` every cell that starts with `=`, `+`, `-`, `@`, tab or CR. This blocks formula injection when the admin opens the file in a spreadsheet. Stream large exports in pages.
18. **Multisite.**
    - Catalog install, update and activation (network or per site): only for super admins. Install and update run only in network admin. A sub-site admin sees "Ask the network administrator".
    - Settings, secrets, log rows and generated files belong to one site. Read and write them only in the context of the current blog id. Never read options of another site.
    - Uninstall loops over all sites and deletes only the data of the plugin on each site.

## 10. Where each gate shows up

- [QUALITY.md](QUALITY.md) §4 CI matrix runs G1 on pull requests and G2 on tags.
- [../ROADMAP.md](../ROADMAP.md): every phase exit requires all gates for every plugin in that phase.
- [NEW-MODULE.md](NEW-MODULE.md): G0 is step 2 of a new module.
