#!/usr/bin/env bash
# PHP syntax check (php -l) of all PHP files in the given paths with the current PHP binary.
# CI runs it on every PHP version of the matrix (QUALITY.md §4).
# Usage: bin/php-lint.sh <path>...
set -euo pipefail

if [ "$#" -eq 0 ]; then
	echo "Usage: $0 <path>..." >&2
	exit 2
fi

echo "php-lint: $(php -r 'echo PHP_VERSION;')"

failed=0
count=0
while IFS= read -r -d '' file; do
	count=$((count + 1))
	if ! output=$(php -d display_errors=1 -d error_reporting=-1 -l "$file" 2>&1); then
		echo "$output"
		failed=1
	fi
done < <(find "$@" -type f -name '*.php' \
	-not -path '*/vendor/*' -not -path '*/node_modules/*' -not -path '*/build/*' -print0)

echo "php-lint: ${count} file(s) checked."
exit "$failed"
