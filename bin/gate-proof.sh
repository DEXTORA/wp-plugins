#!/usr/bin/env bash
# Gate proof (ROADMAP phase 0, exit criterion 4): every G1 check must FAIL on its
# deliberately bad fixture in tests/gate-fixtures/ and PASS on the real code.
#
# Usage: bin/gate-proof.sh
#
# Environment:
#   GATE_PROOF_STRICT=1           A missing tool or any SKIP is a failure (CI). Default: the check is skipped.
#   GATE_PROOF_OPTIONAL="a b"     Tools that may be missing even in strict mode.
#   GATE_PROOF_ONLINE=0           Skip the checks that need the network (audits, Semgrep packs).
#
# Exit code: 0 = every check that ran gave the expected result, 1 = otherwise.
set -uo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT" || exit 1

FIX="tests/gate-fixtures"
STRICT="${GATE_PROOF_STRICT:-0}"
OPTIONAL=" ${GATE_PROOF_OPTIONAL:-} "
ONLINE="${GATE_PROOF_ONLINE:-1}"
TMP="$(mktemp -d)"
LOG="$TMP/last.log"
trap 'rm -rf "$TMP"' EXIT

passed=0
failed=0
skipped=0
summary=()

record() { # status, check, detail
	summary+=("$(printf '%-5s %-22s %s' "$1" "$2" "$3")")
	case "$1" in
		OK) passed=$((passed + 1)) ;;
		FAIL) failed=$((failed + 1)) ;;
		SKIP) skipped=$((skipped + 1)) ;;
	esac
}

# have <check> <tool> <command>: true when the command exists; else records SKIP or FAIL.
have() {
	if command -v "$3" > /dev/null 2>&1 || [ -x "$3" ]; then
		return 0
	fi
	if [ "$STRICT" = "1" ] && [[ "$OPTIONAL" != *" $2 "* ]]; then
		record FAIL "$1" "tool \"$2\" not found (strict mode)"
	else
		record SKIP "$1" "tool \"$2\" not found"
	fi
	return 1
}

# expect_fail <check> <pattern|-> <command...>: the command must exit non-zero and print the pattern.
expect_fail() {
	local check="$1" pattern="$2"
	shift 2
	"$@" > "$LOG" 2>&1
	local code=$?
	if [ "$code" -eq 0 ]; then
		record FAIL "$check" "fixture was NOT blocked (exit 0)"
		sed 's/^/      /' "$LOG" | tail -n 15
	elif [ "$pattern" != "-" ] && ! grep -Eq -- "$pattern" "$LOG"; then
		record FAIL "$check" "blocked (exit $code) but without \"$pattern\""
		sed 's/^/      /' "$LOG" | tail -n 15
	else
		record OK "$check" "fixture blocked (exit $code)"
	fi
}

# expect_pass <check> <command...>: the command must exit zero.
expect_pass() {
	local check="$1"
	shift
	"$@" > "$LOG" 2>&1
	local code=$?
	if [ "$code" -eq 0 ]; then
		record OK "$check" "real code passes"
	else
		record FAIL "$check" "real code fails (exit $code)"
		sed 's/^/      /' "$LOG" | tail -n 25
	fi
}

PHPCS_STD="packages/coding-standards/phpcs.xml"
PSALM="packages/coding-standards/psalm/vendor/bin/psalm"

# 1. PHP lint.
if have php-lint php php; then
	expect_fail "php-lint" "Parse error|syntax error" bin/php-lint.sh "$FIX/php-lint"
	expect_pass "php-lint" bin/php-lint.sh plugins
fi

# 2. PHPCS security sniffs and PHP compatibility.
if have phpcs phpcs vendor/bin/phpcs; then
	expect_fail "phpcs:escape-output" "WordPress\.Security\.EscapeOutput" vendor/bin/phpcs -q -s --no-colors --standard="$PHPCS_STD" "$FIX/phpcs/unescaped-echo.php"
	expect_fail "phpcs:nonce" "WordPress\.Security\.NonceVerification" vendor/bin/phpcs -q -s --no-colors --standard="$PHPCS_STD" "$FIX/phpcs/missing-nonce.php"
	expect_fail "phpcs:prepared-sql" "WordPress\.DB\.PreparedSQL" vendor/bin/phpcs -q -s --no-colors --standard="$PHPCS_STD" "$FIX/phpcs/raw-sql.php"
	expect_fail "phpcs:php-compat" "PHPCompatibility\.FunctionUse\.RemovedFunctions" vendor/bin/phpcs -q -s --no-colors --standard="$PHPCS_STD" "$FIX/phpcompat/removed-function.php"
	expect_pass "phpcs" vendor/bin/phpcs -q --no-colors
fi

# 3. PHPStan level 8.
if have phpstan phpstan vendor/bin/phpstan; then
	# JSON output always carries the error identifier; the raw format does not in every environment.
	expect_fail "phpstan" '"identifier":"argument\.type"' vendor/bin/phpstan analyse --no-progress --memory-limit=1G --error-format=json -c phpstan.neon.dist "$FIX/phpstan/type-error.php"
	expect_pass "phpstan" composer --no-interaction phpstan
fi

# 4. Psalm taint analysis.
if have psalm psalm "$PSALM"; then
	expect_fail "psalm:tainted-html" "TaintedTextWithQuotes|TaintedHtml" "$PSALM" --no-cache --taint-analysis --output-format=compact "$FIX/psalm/tainted-html.php"
	expect_fail "psalm:tainted-sql" "TaintedSql" "$PSALM" --no-cache --taint-analysis --output-format=compact "$FIX/psalm/tainted-sql.php"
	expect_pass "psalm" "$PSALM" --no-cache --taint-analysis --output-format=compact
fi

# 5. PHPUnit.
if have phpunit phpunit vendor/bin/phpunit; then
	expect_fail "phpunit" "FAILURES" vendor/bin/phpunit --bootstrap tests/bootstrap-unit.php "$FIX/phpunit/FailingTest.php"
	expect_pass "phpunit" vendor/bin/phpunit
fi

# 6. JS lint (ESLint of @wordpress/scripts).
if have js-lint eslint node_modules/.bin/eslint; then
	expect_fail "js-lint" "no-unused-vars|no-eval" node_modules/.bin/eslint --no-ignore --config eslint.config.cjs "$FIX/js/bad.js"
	expect_pass "js-lint" npm run -s lint:js
fi

# 7. Secrets (gitleaks). The fixture folder has no .gitleaks.toml, so the default rules apply.
if have gitleaks gitleaks "${GITLEAKS_BIN:-gitleaks}"; then
	mkdir -p "$TMP/secrets" && cp "$FIX/secrets/"* "$TMP/secrets/"
	expect_fail "gitleaks" "generic-api-key" "${GITLEAKS_BIN:-gitleaks}" dir --no-banner --redact --verbose "$TMP/secrets"
	expect_pass "gitleaks" "${GITLEAKS_BIN:-gitleaks}" git --no-banner --redact --config .gitleaks.toml .
fi

# 8. Semgrep: DEXTORA rules (offline) and the registry packs (online).
if have semgrep semgrep semgrep; then
	mkdir -p "$TMP/semgrep" && cp "$FIX/semgrep/"* "$TMP/semgrep/"
	expect_fail "semgrep:dextora-rules" "dextora-no-unserialize" semgrep scan --metrics=off --error --severity ERROR --config packages/coding-standards/semgrep/ "$TMP/semgrep"
	if [ "$ONLINE" = "1" ]; then
		expect_pass "semgrep" semgrep scan --metrics=off --error --severity ERROR --config p/php --config p/wordpress --config p/secrets --config p/owasp-top-ten --config p/github-actions --config packages/coding-standards/semgrep/ .
	else
		expect_pass "semgrep" semgrep scan --metrics=off --error --severity ERROR --config packages/coding-standards/semgrep/ .
	fi
fi

# 9. License allowlist.
if have licenses node node; then
	mkdir -p "$TMP/licenses" && cp "$FIX/licenses/composer.lock.fixture" "$TMP/licenses/composer.lock"
	expect_fail "licenses" "acme/closed-sdk" node bin/check-licenses.mjs "$TMP/licenses/composer.lock"
	expect_pass "licenses" node bin/check-licenses.mjs
fi

# 10. Dependency audits. Fixture lock files carry a .fixture suffix, so the dependency graph,
# Dependabot and OSV-Scanner never read them in a normal run.
mkdir -p "$TMP/audit"
for f in composer.json composer.lock package.json package-lock.json; do
	cp "$FIX/audit/$f.fixture" "$TMP/audit/$f"
done
if [ "$ONLINE" != "1" ]; then
	record SKIP "composer-audit" "GATE_PROOF_ONLINE=0"
	record SKIP "npm-audit" "GATE_PROOF_ONLINE=0"
	record SKIP "osv-scanner" "GATE_PROOF_ONLINE=0"
else
	if have composer-audit composer composer; then
		expect_fail "composer-audit" "guzzlehttp/psr7" composer --no-interaction audit --locked --working-dir="$TMP/audit"
		expect_pass "composer-audit" composer --no-interaction audit --locked
	fi
	if have npm-audit npm npm; then
		expect_fail "npm-audit" "lodash" npm audit --package-lock-only --audit-level=high --prefix "$TMP/audit"
		expect_pass "npm-audit" npm audit --audit-level=high
	fi
	if have osv-scanner osv-scanner osv-scanner; then
		expect_fail "osv-scanner" "guzzlehttp/psr7" osv-scanner scan source --lockfile "$TMP/audit/composer.lock"
		expect_pass "osv-scanner" osv-scanner scan source --lockfile composer.lock --lockfile package-lock.json --lockfile packages/coding-standards/psalm/composer.lock
	fi
fi

# 11. Inline ignores need a suppression id (SECURITY.md §1).
if have suppressions php php; then
	expect_fail "suppressions" "without a suppression id" php bin/check-suppressions.php "$FIX/suppressions"
	expect_pass "suppressions" php bin/check-suppressions.php
fi

# 12. Workflow lint: SHA pins, permissions, timeouts, no pull_request_target.
if have workflow-lint php php; then
	expect_fail "workflow-lint" "not pinned to a full commit SHA" php bin/check-workflows.php "$FIX/workflows/unpinned.yml"
	expect_pass "workflow-lint" php bin/check-workflows.php
fi
if have actionlint actionlint actionlint; then
	expect_fail "actionlint" "untrusted" actionlint -no-color "$FIX/workflows/unpinned.yml"
	expect_pass "actionlint" actionlint -no-color
fi

echo
echo "Gate proof summary (OK = expected result):"
printf '%s\n' "${summary[@]}"
echo
echo "Result: ${passed} OK, ${failed} FAIL, ${skipped} SKIP."
echo "Not provable locally: CodeQL and dependency review (GitHub-hosted only)."

if [ "$STRICT" = "1" ] && [ "$skipped" -gt 0 ]; then
	echo "Strict mode: ${skipped} SKIP result(s) are not allowed."
	exit 1
fi

[ "$failed" -eq 0 ]
