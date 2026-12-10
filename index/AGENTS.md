# AGENTS.md — guide for AI agents

This file is for AI agents (Claude Code, Codex, Cursor, etc.) working on the Digitalku Apps system.
For the full explanation, see [README.md](README.md) and the [docs/](docs/) folder.

## Core facts

- Source monorepo: `https://github.com/digitalku-apps/digitalku`. **Make every change there.**
  The `core`, `app-*`, `module-*`, `theme-*` and `index` repos are read-only splits; never commit to them.
- Stack: PHP 8.4+, Laravel 13, Livewire 4, Alpine, Tailwind v4, Pest, Larastan (level 6+), Pint.
- The database must stay portable: SQLite, MySQL 8, MariaDB 10.6+, PostgreSQL 14+.
- UI languages: id (default), en, ar (RTL). Documentation (`index/` and package READMEs) is written in English; the
  user guides in `guides/` exist in English (`guides/en/`) and Indonesian (`guides/id/`). Specifications in
  `docs/spec/` are in English. Commit messages are in Indonesian.
- Single-tenant, shared-hosting ready. Distribution is a complete zip (no Composer/Node on the server).

## Monorepo folder map

| Folder | Contents |
|---|---|
| `core/` | Package `digitalku-apps/core`, namespace `Digitalku\Core\` |
| `modules/module-{name}/` | Package `digitalku-module`, namespace `Digitalku\Modules\{Name}\` |
| `apps/app-{name}/` | Laravel project; domains in `app/{Domain}/` with providers extending `ModuleServiceProvider` |
| `themes/theme-{app}/{theme}/` | Frontend theme, no PHP |
| `docs/spec/` | Specifications; read the relevant spec before changing a feature |
| `tools/build/` | `check.sh`, `release.sh`, `sign.php` |
| `index/` | This documentation |
| `TODO.md` | Work plan per phase |

## Rules you must follow

1. **Modular**: a module depends only on core/other modules, never on an app. A theme never reads the database.
2. **Naming**: tables `dk_*` / `dk_{module}_*`; permissions `{package}.{resource}.{action}`; routes `dk.{package}.*`; views `{package}::`; commands `dk:*`.
3. **Admin UI**: our own UI kit (not Filament). Form = right drawer; confirmation = centred modal. Give every new feature
   `data-help`. More than 3 row actions → hamburger menu. Stat cards are solid and differently coloured. CSS uses logical properties only.
4. **Text** goes through `__()` with keys in id, en and ar at once (core has a parity test; in an app check with `dk:lang:missing`).
5. **Tests**: every change comes with a Pest test. Run Pint, Larastan and Pest for the changed package before committing.
6. **No new third-party dependencies** without the owner's approval.
7. **Themes**: every layout footer contains `<x-dk::credit />`; never remove or hide it.
8. **Package README**: description, screenshots (apps), requirements, and the license line `AGPL-3.0-only. See \`LICENSE\`.`
9. A change in usage or behaviour → update the related documents in `index/` in the same commit.
10. Large feature → write/update the spec in `docs/spec/` first, and ask the owner to decide any open choices.

## Security & privacy (non-negotiable)

- Never write the release signing key (`DK_SIGNING_KEY`), tokens (`SPLIT_TOKEN`), third-party credentials
  (Feeder, Midtrans, Biteship) or `.env` into files, commits, logs or output.
- If a user pastes a secret in the conversation: do not store it; recommend rotating it.
- Personal data (NIK, etc.) is encrypted in the database and shown masked. Demo data uses fictional data.
- Outward-facing actions (creating repos, changing org secrets/settings, publishing releases) only with explicit approval.

## Common tasks → documents

| Task | Document |
|---|---|
| Add a feature to an app | the app spec in `docs/spec/`, then [04](docs/04-development-workflow.md) |
| New app | [05-creating-an-app.md](docs/05-creating-an-app.md) |
| New module | [06-creating-a-module.md](docs/06-creating-a-module.md) |
| New theme | [07-creating-a-theme.md](docs/07-creating-a-theme.md) |
| Release | [03-updates-and-releases.md](docs/03-updates-and-releases.md) |
| CLI commands | [08-cli-reference.md](docs/08-cli-reference.md) |
| Things that need the owner | [09-owner-tasks.md](docs/09-owner-tasks.md) |
| Core API (permissions, menu, settings, tables, forms, widgets, notifications) | [10-api-core.md](docs/10-api-core.md) |
| Known errors | [11-troubleshooting.md](docs/11-troubleshooting.md) |
| Architecture & diagrams | [15-architecture.md](docs/15-architecture.md) |
| How to use an app (user's point of view) | [guides/](guides/README.md) |
| Domain terms | [17-glossary.md](docs/17-glossary.md) |
| After a release: update versions | index README + [18-version-matrix.md](docs/18-version-matrix.md) + `catalog.json` (`latest`, `release`) (checked by `tools/build/check-index.sh`) |
| Change installation answer keys (`dk:install --answers`) | `schema/install.<app>.schema.json` and [19](docs/19-hosting-panel-integration.md) |
| Hosting panel / one-click installation | [19-hosting-panel-integration.md](docs/19-hosting-panel-integration.md) |
| Change a user guide | edit **both** `guides/en/` and `guides/id/`; keep the heading `### Setup order after installation` / `### Urutan menyiapkan setelah instalasi` |

## Quick commands

```bash
tools/build/check.sh                                   # all checks
(cd apps/app-webdesa && vendor/bin/pest --filter=Surat) # targeted test
(cd core && vendor/bin/phpstan analyse --memory-limit=1G)
DK_SIGNING_KEY=… tools/build/release.sh app-webdesa 1.0.1
```
