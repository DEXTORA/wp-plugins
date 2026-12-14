#!/usr/bin/env bash
# PHPStan level 10 on the security-critical code (SECURITY.md G1, QUALITY.md §2):
# - the Security, Http and Payments namespaces of every plugin (plugins/*/src/{Security,Http,Payments}),
# - every class file tagged with @security-critical.
# Usage: bin/phpstan-security.sh
set -euo pipefail

cd "$(dirname "$0")/.."

paths=()
for dir in plugins/*/src/Security plugins/*/src/Http plugins/*/src/Payments; do
	[ -d "$dir" ] && paths+=("$dir")
done
while IFS= read -r file; do
	paths+=("$file")
done < <(grep -rl --include='*.php' '@security-critical' plugins/*/src 2>/dev/null || true)

if [ "${#paths[@]}" -eq 0 ]; then
	echo "phpstan-security: no security-critical code yet, nothing to check at level 10."
	exit 0
fi

echo "phpstan-security: level 10 on ${#paths[@]} path(s)."
vendor/bin/phpstan analyse --no-progress --memory-limit=1G --level=10 "${paths[@]}"
