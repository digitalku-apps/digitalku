# Module Updater

Self-update of Digitalku apps from signed GitHub Releases. Spec: `docs/spec/09-operasional.md` §5.

- A daily release check (scheduler 05:30) + the **Check now** button in Tools → Updates. A new version → a notification to the Super Admin + a menu badge.
- A manual update (button / CLI), in 2 stages:
  1. pre-checks (PHP, extensions, disk space, write permission, public key) → maintenance → backup → download → verify the sha256 + Ed25519 signature → extract → replace files
  2. in a new request/process (the new code): migrate → sync permissions & modules → clear the cache → maintenance off
- A failure in stage 2 → the old files are restored, the database is restored from the backup (if there is a `BackupDriver`).
- Kept: `.env`, `storage/`, `public/storage`, `public/uploads` (`dk-updater.preserve`).
- If the server cannot write the application files → the page shows a manual-update guide.
- Permissions `updater.update.view` / `updater.update.run`: by default only the Super Admin.

## CLI

```bash
php artisan dk:update:check
php artisan dk:update [--yes] [--without-db-backup]
php artisan dk:update:finish      # continue an update that stopped after the files were replaced
```

## Signed releases

```bash
php tools/build/sign.php keygen                         # once; keep the secret key safe
DK_SIGNING_KEY=<secret> tools/build/release.sh app-siakad-kampus 1.0.0
```

Upload to the GitHub Release `v1.0.0`: `<app>-v1.0.0.zip`, `.zip.sha256`, `.zip.sig`, `<app>-v1.0.0.json`.
The public key goes in the app's `config/dk-updater.php` (`public_key`) or `DK_UPDATE_PUBLIC_KEY`.

## Backup

`Contracts\BackupDriver` (`backup()`, `restoreDatabase()`) is filled by module-backup. Without it, an update can only
run after the admin confirms continuing without a database backup.

## License
AGPL-3.0-only. See `LICENSE`.
