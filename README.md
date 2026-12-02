# Digitalku Apps — Monorepo

Kumpulan aplikasi Laravel open source dari [Digitalku](https://www.digitalku.com): Siakad Kampus, Siakad Sekolah,
E-commerce, Berita, dan Web Desa. Semuanya dibangun di atas satu paket `core`.

## Struktur
```
core/        → digitalku-apps/core
apps/        → digitalku-apps/app-*
modules/     → digitalku-apps/module-*
themes/      → digitalku-apps/theme-*
tools/build/ → skrip rilis (tidak di-split)
docs/spec/   → spesifikasi
```
Setiap folder di-auto-split ke repo read-only di org GitHub `digitalku-apps` (lihat `split.json` dan
`.github/workflows/split.yml`). **Semua pengembangan, issue, dan pull request dilakukan di monorepo ini.**

## Rencana kerja
Lihat [`TODO.md`](TODO.md) untuk daftar pekerjaan per fase dan [`docs/spec/`](docs/spec/) untuk spesifikasi.

## Syarat development
- PHP 8.4+, Composer 2
- Node 22+, npm

## Mulai
```bash
# core
cd core && composer install && composer test

# app
cd apps/app-siakad-kampus
composer install          # core terhubung lewat symlink (path repository)
cp .env.example .env && php artisan key:generate
php artisan migrate
npm install && npm run dev
php artisan serve
```

## Perintah berguna
| Perintah | Fungsi |
|---|---|
| `tools/build/check.sh` | format + static analysis + test untuk core dan semua app |
| `tools/build/release.sh <app> <versi>` | buat zip rilis app |

## Atribusi
Credit **"Powered by Digitalku"** (tautan ke https://www.digitalku.com) wajib dipertahankan di footer setiap halaman web
sesuai syarat tambahan AGPL-3.0 Pasal 7(b). Mengubah atau menghapus credit membuat aplikasi menampilkan peringatan,
lalu berhenti melayani setelah 3 hari. Lihat [`LICENSE`](LICENSE) dan [`docs/spec/10-atribusi.md`](docs/spec/10-atribusi.md).

## Lisensi
AGPL-3.0-only + syarat atribusi Pasal 7(b).
