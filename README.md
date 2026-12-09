# Digitalku Apps — Monorepo

A family of open-source Laravel applications from [Digitalku](https://www.digitalku.com): Campus Academic System (Siakad Kampus),
School Academic System (Siakad Sekolah), E-commerce, News, and Village Website (Web Desa). All are built on a single `core` package.

## Structure
```
core/        → digitalku-apps/core
apps/        → digitalku-apps/app-*
modules/     → digitalku-apps/module-*
themes/      → digitalku-apps/theme-*
index/       → digitalku-apps/index (documentation of the whole system, for humans & AI)
tools/build/ → release scripts (not split)
docs/spec/   → specifications (in Indonesian)
```
Every folder is auto-split to a read-only repo in the `digitalku-apps` GitHub org (see `split.json` and
`.github/workflows/split.yml`). **All development, issues and pull requests happen in this monorepo.**

## Documentation
Start from [`index/`](index/README.md): repository structure, installation, updates & releases, creating apps/modules/themes, owner tasks.
The documentation is in English; the [user guides](index/panduan/README.md) are available in English and Indonesian.

## Work plan
See [`TODO.md`](TODO.md) for the work list per phase and [`docs/spec/`](docs/spec/) for the specifications.

## Development requirements
- PHP 8.4+, Composer 2
- Node 22+, npm

## Getting started
```bash
# core
cd core && composer install && composer test

# an app
cd apps/app-siakad-kampus
composer install          # core is linked by symlink (path repository)
cp .env.example .env && php artisan key:generate
php artisan migrate
npm install && npm run dev
php artisan serve
```

## Useful commands
| Command | Purpose |
|---|---|
| `tools/build/check.sh` | format + static analysis + tests for core and all apps |
| `tools/build/release.sh <app> <version>` | build an app release zip |

## License
AGPL-3.0-only. See `LICENSE`.
