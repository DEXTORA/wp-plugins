# CI: workflows, gates and required checks

This file lists the GitHub Actions workflows of the monorepo and the gate that each one implements.
Gate rules are in [SECURITY.md](SECURITY.md). The CI matrix plan is in [QUALITY.md §4](QUALITY.md#4-ci-matrix).

Status: phase 0 skeleton. Release and deploy workflows (G2, G3) come in phase 1.

## 1. Workflows

| Workflow | Trigger | Jobs (check names) | Gate |
|---|---|---|---|
| `.github/workflows/ci.yml` | pull request, push to `main`, weekly | `PHP lint (7.4, 8.1, 8.3, 8.4)`, `PHPUnit (7.4, 8.1, 8.3, 8.4)`, `Integration (wp-env)`, `POT up to date`, `PHPCS`, `PHPStan`, `Psalm taint`, `JS and CSS lint`, `Composer audit`, `npm audit`, `OSV-Scanner / osv-scan`, `License allowlist`, `Docs check`, `gitleaks`, `Suppressions and workflow lint`, `Gate proof` | G1; weekly run = G5 |
| `.github/workflows/codeql.yml` | pull request, push to `main`, weekly | `CodeQL (actions)`, `CodeQL (javascript-typescript)` | G1; weekly run = G5 |
| `.github/workflows/semgrep.yml` | pull request, push to `main`, weekly | `Semgrep` | G1; weekly run = G5 |
| `.github/workflows/dependency-review.yml` | pull request | `Dependency review` | G1 |
| `.github/dependabot.yml` | weekly | grouped PRs for `composer`, `npm`, `github-actions` | G5 |

## 2. What each check does

| Check | Tool and config | Fails when |
|---|---|---|
| PHP lint | `bin/php-lint.sh plugins` (`php -l`) | A PHP file has a syntax error on that PHP version. |
| PHPUnit | `phpunit.xml.dist`, PHPUnit 9.6 + Brain Monkey | A unit test fails, or a test is risky or gives a warning or deprecation. |
| PHPCS | `phpcs.xml.dist` → `packages/coding-standards/phpcs.xml` (WPCS 3, PHPCompatibilityWP `testVersion 7.4-`, security sniffs as errors, prefixes `dextora`/`Dextora`) | 1 error or 1 warning. |
| PHPStan | `phpstan.neon.dist` level 8 + `bin/phpstan-security.sh` level 10 on `plugins/*/src/{Security,Http,Payments}` and `@security-critical` files | 1 error. |
| Psalm taint | `psalm.xml`, tools in `packages/coding-standards/psalm/`, taint stubs in `packages/coding-standards/psalm/stubs/` | 1 error, including any `Tainted*` issue. |
| JS and CSS lint | `@wordpress/scripts` (`eslint.config.cjs`, stylelint) | 1 error or 1 warning. |
| Composer audit | `composer audit --locked` on every committed `composer.lock` | An advisory exists for a locked package. |
| npm audit | `npm audit --audit-level=high` | A high or critical advisory exists. |
| OSV-Scanner | reusable workflow, config `osv-scanner.toml` | A vulnerability is found that `osv-scanner.toml` does not list. |
| License allowlist | `bin/check-licenses.mjs` | A shipped package has a license outside the SECURITY.md G1 allowlist. |
| Docs check | `bin/check-user-docs.mjs` (Node, no dependencies), contract [../user/README.md](../user/README.md) | `docs/user/` breaks the contract: schema error in `platforms.json`, `module.json` or page frontmatter; a required page or a language counterpart is missing; a relative link or an image does not resolve; an image has no alt text; a description is longer than 160 characters; the `faq` list has a wrong shape; `TODO(` in a published page. |
| gitleaks | `bin/install-gitleaks.sh` (pinned CLI, SHA-256 check), `.gitleaks.toml` | A secret is found in the git history. |
| Suppressions and workflow lint | `bin/check-suppressions.php`, `bin/check-workflows.php`, actionlint | An inline ignore has no valid suppression id; a suppression expired; an action is not pinned by SHA; a job has no `permissions` or `timeout-minutes`. |
| Gate proof | `bin/gate-proof.sh` | A check does not block its fixture, or the real code does not pass. |
| Integration (wp-env) | `npx wp-env start`, then PHPUnit with `phpunit-integration.xml.dist` in the `tests-cli` container | A REST route has no real permission check, a role or nonce check fails, or uninstall deletes the wrong data. |
| POT up to date | `bin/check-pot.sh` (WP-CLI `i18n make-pot` from Composer) | `plugins/<slug>/languages/<slug>.pot` differs from a fresh run (creation date ignored). Fix: `composer make-pot`. |
| CodeQL | `security-extended` queries | Merge blocked by the ruleset code scanning rule (high or critical alert). |
| Semgrep | `p/php`, `p/wordpress`, `p/secrets`, `p/owasp-top-ten`, `p/github-actions`, `packages/coding-standards/semgrep/` | 1 finding at ERROR level. The job also proves that the DEXTORA rules block their fixture. |
| Dependency review | `actions/dependency-review-action` | A pull request adds a dependency with a high or critical vulnerability. |

## 3. Required status checks for the `main` ruleset

Add these names to the "Require status checks to pass" rule of the branch ruleset on `main`:

```text
PHP lint (7.4)
PHP lint (8.1)
PHP lint (8.3)
PHP lint (8.4)
PHPUnit (7.4)
PHPUnit (8.1)
PHPUnit (8.3)
PHPUnit (8.4)
PHPCS
PHPStan
Psalm taint
JS and CSS lint
Composer audit
npm audit
OSV-Scanner / osv-scan
License allowlist
Docs check
gitleaks
Suppressions and workflow lint
Gate proof
Integration (wp-env)
POT up to date
CodeQL (actions)
CodeQL (javascript-typescript)
Semgrep
Dependency review
```

Also add the rule "Require code scanning results": tool `CodeQL`, alerts "High or higher", security alerts "High or higher".

Do not add path filters at the workflow level. A required check that does not run stays "pending" and blocks the merge. Put per-plugin filters inside the jobs when the second plugin comes.

## 4. Gate proof (ROADMAP phase 0, exit criterion 4)

`tests/gate-fixtures/` holds one deliberately bad file for each check. `bin/gate-proof.sh` runs each tool on its fixture and expects a failure. Then it runs the tool on the real code and expects a pass.

- Run it locally: `composer gate-proof`. A missing tool gives SKIP.
- CI runs it with `GATE_PROOF_STRICT=1`: a missing tool or any SKIP fails the job. `bin/install-gitleaks.sh` and `bin/install-gate-tools.sh` install the pinned tools. `semgrep.yml` proves the DEXTORA Semgrep rules again.
- Normal runs exclude the fixtures: `phpcs.xml.dist`, `phpstan.neon.dist` and `psalm.xml` scan `plugins/` only; `eslint.config.cjs`, `.semgrepignore`, `.gitleaks.toml` and the CodeQL config ignore `tests/gate-fixtures/`.
- Fixture lock files end with `.fixture`. Thus the dependency graph, Dependabot and OSV-Scanner do not read them. The script copies them to a temporary folder.
- The fixtures are outside `plugins/`. Thus no plugin build contains them. `.gitattributes` marks them `export-ignore`.

Do not put a real secret in a fixture. The gitleaks fixture holds random test data.

## 5. Pins that Dependabot does not update

Update these by hand. Update the version and the hash together.

| Pin | File |
|---|---|
| gitleaks CLI version and SHA-256 | `bin/install-gitleaks.sh` |
| OSV-Scanner and actionlint versions and SHA-256, Semgrep image digest | `bin/install-gate-tools.sh` |
| Semgrep container image digest | `.github/workflows/semgrep.yml` |
| actionlint container image digest | `.github/workflows/ci.yml` (`policy` job) |

## 6. Local runs

| Command | Check |
|---|---|
| `composer lint:php` | PHP lint |
| `composer phpcs` | PHPCS |
| `composer phpstan` | PHPStan (levels 8 and 10) |
| `composer psalm` | Psalm taint (run `composer install --working-dir=packages/coding-standards/psalm` first; PHP ≥ 8.2) |
| `composer test` | PHPUnit |
| `npm run lint` | JS and CSS lint |
| `composer audit`, `npm audit --audit-level=high` | Dependency audits |
| `composer check:licenses` | License allowlist |
| `php bin/strauss.php plugins/<slug>` | Regenerate `plugins/<slug>/vendor-prefixed/` after a runtime dependency change (run `composer install --working-dir=packages/build/strauss` and `composer install --working-dir=plugins/<slug>` first; PHP ≥ 8.0). Commit the result. |
| `npm run check:docs` or `node bin/check-user-docs.mjs` | Docs check |
| `composer check:suppressions`, `composer check:workflows` | Suppressions and workflow lint |
| `composer gate-proof` | Gate proof |
| `composer check:pot`, `composer make-pot` | POT check, POT regeneration |

`@wordpress/scripts` and `@wordpress/env` need Node.js ≥ 22.22.2. `.wp-env.json` starts WordPress (latest), WooCommerce (latest stable) and the core plugin on PHP 8.3. Use `WP_ENV_PHP_VERSION=7.4` for the PHP 7.4 run. The CI job `Integration (wp-env)` runs the integration tests; e2e jobs come later.

### Integration tests

The integration tests (`plugins/*/tests/integration`, config `phpunit-integration.xml.dist`) need the WordPress test library. They run in the wp-env `tests-cli` container. The `tests` environment maps the repository to `wp-content/dextora-repo`. Docker must run.

```sh
composer install
npx wp-env start
npx wp-env run tests-cli --env-cwd=wp-content/dextora-repo vendor/bin/phpunit -c phpunit-integration.xml.dist
```

PHPStan excludes these tests, because no stubs exist for the WordPress test library.

## 7. Repository settings that CI needs

- CodeQL, OSV-Scanner SARIF upload and dependency review need GitHub code scanning and the dependency graph. These are free for public repositories only. On a private repository without GitHub Advanced Security, the OSV job skips the SARIF upload, and CodeQL and dependency review fail.
- gitleaks runs as the CLI. It needs no `GITLEAKS_LICENSE` secret.
