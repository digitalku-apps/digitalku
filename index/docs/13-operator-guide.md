# 13 — Operator guide

For whoever runs an installation day to day: backups, recovery, moving servers, maintenance.

## What matters most to keep

| Asset | Why |
|---|---|
| **`APP_KEY`** in `.env` | Encrypted data (NIK, Feeder/Midtrans/Biteship credentials, 2FA secrets, secret settings) can only be read with this key. **Lost = that data cannot be recovered.** Keep a copy of `.env` somewhere safe, separate from the server |
| Database | All data |
| `storage/app/` | Uploaded files (photos, documents, letter PDFs) |
| The Super Admin's 2FA recovery codes | To sign in when the phone is lost |

## Backup

- Settings → Backup: schedule (daily recommended), contents (database, files), destination (local or S3/R2), retention
  (default: the last 7 local backups).
- Store them **off the server** (S3/R2). Local backups are lost along with a broken server.
- Manual: `php artisan dk:backup:run`. History: `php artisan dk:backup:list`.
- Test a restore at least once per semester on a trial server.

## Restore

From the admin (System → Backup → Restore) or:
```bash
php artisan dk:backup:restore
```
A restore asks for password confirmation, turns on maintenance mode, and is recorded in the audit log.

## Moving servers

1. On the old server: make a full backup and copy `.env` (especially `APP_KEY`).
2. On the new server: install the **same version** zip; do not run the installer.
3. Copy the old `.env`, and adjust `DB_*` and `APP_URL`.
4. Create an empty database, run `php artisan migrate --force`, then restore the backup (`dk:backup:restore`).
5. `php artisan storage:link --force && php artisan optimize`.
6. Copy `storage/installed.lock` (or recreate it) so `/install` is locked.
7. Install cron, point DNS, check the Health page.

## Disaster recovery

| Event | Steps |
|---|---|
| The server is completely down | New server → the "Moving servers" steps with the latest S3/R2 backup |
| Damaged database | Restore only the database from the latest backup |
| Site hacked | Maintenance mode, change all passwords & API tokens, install a clean zip of the same version, restore a backup from before the incident, check the audit log, report if there is a vulnerability (SECURITY.md) |
| Failed update | Automatic rollback; if that fails, restore the `pre-update` backup |
| Super Admin locked out | `dk:2fa:reset`, `dk:user:unlock`, `dk:user:password` |

## Routine maintenance

| Frequency | Task |
|---|---|
| Daily | The automatic backup succeeded (notification/history) |
| Weekly | The Health page is green; update notifications |
| Monthly | Apply updates; review users & roles; review the audit log for sensitive actions |
| Each semester | Test a restore; review data retention |

## Data retention (changeable in Settings)

| Data | Default |
|---|---|
| Audit log | 365 days |
| In-app notifications | 90 days |
| Email log | 30 days |
| Laravel log files | 14 days |
| Local backups | last 7 |
| Export links | 24 hours |

## Maintenance mode

System → Maintenance: visitors see a maintenance page while admins can keep working. Used automatically during updates and restores.
