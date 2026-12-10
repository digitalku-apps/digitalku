#!/usr/bin/env bash
# Buat zip rilis siap pasang untuk satu app.
#   tools/build/release.sh app-siakad-kampus 0.1.0
# Hasil: dist/<app>-v<versi>.zip + .sha256 + .sig (jika DK_SIGNING_KEY ada) + .json (manifest)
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
  --exclude 'public/hot' --exclude 'public/build' --exclude 'bootstrap/cache/*.php' --exclude docs/screenshots \
  "$SRC/" "$WORK/apps/$APP/"

cd "$WORK/apps/$APP"

echo "▶ composer install (produksi, path repo disalin)"
COMPOSER_MIRROR_PATH_REPOS=1 composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist --no-scripts
CACHE_STORE=array php artisan package:discover --ansi  # belum ada database saat build

echo "▶ Build aset"
npm ci --include=dev --no-audit --no-fund
npm run build
rm -rf node_modules

echo "▶ Membersihkan file development"
rm -rf tests phpunit.xml .phpunit.cache AGENTS.md CLAUDE.md .claude .ai .mcp.json boost.json phpstan.neon.dist
# Tes dan dokumentasi paket Digitalku tidak dipakai saat berjalan (fixture tes berisi file PHP; mengurangi jumlah file di shared hosting).
rm -rf vendor/digitalku-apps/*/tests vendor/digitalku-apps/*/docs
# Pasang produksi: installer menyalin .env.example menjadi .env, jadi jangan tinggalkan mode development.
sed -i.bak -E 's/^APP_ENV=.*/APP_ENV=production/; s/^APP_DEBUG=.*/APP_DEBUG=false/' .env.example && rm -f .env.example.bak
find storage -type f ! -name .gitignore -delete

echo "▶ Membuat zip"
rm -f "$DIST/$NAME.zip"
zip -qr "$DIST/$NAME.zip" . -x '.git/*'
(cd "$DIST" && shasum -a 256 "$NAME.zip" > "$NAME.zip.sha256")

echo "▶ Manifest (syarat versi ini, dibaca module-updater dan panel hosting)"
php -r '
$app = json_decode(file_get_contents("composer.json"), true);
$php = ltrim((string) ($app["require"]["php"] ?? "8.4"), "^>=~ ");
$installed = json_decode(file_get_contents("vendor/composer/installed.json"), true);
$packages = array_merge([$app], $installed["packages"] ?? $installed);
// Paket Digitalku dibaca dari composer.json yang disalin, bukan dari composer.lock app yang bisa tertinggal.
foreach (glob("vendor/digitalku-apps/*/composer.json") as $file) {
    $packages[] = json_decode(file_get_contents($file), true);
}
$ext = [];
foreach ($packages as $pkg) {
    foreach (array_keys($pkg["require"] ?? []) as $req) {
        if (str_starts_with($req, "ext-")) { $ext[] = strtolower(substr($req, 4)); }
    }
}
$ext = array_values(array_unique($ext)); sort($ext);
echo json_encode(["version" => $argv[1], "requires" => [
    "php" => $php,
    "extensions" => $ext,
    // Minimal satu driver PDO, sesuai database yang dipakai.
    "pdo_drivers" => ["pdo_mysql", "pdo_pgsql", "pdo_sqlite"],
]], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), PHP_EOL;
' "$VERSION" > "$DIST/$NAME.json"

if [[ -n "${DK_SIGNING_KEY:-}" ]]; then
  echo "▶ Tanda tangan rilis"
  php "$ROOT/tools/build/sign.php" sign "$DIST/$NAME.zip"
else
  echo "⚠ DK_SIGNING_KEY kosong: zip TIDAK ditandatangani (updater akan menolaknya)"
fi

echo "✔ $DIST/$NAME.zip"
cat "$DIST/$NAME.zip.sha256"
echo "Unggah ke GitHub Release v$VERSION: $NAME.zip, $NAME.zip.sha256, $NAME.zip.sig, $NAME.json"
