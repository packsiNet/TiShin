#!/usr/bin/env bash
set -euo pipefail

cd -- "$(dirname -- "$0")/.."
php_bin=${PHP_BIN:-php}

while IFS= read -r -d '' file; do
	"$php_bin" -l "$file"
done < <(find wp-content tests tools -name '*.php' -type f -print0)

while IFS= read -r -d '' file; do
	node --check "$file"
done < <(find wp-content tests \( -name '*.js' -o -name '*.cjs' \) -type f -print0)

bash -n tools/install-local.sh
