# Module Backup

Backup & restore for Digitalku apps. Spec: `docs/spec/09-operasional.md` §4.

- Types: **database** (all tables), **files** (`storage/app`, `.env` optional), **full**.
- Database dump: `mysqldump` / `pg_dump` if the server allows it; otherwise a **pure PHP dumper** (MySQL/MariaDB, PostgreSQL, SQLite).
  The method used is shown on the Backup and Health pages.
- Destinations: the local disk (`storage/dk-backups`) and/or S3/R2 (Settings → Storage). Several destinations at once.
- A daily/weekly schedule, retention per destination (the last N and/or N days), AES-256 zip encryption with a password.
- The `dk_backups` history: download, delete, restore, upload an outside backup. Download/delete/restore need password confirmation.
- Restore: check the checksum + manifest (a newer version is rejected) → type the institution name → maintenance → an automatic backup
  of the current state → restore → migrate + clear the cache. On failure → the previous state is restored.
- A failed backup → a notification to the Super Admin; Health turns red if a scheduled backup is late.
- With `module-updater`: an automatic full backup before an update and a database restore if the update fails.
- Permissions `backup.backups.*`: by default only the Super Admin.

Zip contents: `manifest.json` (app/core/module versions, driver, dump method, checksum), `database.sql`, `files/…`, `env/.env`.

## CLI

```bash
php artisan dk:backup:run [--type=full|database|files] [--disk=local --disk=dk-remote] [--note=]
php artisan dk:backup:list
php artisan dk:backup:restore <id> [--only=database|files] [--password=] [--confirm-name="Nama Institusi"]
php artisan dk:backup:restore --file=/path/backup.zip
php artisan dk:backup:prune
```

## Testing against a real database server

```bash
DK_TEST_DB=mysql DB_PORT=3306 DB_DATABASE=testing DB_USERNAME=root vendor/bin/pest
DK_TEST_DB=pgsql DB_PORT=5432 DB_DATABASE=testing DB_USERNAME=postgres vendor/bin/pest
DK_BACKUP_MYSQLDUMP=/nonexistent ...   # force the pure PHP dumper
```

## License
AGPL-3.0-only. See `LICENSE`.
