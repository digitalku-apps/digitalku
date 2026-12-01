#!/usr/bin/env bash
# Buat zip rilis siap pasang untuk satu app.
#   tools/build/release.sh app-siakad-kampus 0.1.0
# Hasil: dist/<app>-v<versi>.zip + .sha256
# Isi zip: app + core + modul + theme (disalin, bukan symlink) + vendor/ produksi + aset hasil build.
set -euo pipefail

APP="${1:?nama app, mis. app-siakad-kampus}"
VERSION="${2:?versi, mis. 0.1.0}"
ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
SRC="$ROOT/apps/$APP"
WORK="$ROOT/build/$APP"
DIST="$ROOT/dist"
NAME="$APP-v$VERSION"

[[ -d "$SRC" ]] || { echo "App tidak ditemukan: $SRC"; exit 1; }

APP_VERSION="$(php -r "echo json_decode(file_get_contents('$SRC/app.json'))->version;")"
[[ "$APP_VERSION" == "$VERSION" ]] || { echo "Versi di app.json ($APP_VERSION) tidak sama dengan $VERSION"; exit 1; }

echo "▶ Menyiapkan folder build"
rm -rf "$WORK" && mkdir -p "$WORK/apps" "$DIST"
# Struktur relatif dipertahankan agar path repository ../../core tetap valid.
rsync -a --exclude vendor --exclude composer.lock "$ROOT/core/" "$WORK/core/"
rsync -a --exclude vendor --exclude composer.lock "$ROOT/modules/" "$WORK/modules/"
rsync -a --exclude vendor --exclude composer.lock "$ROOT/themes/" "$WORK/themes/"
rsync -a \
  --exclude vendor --exclude node_modules --exclude .env --exclude 'database/*.sqlite' \
  --exclude 'storage/logs/*' --exclude 'storage/framework/cache/data/*' \
  --exclude 'storage/framework/sessions/*' --exclude 'storage/framework/views/*' \
  --exclude 'public/hot' --exclude 'public/build' --exclude 'bootstrap/cache/*.php' \
  "$SRC/" "$WORK/apps/$APP/"

cd "$WORK/apps/$APP"

echo "▶ composer install (produksi, path repo disalin)"
COMPOSER_MIRROR_PATH_REPOS=1 composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist --no-scripts
php artisan package:discover --ansi

echo "▶ Build aset"
npm ci --include=dev --no-audit --no-fund
npm run build
rm -rf node_modules

echo "▶ Membersihkan file development"
rm -rf tests phpunit.xml .phpunit.cache AGENTS.md CLAUDE.md
find storage -type f ! -name .gitignore -delete

echo "▶ Membuat zip"
rm -f "$DIST/$NAME.zip"
zip -qr "$DIST/$NAME.zip" . -x '.git/*'
(cd "$DIST" && shasum -a 256 "$NAME.zip" > "$NAME.zip.sha256")

echo "✔ $DIST/$NAME.zip"
cat "$DIST/$NAME.zip.sha256"
