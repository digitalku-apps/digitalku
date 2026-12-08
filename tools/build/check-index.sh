#!/usr/bin/env bash
# Menjaga dokumentasi index/ tetap sesuai kode:
#  - setiap repo di split.json tercantum di index/README.md
#  - versi setiap app di index/README.md sama dengan apps/*/app.json
#  - versi terbaru setiap app tercatat di index/docs/18-matriks-versi.md
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
README="$ROOT/index/README.md"
MATRIX="$ROOT/index/docs/18-matriks-versi.md"
status=0

for repo in $(jq -r '.packages[].repo' "$ROOT/split.json"); do
  [[ "$repo" == "index" ]] && continue
  if ! grep -q "\[\`$repo\`\]" "$README"; then
    echo "✗ index/README.md belum mencantumkan repo $repo (split.json)"; status=1
  fi
done

for json in "$ROOT"/apps/*/app.json; do
  name=$(jq -r '.name' "$json")
  version=$(jq -r '.version' "$json")
  row=$(grep "\[\`$name\`\]" "$README" | head -1 || true)
  if [[ -z "$row" ]]; then
    echo "✗ index/README.md belum mencantumkan app $name"; status=1
  elif ! grep -q "| $version |" <<<"$row"; then
    echo "✗ index/README.md: versi $name bukan $version (app.json)"; status=1
  fi
  if ! grep -q "^| \`$name\` | $version |" "$MATRIX"; then
    echo "✗ index/docs/18-matriks-versi.md belum punya baris $name $version"; status=1
  fi
done

[[ $status -eq 0 ]] && echo "✓ index sesuai split.json dan app.json"
exit $status
