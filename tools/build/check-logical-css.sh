#!/usr/bin/env bash
# Tolak kelas Tailwind fisik (kiri/kanan) di view. Pakai kelas logis (ms-, me-, ps-, pe-, start-, end-, text-start, ...) agar RTL benar.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
pattern='(^|[[:space:]"'"'"':])(-?m[lr]-|-?p[lr]-|-?left-|-?right-|text-left|text-right|border-[lr](-|[[:space:]"'"'"']|$)|rounded-[lr](-|[[:space:]"'"'"']|$)|rounded-[tb][lr]|float-left|float-right|scroll-[mp][lr]-)'
dirs=()
for d in "$ROOT"/core/resources/views "$ROOT"/modules/*/resources/views "$ROOT"/apps/*/resources/views "$ROOT"/themes; do
  [ -d "$d" ] && dirs+=("$d")
done
if matches=$(grep -rnoE --include='*.blade.php' "$pattern" "${dirs[@]}"); then
  echo "✗ Kelas Tailwind fisik ditemukan (pakai kelas logis):"
  echo "$matches"
  exit 1
fi
echo "✓ Tidak ada kelas Tailwind fisik"
