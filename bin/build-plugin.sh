#!/usr/bin/env bash
# Builds the wordpress.org zip of one plugin: dist/<slug>.zip with the folder <slug>/ inside.
# Ships only runtime files (QUALITY.md §6): no tests, dev configs, node_modules, source maps or
# repo-only folders. The JS source of the admin app ships next to the build (UI.md §1, guideline 4).
# Usage: bin/build-plugin.sh <slug>      (for example: bin/build-plugin.sh dextora)
# Needs: Node.js >= 22.22.2 with `npm ci` done, zip, rsync, php.
set -euo pipefail

cd "$(dirname "$0")/.."
root="$(pwd)"

slug="${1:-}"
if [[ ! "$slug" =~ ^dextora(-[a-z0-9-]{2,32})?$ ]]; then
	echo "Usage: bin/build-plugin.sh <slug>" >&2
	exit 2
fi

src="plugins/$slug"
[ -f "$src/$slug.php" ] || { echo "No plugin main file $src/$slug.php" >&2; exit 2; }

version="$(sed -n 's/^ \* Version:[[:space:]]*//p' "$src/$slug.php" | head -1 | tr -d '[:space:]')"
stable="$(sed -n 's/^Stable tag:[[:space:]]*//p' "$src/readme.txt" | head -1 | tr -d '[:space:]')"
if [ -z "$version" ] || [ "$version" != "$stable" ]; then
	echo "Version header ($version) and readme Stable tag ($stable) differ." >&2
	exit 1
fi

# 1. Admin app build (production mode; source maps are not shipped).
if [ -f "$src/admin/src/index.js" ]; then
	rm -rf "$src/build"
	npx --no-install wp-scripts build \
		--webpack-src-dir="$src/admin/src" \
		--output-path="$src/build"
	[ -f "$src/build/index.js" ] && [ -f "$src/build/index.asset.php" ] || {
		echo "Admin build output is missing." >&2
		exit 1
	}
fi

# 2. Strauss output must exist when the plugin has runtime Composer dependencies.
if [ -f "$src/composer.json" ] && grep -q '"strauss"' "$src/composer.json"; then
	[ -f "$src/vendor-prefixed/autoload.php" ] || {
		echo "Run php bin/strauss.php $src first (vendor-prefixed/ is missing)." >&2
		exit 1
	}
fi

# 3. Copy the shipped files.
stage="$(mktemp -d)"
trap 'rm -rf "$stage"' EXIT
mkdir -p "$stage/$slug"

rsync -a \
	--exclude='.DS_Store' \
	--exclude='*.map' \
	--exclude='/tests/' \
	--exclude='/translations/' \
	--exclude='/.wordpress-org/' \
	--exclude='/vendor/' \
	--exclude='/node_modules/' \
	--exclude='/composer.json' \
	--exclude='/composer.lock' \
	--exclude='/package.json' \
	--exclude='/package-lock.json' \
	--exclude='/README.md' \
	--exclude='/CHANGELOG.md' \
	--exclude='/phpunit*.xml*' \
	--exclude='/.*' \
	"$src/" "$stage/$slug/"

cp "$root/LICENSE" "$stage/$slug/license.txt"

# 4. Guard: nothing dev-only in the package.
bad="$(cd "$stage" && find "$slug" \( -name '*.map' -o -name 'node_modules' -o -name 'tests' -o -name '.git*' \
	-o -name 'phpunit*' -o -name '.wordpress-org' -o -name '*.zip' -o -name '.env*' -o -name 'composer.lock' \) -print)"
if [ -n "$bad" ]; then
	echo "Dev-only files in the package:" >&2
	echo "$bad" >&2
	exit 1
fi

while IFS= read -r -d '' file; do
	php -l "$file" >/dev/null || { echo "PHP syntax error: $file" >&2; exit 1; }
done < <(find "$stage/$slug" -name '*.php' -not -path '*/vendor-prefixed/*' -print0)

# 5. Zip with stable file order and no extra attributes.
mkdir -p dist
rm -f "dist/$slug.zip"
(cd "$stage" && find "$slug" -type f | LC_ALL=C sort | zip -q -X -@ "$root/dist/$slug.zip")

size="$(du -h "dist/$slug.zip" | cut -f1)"
count="$(unzip -Z1 "dist/$slug.zip" | wc -l | tr -d ' ')"
echo "Built dist/$slug.zip ($slug $version, $count files, $size)"
