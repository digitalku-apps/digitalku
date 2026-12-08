# 18 — Matriks versi

Versi core, modul, dan theme yang dibundel di setiap rilis app. Baris teratas per app = rilis terbaru.
`tools/build/check-index.sh` (dijalankan CI) gagal bila versi di `app.json` belum punya baris di sini.

| App | Versi | Tanggal | Core | Modul | Theme | Catatan |
|---|---|---|---|---|---|---|
| `app-siakad-kampus` | 1.0.1 | 2026-12-04 | 0.1.0 | api, attendance, backup, feeder, import-export, installer, media, payment, seo, updater — semua 0.1.0 | theme-siakad-kampus 2.1.0 | Rilis publik pertama |
| `app-siakad-kampus` | 1.0.0 | 2026-12-04 | 0.1.0 | sama seperti 1.0.1 | theme-siakad-kampus 2.1.0 | Hanya build lokal, tidak diterbitkan |
| `app-ecommerce` | 1.0.0 | 2026-12-05 | 0.1.0 | api, backup, import-export, installer, media, payment, seo, shipping, updater — semua 0.1.0 | theme-ecommerce 1.1.0 | Rilis pertama |
| `app-berita` | 1.0.0 | 2026-12-08 | 0.1.0 | api, backup, import-export, installer, media, seo, updater — semua 0.1.0 | theme-berita 1.0.0 | Rilis pertama |
| `app-webdesa` | 1.0.0 | 2026-12-08 | 0.1.0 | api, backup, import-export, installer, media, seo, updater — semua 0.1.0 | theme-webdesa 1.0.0 | Rilis pertama |

## Cara memperbarui

Setiap kali merilis app, tambahkan baris di atas baris lama app itu. Ambil versi dari:
- core: `core/module.json`
- modul: `modules/module-*/module.json` (hanya modul di `composer.json` app)
- theme: `themes/theme-<app>/*/theme.json`

Perbarui juga kolom versi di tabel app pada [README](../README.md).

## Kompatibilitas

| Komponen | Didukung |
|---|---|
| PHP | 8.4, 8.5 |
| Laravel | 13.x (rencana 14) |
| MySQL / MariaDB | 8.0+ / 10.6+ |
| PostgreSQL | 14+ |
| SQLite | 3.35+ |
