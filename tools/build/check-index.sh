#!/usr/bin/env bash
# Menjaga dokumentasi index/ tetap sesuai kode:
#  - setiap repo di split.json tercantum di index/README.md
#  - versi setiap app di index/README.md sama dengan apps/*/app.json
#  - versi terbaru setiap app tercatat di index/docs/18-version-matrix.md
#  - index/catalog.json: tiap app ada, `latest` = app.json, theme & screenshot sesuai folder, panduan ada
#  - index/schema/install.<app>.schema.json ada dan daftar theme-nya sama dengan folder theme
#  - panduan dua bahasa (index/guides/en dan /id): berkas sama di keduanya, dan tiap panduan app punya judul
#    "Setup order after installation" / "Urutan menyiapkan setelah instalasi" (dipakai panel hosting sebagai anchor)
#  - tiap theme punya screenshot.png
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
README="$ROOT/index/README.md"
MATRIX="$ROOT/index/docs/18-version-matrix.md"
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
    echo "✗ index/docs/18-version-matrix.md belum punya baris $name $version"; status=1
  fi
done

for f in "$ROOT"/index/guides/en/*.md; do
  [[ -f "$ROOT/index/guides/id/$(basename "$f")" ]] || { echo "✗ guides/id/$(basename "$f") belum ada (padanan guides/en)"; status=1; }
done
for f in "$ROOT"/index/guides/id/*.md; do
  [[ -f "$ROOT/index/guides/en/$(basename "$f")" ]] || { echo "✗ guides/en/$(basename "$f") belum ada (padanan guides/id)"; status=1; }
done

CATALOG="$ROOT/index/catalog.json"
if ! jq -e . "$CATALOG" >/dev/null 2>&1; then
  echo "✗ index/catalog.json tidak ada atau bukan JSON valid"; status=1
else
  for lang in en id; do
    general=$(jq -r --arg l "$lang" '.general_guide[$l].url // empty' "$CATALOG")
    if [[ -z "$general" ]]; then
      echo "✗ catalog.json: general_guide.$lang.url belum ada"; status=1
    elif [[ ! -f "$ROOT/index/guides/$lang/$(basename "$general")" ]]; then
      echo "✗ catalog.json: general_guide.$lang menunjuk berkas yang tidak ada: $(basename "$general")"; status=1
    fi
  done
  for json in "$ROOT"/apps/*/app.json; do
    name=$(jq -r '.name' "$json"); version=$(jq -r '.version' "$json"); short=${name#app-}
    entry=$(jq -c --arg n "$name" '.apps[] | select(.app == $n)' "$CATALOG")
    if [[ -z "$entry" ]]; then
      echo "✗ index/catalog.json belum memuat app $name"; status=1; continue
    fi
    latest=$(jq -r '.latest' <<<"$entry")
    [[ "$latest" == "$version" ]] || { echo "✗ catalog.json: latest $name = $latest, app.json = $version"; status=1; }
    [[ "$(jq -r '.release.tag' <<<"$entry")" == "v$version" ]] || { echo "✗ catalog.json: release.tag $name bukan v$version"; status=1; }

    # theme: folder theme-<app>/*/ = daftar di catalog = enum di schema
    folders=$(ls -d "$ROOT"/themes/theme-"$short"/*/ 2>/dev/null | xargs -n1 basename | sort | paste -sd, -)
    in_catalog=$(jq -r '[.themes[].name] | sort | join(",")' <<<"$entry")
    [[ "$folders" == "$in_catalog" ]] || { echo "✗ catalog.json: theme $name ($in_catalog) beda dengan folder themes/theme-$short ($folders)"; status=1; }
    schema="$ROOT/index/schema/install.$name.schema.json"
    if [[ ! -f "$schema" ]] || ! jq -e . "$schema" >/dev/null 2>&1; then
      echo "✗ index/schema/install.$name.schema.json tidak ada atau bukan JSON valid"; status=1
    else
      in_schema=$(jq -r '[.properties.theme.enum[]] | sort | join(",")' "$schema")
      [[ "$folders" == "$in_schema" ]] || { echo "✗ schema $name: enum theme ($in_schema) beda dengan folder theme ($folders)"; status=1; }
      key=$(jq -r '.install.answers_key' <<<"$entry")
      jq -e --arg k "$key" '.properties[$k]' "$schema" >/dev/null || { echo "✗ schema $name tidak punya bagian $key"; status=1; }
    fi
    for theme in $(tr ',' ' ' <<<"$folders"); do
      [[ -f "$ROOT/themes/theme-$short/$theme/screenshot.png" ]] || { echo "✗ themes/theme-$short/$theme/screenshot.png belum ada"; status=1; }
    done
    for shot in $(jq -r '.screenshots[].key' <<<"$entry"); do
      [[ -f "$ROOT/apps/$name/docs/screenshots/$shot.png" ]] || { echo "✗ catalog.json: screenshot $shot milik $name tidak ada di apps/$name/docs/screenshots"; status=1; }
    done
    # panduan dua bahasa: berkas ada, judul anchor seragam (dipakai panel hosting)
    for lang in en id; do
      guide=$(jq -r --arg l "$lang" '.guide[$l].url // empty' <<<"$entry")
      anchor=$(jq -r --arg l "$lang" '.guide[$l].quickstart_anchor // empty' <<<"$entry")
      heading=$([[ "$lang" == "en" ]] && echo "### Setup order after installation" || echo "### Urutan menyiapkan setelah instalasi")
      want_anchor=$([[ "$lang" == "en" ]] && echo "setup-order-after-installation" || echo "urutan-menyiapkan-setelah-instalasi")
      if [[ -z "$guide" ]]; then
        echo "✗ catalog.json: panduan $lang untuk $name belum ada"; status=1; continue
      fi
      guide_file="$ROOT/index/guides/$lang/$(basename "$guide")"
      if [[ "$guide" != *"/guides/$lang/"* || ! -f "$guide_file" ]]; then
        echo "✗ catalog.json: panduan $lang $guide tidak ada di index/guides/$lang/"; status=1
      elif ! grep -qxF "$heading" "$guide_file"; then
        echo "✗ guides/$lang/$(basename "$guide_file"): judul '$heading' hilang (anchor panel hosting)"; status=1
      fi
      [[ "$anchor" == "$want_anchor" ]] || { echo "✗ catalog.json: quickstart_anchor $lang $name harus $want_anchor"; status=1; }
    done
  done
fi

[[ $status -eq 0 ]] && echo "✓ index sesuai split.json dan app.json"
exit $status
