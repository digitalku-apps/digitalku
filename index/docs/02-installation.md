# 02 — Installation

A guide to installing an app on a server. For a development environment, see [04 — Development workflow](04-development-workflow.md).

## Server requirements

| Component | Version |
|---|---|
| PHP | 8.4+ with the extensions `bcmath, ctype, curl, dom, fileinfo, filter, gd, intl, mbstring, openssl, pdo, tokenizer, xml, zip` + a database PDO driver; recommended `opcache, imagick, exif`; `sodium` for release verification during updates |
| Database | MySQL 8.0+ / MariaDB 10.6+ / PostgreSQL 14+ / SQLite 3.35+ |
| Web server | Apache / Nginx / LiteSpeed, document root pointing to the `public/` folder |
| Cron | Recommended (without cron there is an automatic fallback) |

The installer checks these requirements itself and refuses to continue while any is red. The complete extension list for
one release (including those required by third-party packages, e.g. `exif`) is in that release's `.json` manifest.

## 1. Download

Take the latest release zip from the Releases page of the app repo, e.g.
[`app-webdesa/releases`](https://github.com/digitalku-apps/app-webdesa/releases). Each release contains:

| File | Purpose |
|---|---|
| `app-<name>-v<version>.zip` | The complete application (core, modules, `vendor/`, built assets) |
| `.zip.sha256` | Checksum |
| `.zip.sig` | Ed25519 signature |
| `.json` | Manifest (version, PHP & extension requirements; see below) |

Verify the checksum if you like: `shasum -a 256 -c app-webdesa-v1.0.0.zip.sha256`.

A hosting panel can use the manifest to reject an unsuitable server **before** extracting the zip:
```json
{
  "version": "1.0.1",
  "requires": {
    "php": "8.4",
    "extensions": ["bcmath", "ctype", "curl", "gd", "intl", "mbstring", "pdo", "zip", "…"],
    "pdo_drivers": ["pdo_mysql", "pdo_pgsql", "pdo_sqlite"]
  }
}
```
All `extensions` must be loaded; one of `pdo_drivers` is enough, matching the database in use. The extension list is taken
from the `ext-*` entries in the `composer.json` of core, modules, the app and the `vendor/` packages. Releases before
December 2026 do not list `bcmath, curl, gd, intl, pdo` or `pdo_drivers` yet.

## 2. Upload & point the domain

1. Extract the zip into a folder on the server (e.g. `/home/user/webdesa`).
2. Point the domain's document root to `…/webdesa/public`.
   - If the hosting cannot change the document root, the `.htaccess` in the root blocks `.env`, `storage/`, `vendor/`
     and forwards requests to `public/`; the installer also shows a warning.
3. Make sure `storage/` and `bootstrap/cache/` are writable by the web server.

## 3. Run the installer

### In the browser
Open `https://your-domain/install`. The steps:

1. Language
2. System requirements
3. Database (connection test, writes `.env`, generates `APP_KEY`)
4. Step-by-step migration
5. Email/SMTP (optional)
6. Super Admin
7. 2FA (optional, recommended)
8. Institution identity (name, logo, colour, time zone)
9. App-specific steps (e.g. academic year, store data, village identity, theme choice)
10. Demo data (yes/no, can be removed later)
11. Done: the cron line and the login link. The installer is then locked (`storage/installed.lock`).

The installer is failure-tolerant: if interrupted, open it again and it resumes from the last step.

### From the CLI
```bash
php artisan dk:install                      # interactive
php artisan dk:install:status               # show progress
```

### Non-interactive (hosting panel automation)
```bash
php artisan dk:install --answers=install.json --no-interaction
php artisan dk:install --answers=- --no-interaction < install.json   # answers via stdin
```
`--answers=-` reads the JSON from stdin, so the database and Super Admin passwords never have to be written to disk or
appear on the command line. Output and exit code are the same as in file mode.

Example `install.json`:
```json
{
  "locale": "id",
  "accept_license": true,
  "url": "https://desa.example.id",
  "database": { "driver": "mysql", "host": "localhost", "port": 3306, "database": "desa", "username": "desa", "password": "…", "prefix": "" },
  "admin": { "name": "Admin", "username": "admin", "email": "admin@example.id", "password": "…" },
  "identity": { "name": "Sukamaju", "timezone": "Asia/Jakarta", "primary_color": "#15803d" },
  "demo": false,
  "desa_identitas": { "jenis": "desa", "kecamatan": "…", "kabupaten": "…", "provinsi": "…", "kepala_desa": "…", "theme": "asri" }
}
```
App-specific sections (key = step name):

| App | Key | Required contents |
|---|---|---|
| Campus Academic System | `siakad_akademik` | `nama_pt`, `tahun`, `jenis` (`ganjil`/`genap`) |
| Online Store | `shop_toko` | `theme` (`classic`/`modern`/`minimal`) |
| News Portal | `news_media` | `theme` (`portal`/`magazine`/`minimal`) |
| Village Website | `desa_identitas` | `jenis` (`desa`/`kelurahan`), `theme` (`asri`/`modern`/`minimal`/`pesisir`/`tani`/`wisata`) |

The output is JSON (status per step, demo accounts if any, the cron line, `version`, `login_url`, `admin_url`). The answers-file schema of each app is in [`schema/`](../schema/); for hosting panels see [19 — Hosting panel integration](19-hosting-panel-integration.md). A missing section makes that step fail
with a clear message; run again after completing the file and the installer resumes.

Reinstall from scratch: `php artisan dk:install --force --confirm-name="<institution name>"` (deletes all data).

## 4. After installation

- **Cron** (recommended):
  ```
  * * * * * cd /path/app && php artisan schedule:run >> /dev/null 2>&1
  ```
  Without cron, the scheduler and queue run after the response is sent, at most once per minute.
- The first login is redirected to the **Health** page: fix whatever is still yellow/red (cron, SMTP, backup).
- Demo data can be removed at any time: the "Demo mode" banner → **Remove demo data**, or `php artisan dk:demo:remove`.
- Turn on 2FA for the Super Admin and Admins.
- Set up scheduled backups (Settings → Backup), preferably to S3/R2.
