# 04 — Development workflow

## Requirements

- PHP 8.4+ (CI also tests 8.5), Composer 2
- Node 22+, npm (if your shell uses `NODE_ENV=production`, install with `npm install --include=dev`)
- Optional: MySQL/MariaDB/PostgreSQL to test drivers other than SQLite

## Setup

```bash
git clone https://github.com/digitalku-apps/digitalku.git && cd digitalku

# core
(cd core && composer install && vendor/bin/pest)

# an app
cd apps/app-webdesa
composer install                 # core, modules and themes are linked by symlink (path repositories)
cp .env.example .env && php artisan key:generate
npm install && npm run build     # or npm run dev
php artisan serve                # then open /install
```

Changes in `core/`, `modules/` or `themes/` take effect in every app immediately because of the symlinks.
Vite uses `preserveSymlinks: true`; the app CSS imports `vendor/digitalku-apps/core/resources/css/dk.css`.

If a `public/hot` file is left behind after `npm run dev` is stopped, delete it so pages stop looking for the Vite server.

## Quality checks

| Tool | Command per package |
|---|---|
| Format | `vendor/bin/pint` (`--test` to only check) |
| Static analysis | `vendor/bin/phpstan analyse` (Larastan level 6+) |
| Tests | `vendor/bin/pest` |
| Logical CSS (RTL) | `tools/build/check-logical-css.sh` |

All at once: `tools/build/check.sh` from the monorepo root.

Module tests use in-memory SQLite; for other drivers: `DK_TEST_DB=mysql|mariadb|pgsql` + `DB_*`.

## CI

`.github/workflows/ci.yml` runs jobs only for the packages that changed (`dorny/paths-filter`):
- core & modules: PHP 8.4 / 8.5
- apps: PHP 8.4 / 8.5 × SQLite / MySQL / MariaDB / PostgreSQL
- module-backup: dump/restore tests on MySQL, MariaDB, PostgreSQL

Code must be portable across all four databases (e.g. PostgreSQL rejects `FOR UPDATE` together with aggregate functions).

## Working rules

- **Specification first.** A large feature is written up in `docs/spec/NN-*.md`, decisions are recorded, then it is built.
- **Plan in `TODO.md`.** Tick items in the same commit as the work.
- **One commit = one complete step** with tests. Commit message: `<package>: <summary>` in Indonesian.
- **No new third-party dependencies** without the owner's approval. Check the license (it must be redistributable).
- Do not edit the split repos; all changes go through the monorepo.
- **Documentation:** `index/` and package READMEs are in English; a user guide change must be made in both `panduan/en/` and `panduan/id/`.

## Admin UI rules (mandatory)

- Our own UI kit: Blade + Livewire 4 + Alpine + Tailwind v4. **No Filament.**
- Add/edit forms = **right drawer**; only confirmation dialogs are centred modals.
- Every feature on a new page gets `data-help="…"` for the Help tour.
- More than 3 row actions → a single hamburger menu (dangerous actions at the bottom).
- Stat cards use solid colours; cards in one row do not share a colour.
- Uploads always give feedback (size limit; failure → toast). System errors always mention the support contact.
- CSS uses logical properties only (`margin-inline-start`, not `margin-left`) so RTL is correct.

## Multi-language

- All text goes through `__()`. Keys must exist in **id, en, ar** (parity is checked by a test in core; for apps run `dk:lang:missing`).
- Translatable content uses `spatie/laravel-translatable`.
- Non-default language URLs get a prefix (`/en/...`).

## Security

- Do not commit `.env`, keys, tokens or personal data. Third-party credentials (Feeder, Midtrans, Biteship) are stored
  encrypted in settings and never written to logs.
- Personal data (e.g. NIK) is stored encrypted and shown masked.
- Module admin routes automatically get `auth` + `dk.2fa` + `dk.locale`.
