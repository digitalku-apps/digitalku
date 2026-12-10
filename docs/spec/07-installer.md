# 07 — Installer

Status: agreed · 2026-11-30
Location: `modules/module-installer/` · Used by all apps

## 1. Forms
| Form | For |
|---|---|
| **Web** `/install` | Manual installation through the browser |
| **Interactive CLI** `php artisan dk:install` | Servers with SSH |
| **Non-interactive CLI** `php artisan dk:install --answers=install.json` | Automation by our own hosting panel |

- There is no Softaculous/Installatron package.
- All three use the same step logic (the `InstallerStep` class); only the presentation differs.

## 2. Hosting assumptions
- Our own hosting **automatically points the document root to `public/`** for Laravel applications.
- A safety net in case it is installed without a `public/` document root:
  - The `.htaccess` at the root blocks access to `.env`, `storage/`, `vendor/`, etc., and forwards requests to `public/`.
  - The installer detects this situation (e.g. the URL contains `/public/`, or `/.env` is accessible) and shows a warning + a guide.

## 3. Steps
| # | Step | Content |
|---|---|---|
| 1 | Language | The installer language, which also becomes the application's default language |
| 2 | System requirements | Check PHP, extensions, folder permissions, PHP limits (see section 4). Red = cannot continue, yellow = warning |
| 3 | Database | Choose MySQL/MariaDB/PostgreSQL/SQLite → fill in credentials + table prefix (optional) → **test the connection** → write `.env` + generate `APP_KEY` |
| 4 | Migrations | Run the core, module, and app migrations **in stages** (see section 5) + base data (roles, permissions, default settings) |
| 5 | Email (optional) | SMTP + send test. Can be skipped. If filled in, email 2FA can be used from the start |
| 6 | Super Admin | Name, username, email, password |
| 7 | 2FA setup | Optional (can be skipped, recommended). TOTP, or email OTP if step 5 was filled in. Show the recovery codes |
| 8 | Identity | Institution name, address, logo, primary colour, time zone |
| 9 | Theme | Choose a frontend theme from the app's bundled themes |
| 10 | Demo data | Yes / no |
| + | App/module steps | Registered through `InstallerRegistry`, e.g. Siakad: academic year & active semester |
| 11 | Done | Summary, the cron command, a link to login. The installer is locked |

Extra steps from apps/modules are inserted by order (`after('identity')`, etc.).

## 4. System requirements
| Kind | Requirement |
|---|---|
| PHP | ≥ 8.4 |
| Required extensions | bcmath, ctype, curl, dom, fileinfo, filter, gd, intl, mbstring, openssl, pdo, tokenizer, xml, zip, + a DB driver (pdo_mysql / pdo_pgsql / pdo_sqlite) |
| Recommended extensions | opcache, imagick, exif |
| Writable folders | `storage/`, `bootstrap/cache/`, the root (for `.env`), `database/` (if SQLite) |
| PHP limits (warning) | `memory_limit` ≥ 256M, `max_execution_time` ≥ 60, `upload_max_filesize` ≥ 16M |
| Other | `proc_open`/`exec` (warning only, for backup & queue) |

The same checks are used by the **Health** page after installation.

## 5. Failure tolerant & resumable
- Each step runs in a separate request. Migrations are split per package (core, each module, the app) and run **one by one through AJAX**, so they do not hit the execution time limit of shared hosting.
- Progress is stored in `storage/dk-install/state.json`: the finished steps + non-secret answers. Passwords are not stored in this file.
- Opening `/install` again → **continues from the last unfinished step**.
- A **Start over** button: delete the progress, empty the application's tables (with confirmation), then return to step 1.
- A failed step shows a readable error message + a retry button. Technical details are written to `storage/logs/install.log`.

## 6. Security
- After completion: the `storage/installed.lock` file is created and `installed_at` is recorded in settings. All `/install` routes return 404.
- If `.env` contains `DK_INSTALL_TOKEN`, the web installer asks for that token before step 1. A hosting panel can fill it in automatically so nobody else can run the installer first.
- Reinstalling only through the CLI: `php artisan dk:install --force` with a confirmation by typing the institution name.

## 7. Demo data
- Each app (and module) provides its own `DemoSeeder`. Siakad example: 2 faculties, 4 study programmes, 20 lecturers, 200 students, schedules, KRS, grades.
- Demo accounts per role are created with random passwords shown in the done step.
- Every demo record is noted in the `dk_demo_records` table (model type + id).
- A **Delete demo data** button in Settings → System deletes all recorded records, with confirmation.
- A "Demo mode active" banner in the admin while demo data still exists.

## 8. Non-interactive CLI
```bash
php artisan dk:install --answers=install.json --no-interaction
php artisan dk:install --answers=- --no-interaction < install.json   # from stdin
```
`install.json`:
```json
{
  "locale": "id",
  "database": {
    "driver": "mysql",
    "host": "localhost",
    "port": 3306,
    "database": "kampus",
    "username": "kampus",
    "password": "rahasia",
    "prefix": ""
  },
  "admin": {
    "name": "Admin",
    "username": "admin",
    "email": "admin@kampus.ac.id",
    "password": "..."
  },
  "identity": {
    "name": "Universitas X",
    "timezone": "Asia/Jakarta",
    "primary_color": "#1d4ed8"
  },
  "theme": "modern",
  "demo": false
}
```
- JSON output (status + message per step) for the hosting panel to read.
- 2FA cannot be set up without interaction; this step is skipped and 2FA can be enabled later from the profile.
- The answers file contains passwords: the hosting panel must delete it after use.

## 9. After installation
### Scheduler & queue
| Condition | How it runs |
|---|---|
| Cron available | The installer shows the cron line: `* * * * * php /path/artisan schedule:run` |
| No cron | **Fallback:** the scheduler and queue run after the response is sent (when there is a request), at most once per minute, with a lock |

- Settings → System shows the status: when the scheduler last ran and which method is used.
- The default queue driver: `database`.

### First page
After the first login, the Super Admin is sent to **Health** to see what still needs fixing (cron, SMTP, backup).

## 10. CLI commands
| Command | Purpose |
|---|---|
| `dk:install` | Install (interactive / `--answers`) |
| `dk:install --force` | Reinstall |
| `dk:install:status` | View installation progress |
| `dk:demo:remove` | Delete demo data |
