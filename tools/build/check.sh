#!/usr/bin/env bash
# Jalankan format check, static analysis, dan test untuk core + semua modul + semua app.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
status=0

run() {
  local dir="$1"; shift
  echo "▶ $(basename "$dir"): $*"
  (cd "$dir" && "$@") || status=1
}

run "$ROOT" tools/build/check-logical-css.sh
run "$ROOT" tools/build/check-index.sh
run "$ROOT/core" vendor/bin/pint --test
run "$ROOT/core" vendor/bin/phpstan analyse --memory-limit=1G --no-progress
run "$ROOT/core" vendor/bin/pest

for module in "$ROOT"/modules/*/; do
  [[ -f "$module/composer.json" ]] || continue
  run "$module" vendor/bin/pint --test
  run "$module" vendor/bin/phpstan analyse --memory-limit=1G --no-progress
  run "$module" vendor/bin/pest
done

for app in "$ROOT"/apps/*/; do
  run "$app" vendor/bin/pint --test
  [[ -f "$app/phpstan.neon.dist" ]] && run "$app" vendor/bin/phpstan analyse --memory-limit=1G --no-progress
  run "$app" vendor/bin/pest
done

exit $status
