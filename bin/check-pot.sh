#!/usr/bin/env bash
# Fails when a plugin POT file is out of date (I18N.md). Compares a fresh make-pot run
# with the committed file; the creation date and generator lines are ignored.
# Usage: bin/check-pot.sh            (check)
#        bin/check-pot.sh --write    (regenerate)
set -euo pipefail

cd "$(dirname "$0")/.."

mode="${1:-check}"
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT
status=0

for dir in plugins/*/; do
	slug="$(basename "$dir")"
	pot="${dir}languages/${slug}.pot"
	[ -f "${dir}${slug}.php" ] || continue

	if [ "$mode" = "--write" ]; then
		mkdir -p "${dir}languages"
		vendor/bin/wp i18n make-pot "$dir" "$pot" --domain="$slug" --exclude=tests,vendor,node_modules,build --quiet
		echo "Wrote $pot"
		continue
	fi

	vendor/bin/wp i18n make-pot "$dir" "$tmp/$slug.pot" --domain="$slug" --exclude=tests,vendor,node_modules,build --quiet
	if [ ! -f "$pot" ]; then
		echo "Missing $pot. Run: composer make-pot" >&2
		status=1
		continue
	fi
	if ! diff -u \
		<(grep -vE '^"(POT-Creation-Date|X-Generator):' "$pot") \
		<(grep -vE '^"(POT-Creation-Date|X-Generator):' "$tmp/$slug.pot") >"$tmp/$slug.diff"; then
		echo "$pot is out of date. Run: composer make-pot" >&2
		head -40 "$tmp/$slug.diff" >&2
		status=1
	else
		echo "OK   $pot"
	fi
done

exit "$status"
