# 03 — Updates & releases

## Part A — Updating an installation (users)

Updates are done **per app**. Modules and core are updated too because they are bundled in the app zip.

1. The installation checks the app repo's GitHub Releases once a day (or use the **Check now** button in System → Updates).
2. A new version → notification to the Super Admin + a menu badge.
3. The **Updates** page shows the current version, the new version, and the changelog.
4. Press **Update**:
   - password confirmation, pre-check of system requirements and disk space;
   - maintenance mode, **automatic full backup**;
   - download the zip, verify the **sha256** and the **Ed25519 signature** against the public key embedded in the app;
   - replace files (`.env`, `storage/`, `public/storage` and uploads are kept);
   - migrate, sync permissions, clear caches;
   - the result is recorded in the audit log.
5. Failure halfway → files and database are restored from the backup.

CLI:
```bash
php artisan dk:update:check
php artisan dk:update
php artisan dk:update:finish     # second step (migrations) when run separately
```

If the server does not allow writing the application files: download the new zip, overwrite the files with the file manager
(do not overwrite `.env` and `storage/`), then run `php artisan dk:update:finish` (migrations + cache) or follow the guide on the Updates page.

A fork with its own releases: set `DK_UPDATE_REPOSITORY=owner/repo` and `DK_UPDATE_PUBLIC_KEY=<the fork's public key>` in `.env`.

## Part B — Publishing a new version (maintainers)

### Versions
- Semantic versioning. `app.json` → `version` **must equal** the release tag.
- Modules have their version in `module.json`, themes in `theme.json`. A new module release reaches users through the app release that bundles it.

### App release steps

```bash
# 1. Make sure CI is green on main and all local checks pass
tools/build/check.sh

# 2. Bump the version in apps/app-webdesa/app.json → "version": "1.0.1"; update the version in index/README.md,
#    add a row to index/docs/18-version-matrix.md, and update that app's `latest` + `release` in index/catalog.json
#    (all checked by tools/build/check-index.sh); commit, push

# 3. Tag in the monorepo → the split creates tag v1.0.1 in the app-webdesa repo
git tag app-webdesa-v1.0.1 && git push origin app-webdesa-v1.0.1

# 4. Build the signed zip (locally). The secret key goes through the environment only; never write it to a file.
DK_SIGNING_KEY="…" tools/build/release.sh app-webdesa 1.0.1
#    result: dist/app-webdesa-v1.0.1.zip  .zip.sha256  .zip.sig  .json

# 5. Verify the signature with the official public key
php tools/build/sign.php verify dist/app-webdesa-v1.0.1.zip <public-key>   # reads the .zip.sig next to it

# 6. Publish the GitHub Release in the app repo (not in the monorepo)
gh release create v1.0.1 --repo digitalku-apps/app-webdesa --title "Web Desa 1.0.1" --notes-file notes.md \
  dist/app-webdesa-v1.0.1.zip dist/app-webdesa-v1.0.1.zip.sha256 dist/app-webdesa-v1.0.1.zip.sig dist/app-webdesa-v1.0.1.json
```

What `release.sh` does:
1. Copies app + core + modules + themes to a build folder (relative paths are preserved).
2. `composer install --no-dev --optimize-autoloader` with path repositories copied (not symlinked).
3. `npm ci --include=dev && npm run build`.
4. Removes development files (`.env`, `node_modules`, local database, logs, caches, `docs/screenshots`).
5. Creates the zip, checksum, manifest and signature (when `DK_SIGNING_KEY` is set).

### Signing key

- The Ed25519 key pair is created once: `php tools/build/sign.php keygen`.
- The **public key** is written in `apps/*/config/dk-updater.php` (`public_key`). Installations use it for verification.
- The **secret key** is kept by the owner in a password manager. Never commit it, paste it in chat/issues, or write it to logs.
- Key rotation: see [09 — Owner tasks](09-owner-tasks.md#release-signing-key).

### Releasing core, a module or a theme

A tag `<repo>-v<version>` (e.g. `module-payment-v1.2.0`, `core-v0.2.0`) creates the tag `v<version>` in the package's repo.
These packages have no release zip of their own; users receive them through the next app release. After releasing a module,
publish a patch release of every app that uses it.

### Release notes

Write them in Indonesian, grouped as: **New**, **Fixes**, **Changes**, **Update notes** (manual steps if any). Mention
changes of the bundled core/module versions.
