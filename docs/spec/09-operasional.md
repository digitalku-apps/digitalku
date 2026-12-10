# 09 — Operational Features

Status: agreed · 2026-12-01

| Feature | Location |
|---|---|
| Storage (local disk / S3 / R2) | `core` |
| Audit log | `core` |
| Notifications & SMTP | `core` |
| Health check | `core` |
| Maintenance mode | `core` |
| Log viewer | `core` |
| Backup & restore | `module-backup` |
| Self-update | `module-updater` |
| Media manager | `module-media` |
| Import / export | `module-import-export` |
| API | `module-api` |

---

## 1. Storage (used by backup & media)
- Settings → **Storage**: the list of disks.
  - **Local** (built in, always present)
  - **Amazon S3**
  - **Cloudflare R2**
  - **Other S3-compatible** (MinIO, Wasabi, etc.)
- Fields per disk: name, endpoint, region, bucket, access key, secret key (encrypted), path prefix.
- A **Test connection** button (write, read, delete a test file).
- Backup and media each choose their destination disk.
- Package: `league/flysystem-aws-s3-v3` (R2 uses the S3 API).

## 2. Audit log
- Basis: `spatie/laravel-activitylog`.
- Recorded: the user (and impersonator), action, object, old → new values, IP, user agent, time.
- Automatic for models that use the `Auditable` trait, plus system events: login/failed login, 2FA, settings, roles, modules, backup, restore, update, impersonate.
- Sensitive values (passwords, secrets, tokens) are **never recorded**, only "changed".
- Page: a table with filters (user, module, action, date range), change details in a drawer (diff), export.
- **Retention: configurable, default 365 days.** Older data is **deleted automatically** by the daily scheduler. A "keep forever" option is available.
- The audit log cannot be edited or deleted manually from the UI.

## 3. Notifications & SMTP
### Channels
| Channel | Notes |
|---|---|
| In-app | the bell in the topbar, an "All notifications" page |
| Email | needs SMTP |

- Modules/apps register **notification types** (e.g. `siakad.krs.approved`) with their default channels.
- Users set the channel per type in **Profile → Preferences** (see [04](04-settings.md)).
- Some types can be marked mandatory (e.g. account security) and cannot be turned off.
- Email and notifications are sent through the queue.
- In-app notifications are deleted automatically after 90 days (configurable).

### SMTP
- Settings → Email: host, port, encryption, username, password (encrypted), sender name & address, reply-to.
- A **Send test** button to a given address.
- The built-in email template uses the logo, brand colours, and the recipient's language. The footer credit is shown too.
- A delivery log of the last 30 days: recipient, subject, status, error.

## 4. Backup & restore
### Backup contents
| Type | Contents |
|---|---|
| Database | a dump of all tables |
| Files | `storage/app` (uploads, local media), `.env` optional |
| Full | database + files |

Every backup contains a `manifest.json`: app version, core version, the list of modules + versions, DB driver, time, checksum.

### How the DB dump is made
| Driver | Main method | Fallback (without `exec`) |
|---|---|---|
| MySQL/MariaDB | `mysqldump` | a pure PHP dumper |
| PostgreSQL | `pg_dump` | a pure PHP dumper (tables + data) |
| SQLite | copy the file | — |

Shared hosting often disables `exec`, so the pure PHP fallback must exist. The Health page shows which method is used.

### Destination & schedule
- **Stored on the server by default (local disk).** It can also go to S3 / R2 / S3-compatible, or to several disks at once.
- Manual (button) and scheduled (daily / weekly + time) backups.
- Retention per disk: keep the last N backups and/or N days. Local default: the last 7 backups.
- An option to encrypt the zip with a password.
- A notification to the Super Admin if a backup fails or does not run on schedule.

### Backup history
Table `dk_backups`:

| Column | Notes |
|---|---|
| `type` | database / files / full |
| `disks` | the list of destination disks |
| `path` | |
| `size` | |
| `checksum` | sha256 |
| `status` | running / success / failed |
| `trigger` | manual / scheduled / pre-update / pre-restore |
| `created_by` | null if scheduled |
| `started_at`, `finished_at` | |
| `error` | |
| `note` | optional note |

The **Backup** page:
- a history table with filters by status, type, disk
- **Download** (local: streaming; S3/R2: a temporary link)
- **Delete** (confirmation)
- **Restore** from the history
- **Upload** an external backup file to restore
- Requires password confirmation to download, delete, and restore.
- Super Admin only (by default).

### Restore
1. Choose a backup (from the history or an upload).
2. Validation: checksum, manifest. A backup from a **newer** app version is rejected. A backup from an older version is allowed, and migrations run after the restore.
3. Password confirmation + type the institution name.
4. Maintenance mode is turned on.
5. **An automatic backup of the current state** (`trigger = pre-restore`).
6. Restore the database and/or files.
7. Run migrations, clear caches.
8. Maintenance mode is turned off. The result is recorded in the audit log.

If it fails midway, the state is restored from the step 5 backup.

## 5. Self-update
- **Manual**, with notification.
- Checks for a new release from the app repo's GitHub Releases (`digitalku-apps/app-*`) once a day through the scheduler, plus a "Check now" button.
- When a new version exists:
  - an in-app notification (and email) to the Super Admin
  - a badge on the System menu
- The **Update** page: current version, new version, changelog, the new version's system requirements.

### The process when the **Update** button is pressed
1. Password confirmation.
2. Pre-checks: the new version's PHP/extension requirements, disk space, folder write permission.
3. Maintenance mode is turned on.
4. **An automatic full backup** (`trigger = pre-update`).
5. Download the release zip, match the **sha256 checksum** and the release's **digital signature** (the public key is embedded in the app).
6. Extract to a temporary folder, then replace the application files. What is **kept**: `.env`, `storage/`, `public/storage`, uploaded files.
7. Run migrations, sync permissions, clear caches.
8. Maintenance mode is turned off. The result is recorded in the audit log.

If it fails: the files and database are restored from the step 4 backup, then the error is shown.

- Modules are updated along with it because they are bundled in the app zip.

### Module updates (agreed 2026-12-03)
- Updates are **per app, not per module**. A module release (e.g. `module-payment` 1.2.0) does not reach any installation yet;
  it only arrives after each app that uses it releases a new version that bundles that module. The notification is still "app update available"
  per installation, to that installation's Super Admin.
- Reason: each app release is tested as one package (core + module + app match), with one backup and one rollback; installations that
  do not use the module are not disturbed.
- **CI automation**: a `module-*` release triggers the CI of every `app-*` that uses it → bump the module version in composer → test →
  if green, release an app patch automatically (module fixes, including security fixes, reach all apps quickly).
- The **app release manifest** lists the bundled core, module, and theme versions; the Update page shows the changes
  (e.g. `module-payment 1.1.0 → 1.2.0`) next to the app changelog.
- Standalone module/theme updates (without an app release) are only considered together with the official registry (after the Siakad MVP), because they need
  compatibility checks (`requires` core/module) and per-package rollback.
- If the server does not allow writing application files, show a manual update guide (upload the zip through the file manager).
- CLI: `php artisan dk:update:check`, `php artisan dk:update`.

## 6. Health check
The **System → Health** page (green/yellow/red status):

| Group | Checks |
|---|---|
| Server | PHP version, extensions, PHP limits, `exec` available |
| Folders | write permission, remaining disk space |
| Security | `APP_DEBUG` off in production, `.env` not publicly accessible, HTTPS active, installer locked |
| Schedule | the scheduler last ran, how it runs (cron / fallback), pending/failed queue jobs |
| Email | SMTP filled in, the last send test |
| Backup | the last successful backup, backup age |
| Update | current vs latest version |
| Storage | the S3/R2 disk connection |
| Attribution | the footer credit status |

- Modules/apps can add checks (e.g. Siakad: the Feeder connection).
- Checks run daily. A red status → a notification to the Super Admin.
- A summary is shown as a Super Admin dashboard widget.

## 7. Maintenance mode
- Settings → System → Maintenance: a toggle, title, message (multi-language), estimated completion.
- When active:
  - the frontend shows the maintenance page (following the theme if the theme provides one)
  - the admin can still log in and work
  - the API returns 503
- A banner in the admin while maintenance is active.
- A list of excluded IPs (which can access the frontend).
- CLI: `php artisan down` / `up` still work.

## 8. Log viewer
- The **System → Logs** page: a list of log files, the content per entry (level, time, message, a folded stack trace).
- Level and date filters, text search.
- Download a file, delete a file (confirmation).
- Super Admin only.
- Sensitive data (passwords, tokens) is masked when displayed.
- Daily log rotation, kept for 14 days (configurable).

## 9. Media manager
- Basis: `spatie/laravel-medialibrary`.
- **Local disk by default**, can be moved to S3 / R2 / S3-compatible (from Settings → Storage).
- Features:
  - folders
  - multiple file upload (drag & drop)
  - search, type filter
  - grid/list view
  - details in a drawer: name, alt text (multi-language), size, where it is used
- Images: crop, rotation, automatic thumbnails (small/medium/large + WebP).
- Size and file type limits per category (images, documents, video) are set in settings.
- Dangerous files are rejected (`.php`, `.exe`, etc.). The type is checked from the file content, not just the extension.
- Public vs private files. Private files can only be accessed through signed links.
- Used by the `image`/`file` fields, the Tiptap editor, and the logo settings.
- Moving disks: the `dk:media:move {disk}` command moves old files in stages.

## 10. Import / export
- **Export**: from the table builder (data according to the user's filters & scope) → Excel (XLSX), CSV, PDF.
- Large exports are processed in the queue, and the result is sent through a notification with a download link (valid for 24 hours).
- **Import** (Excel/CSV):
  1. Download the template (columns + example + instructions)
  2. Upload
  3. Column mapping
  4. **Preview + per-row validation** (errors are marked)
  5. Run (queue)
  6. Report: succeeded / failed + a file of the failed rows to fix
- Import modes: add new only / add + update (by a key, e.g. NIM).
- PDFs use a letterhead from the document logo + the institution identity.
- Modules/apps define an importer & exporter per dataset.
- Packages: `openspout/openspout`, `barryvdh/laravel-dompdf`.

## 11. API
- Basis: `laravel/sanctum`.
- Tokens are created by the user from **Profile → API Tokens**:
  - token name
  - **limited abilities** (a subset of the user's permissions)
  - expiry
  - the token is only shown once
- An admin can view and revoke all users' tokens.
- Rate limit per token (default 60 requests/minute, configurable).
- Endpoint: `/api/v1/...`. Follows the token owner's permissions and data scope.
- Automatic OpenAPI documentation at `/admin/api-docs` (logged-in users only).
- The API can be turned off entirely from settings.
- Every request that changes data is recorded in the audit log.

## 12. Retention summary (configurable)
| Data | Default |
|---|---|
| Audit log | 365 days, deleted automatically |
| In-app notifications | 90 days |
| Email log | 30 days |
| Laravel log files | 14 days |
| Local backups | the last 7 backups |
| Export links | 24 hours |
