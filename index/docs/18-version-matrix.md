# 18 — Version matrix

The core, module and theme versions bundled in each app release. The top row per app = the latest release.
`tools/build/check-index.sh` (run by CI) fails when the version in `app.json` has no row here.

| App | Version | Date | Core | Modules | Theme | Notes |
|---|---|---|---|---|---|---|
| `app-siakad-kampus` | 1.0.4 | 2026-12-11 | 0.1.0 | same as 1.0.3 | theme-siakad-kampus 2.1.0 | Sidebar admin shows the logo icon with the app name; refreshed theme logos, language switch and header photos; updated README and guide screenshots |
| `app-siakad-kampus` | 1.0.3 | 2026-12-10 | 0.1.0 | same as 1.0.2 | theme-siakad-kampus 2.1.0 | Production .env.example, https login/admin URLs, smaller zip (no package tests/docs) |
| `app-siakad-kampus` | 1.0.2 | 2026-12-10 | 0.1.0 | same as 1.0.1 | theme-siakad-kampus 2.1.0 | New themes portal, executive, admission; installer links public/storage reliably |
| `app-siakad-kampus` | 1.0.1 | 2026-12-04 | 0.1.0 | api, attendance, backup, feeder, import-export, installer, media, payment, seo, updater — all 0.1.0 | theme-siakad-kampus 2.1.0 | First public release |
| `app-siakad-kampus` | 1.0.0 | 2026-12-04 | 0.1.0 | same as 1.0.1 | theme-siakad-kampus 2.1.0 | Local build only, not published |
| `app-ecommerce` | 1.0.4 | 2026-12-11 | 0.1.0 | same as 1.0.2 | theme-ecommerce 1.1.0 | Catalogue-first home with category sidebar (left, right or none per theme); sidebar admin shows the logo icon with the app name; updated README and guide screenshots |
| `app-ecommerce` | 1.0.2 | 2026-12-10 | 0.1.0 | same as 1.0.1 | theme-ecommerce 1.1.0 | Production .env.example, https login/admin URLs, smaller zip (no package tests/docs) |
| `app-ecommerce` | 1.0.1 | 2026-12-10 | 0.1.0 | same as 1.0.0 | theme-ecommerce 1.1.0 | New themes atelier, voltage, pasar, bloom, nest; installer links public/storage reliably |
| `app-ecommerce` | 1.0.0 | 2026-12-05 | 0.1.0 | api, backup, import-export, installer, media, payment, seo, shipping, updater — all 0.1.0 | theme-ecommerce 1.1.0 | First release |
| `app-berita` | 1.0.4 | 2026-12-11 | 0.1.0 | same as 1.0.3 | theme-berita 1.0.0 | Sidebar admin shows the logo icon with the app name; refreshed theme logos, language switch and header photos; updated README and guide screenshots |
| `app-berita` | 1.0.3 | 2026-12-11 | 0.1.0 | same as 1.0.2 | theme-berita 1.0.0 | New themes ledger, arena, lokal |
| `app-berita` | 1.0.2 | 2026-12-10 | 0.1.0 | same as 1.0.1 | theme-berita 1.0.0 | Production .env.example, https login/admin URLs, smaller zip (no package tests/docs) |
| `app-berita` | 1.0.1 | 2026-12-10 | 0.1.0 | same as 1.0.0 | theme-berita 1.0.0 | New themes pulse, harian, sorot; installer links public/storage reliably |
| `app-berita` | 1.0.0 | 2026-12-08 | 0.1.0 | api, backup, import-export, installer, media, seo, updater — all 0.1.0 | theme-berita 1.0.0 | First release |
| `app-webdesa` | 1.0.4 | 2026-12-11 | 0.1.0 | same as 1.0.3 | theme-webdesa 1.0.0 | Compact navbar with a "More" menu; tidier contact, government, announcements and events pages; sidebar admin shows the logo icon with the app name; updated README and guide screenshots |
| `app-webdesa` | 1.0.3 | 2026-12-11 | 0.1.0 | same as 1.0.2 | theme-webdesa 1.0.0 | New themes pesisir, tani, wisata |
| `app-webdesa` | 1.0.2 | 2026-12-10 | 0.1.0 | same as 1.0.1 | theme-webdesa 1.0.0 | Production .env.example, https login/admin URLs, smaller zip (no package tests/docs) |
| `app-webdesa` | 1.0.1 | 2026-12-10 | 0.1.0 | same as 1.0.0 | theme-webdesa 1.0.0 | Installer links public/storage reliably |
| `app-webdesa` | 1.0.0 | 2026-12-08 | 0.1.0 | api, backup, import-export, installer, media, seo, updater — all 0.1.0 | theme-webdesa 1.0.0 | First release |

## How to update

Every time you release an app, add a row above that app's older rows. Take the versions from:
- core: `core/module.json`
- modules: `modules/module-*/module.json` (only the modules in the app's `composer.json`)
- theme: `themes/theme-<app>/*/theme.json`

Also update the version column in the app table of the [README](../README.md), and `latest`/`release` in [`catalog.json`](../catalog.json).

## Compatibility

| Component | Supported |
|---|---|
| PHP | 8.4, 8.5 |
| Laravel | 13.x (14 planned) |
| MySQL / MariaDB | 8.0+ / 10.6+ |
| PostgreSQL | 14+ |
| SQLite | 3.35+ |
