#!/usr/bin/env bash
# Jalankan format check, static analysis, dan test untuk core + semua app.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
status=0

run() {
  local dir="$1"; shift
  echo "▶ $(basename "$dir"): $*"
  (cd "$dir" && "$@") || status=1
}

run "$ROOT" tools/build/check-logical-css.sh
run "$ROOT/core" vendor/bin/pint --test
run "$ROOT/core" vendor/bin/phpstan analyse --memory-limit=1G --no-progress
run "$ROOT/core" vendor/bin/pest

for app in "$ROOT"/apps/*/; do
  run "$app" vendor/bin/pint --test
  run "$app" vendor/bin/pest
done

exit $status
