# 19 — Hosting panel integration

For hosting platforms that install Digitalku apps with one click (e.g. digihost) through
`php artisan dk:install --answers=- --no-interaction`. This page collects everything that can be relied on
and where to find it. A change to the contracts below must be mentioned in the release notes.

## Supported flow

1. Read [`catalog.json`](../catalog.json) for the list of apps, latest versions, screenshots, themes and links to the guides.
2. Download the release assets (`app-<name>-v<version>.zip`, `.sha256`, `.sig`, `.json`) once per server; verify the sha256 and the Ed25519 signature.
3. Read the `.json` manifest and reject a server whose PHP or extensions do not match **before** installing (see [02](02-installation.md#1-download)).
4. Write a `.env` containing a random `DK_INSTALL_TOKEN` before the extraction finishes, so `/install` cannot be opened by anyone else.
5. Extract the zip into the site folder (document root = `public/`).
6. Validate the customer's form against [`schema/install.<app>.schema.json`](../schema/), then run:
   ```bash
   php artisan dk:install --answers=- --no-interaction < answers.json
   ```
   The answers contain passwords, so send them through stdin (a pipe), not through a file or a command-line argument.
7. Read the JSON output (below), install the cron from `cron`, and show `login_url`, `demo_accounts` and the guide.

## Contracts that are maintained

| Contract | Contents |
|---|---|
| Output of `dk:install --answers` | JSON on stdout. Success (exit 0): `status: "ok"`, `steps[]`, `demo_accounts[]`, `cron`, `version`, `login_url`, `admin_url`. Failure (exit 1): `status: "failed"` and the failing step in `steps[]`. A failure before any step starts (already installed, invalid answers) only contains `status` and `message`. |
| Resuming | Installation is failure-tolerant: run again with the same answers and finished steps are skipped (`status: "done"`). |
| Manifest extensions | `requires.extensions`: all are required. `requires.pdo_drivers`: one is enough, matching the database. Releases before December 2026 do not list `bcmath, curl, gd, intl, pdo` or `pdo_drivers` yet. |
| `.env` | `EnvWriter` keeps existing keys (e.g. `DK_INSTALL_TOKEN`). |
| Locking | `storage/installed.lock` exists once installed; `/install` answers 404. |
| Release assets | `app-<name>-v<version>.{zip,zip.sha256,zip.sig,json}` and one fixed Ed25519 public key. |
| Theme | The theme choice lives in the app section (`catalog.json` → `install.theme_field`, e.g. `desa_identitas.theme`). A top-level `theme` key is optional; when present, it wins. |
| Guide files | Panels read guide URLs from `catalog.json` (`general_guide.<lang>.url` for the general admin guide, `apps[].guide.<lang>.url` per app) and must not hard-code file names. The files are `guides/{en,id}/00-general-admin.md`, `berita.md`, `ecommerce.md`, `siakad-kampus.md`, `webdesa.md`. Renaming one is a contract change and is mentioned in the release notes (the general guide was `00-umum-admin.md` before December 2026). |
| Guide anchor | Every app guide has the heading `### Setup order after installation` (English, anchor `#setup-order-after-installation`) and `### Urutan menyiapkan setelah instalasi` (Indonesian, anchor `#urutan-menyiapkan-setelah-instalasi`); guarded by `tools/build/check-index.sh`. |

## Status of an installed site

```bash
php artisan dk:about --json
```
```json
{
  "app": "app-webdesa", "title": "Web Desa", "version": "1.0.0", "core": "0.1.0",
  "installed": true, "demo": true,
  "php": "8.4.1", "laravel": "13.0.0",
  "theme": { "title": "Asri", "version": "1.0.0" },
  "modules": [ { "name": "media", "version": "0.1.0", "enabled": true } ]
}
```
`demo` is `true` while demo data still exists. This command does not use the network and needs no login.

## `catalog.json`

One file for all apps, versioned through `schema_version`. The top-level `general_guide` holds the URL of the general admin guide per language (`en`, `id`). Each entry of `apps[]`:

| Key | Contents |
|---|---|
| `app`, `title`, `tagline`, `description`, `category`, `features[]` | Two-language text (`id`, `en`) |
| `latest`, `release` | Latest version, tag, asset names and `download_base` |
| `screenshots[]` | `key`, `url`, `kind` (`public`/`admin`/`mobile`), `caption` |
| `themes[]` | `name`, `version`, `title`, `description`, `screenshot` |
| `admin_path` | Default admin prefix (`DK_ADMIN_PREFIX`) |
| `guide` | Per language (`en`, `id`): `url` of the guide and `quickstart_anchor` |
| `install` | `answers_key` (app-specific section), `theme_field`, `answers_schema`, `docs` |

App screenshots are taken from `main` of the app repo (`docs/screenshots/`), because older release tags were created before the
screenshots were added; theme screenshots come from `main` of the theme repo. Sizes: theme screenshots **1200×900** (spec 05), app
desktop screenshots 1440×900, phone 390×844, PNG.

## Guarded automatically

`tools/build/check-index.sh` (run by CI) fails when: an app is missing from `catalog.json` or its `latest` differs
from `app.json`; the theme list in the catalog or the schema enum differs from the `themes/` folders; a theme has no
`screenshot.png`; a screenshot in the catalog does not exist in `apps/*/docs/screenshots/`; a guide's anchor heading is missing in either language; `general_guide` is missing or points to a file that does not exist.

When releasing an app, update `latest` and `release` in `catalog.json` in the same commit as `app.json`.
If a release adds a required key to the installation answers, change its schema in the same commit.
