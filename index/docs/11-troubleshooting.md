# 11 — Troubleshooting & FAQ

## Installation

**The installer stopped halfway (connection lost, timeout).**
Open `/install` again or run `php artisan dk:install`. The installer resumes from the last step.
Check progress: `php artisan dk:install:status`. Log: `storage/logs/install.log`.

**`/install` shows 404.**
The application is already installed (`storage/installed.lock` exists). Reinstall only with
`php artisan dk:install --force --confirm-name="<institution name>"` (deletes all data).

**System requirements are red: an extension is missing.**
Enable the PHP extension in the hosting panel (e.g. "Select PHP Version" in cPanel), then reload the page.

**Blank page / error 500 after upload.**
- `storage/` and `bootstrap/cache/` are not writable: `chmod -R u+rwX storage bootstrap/cache`.
- The PHP version is below 8.4.
- See `storage/logs/laravel.log`.

**`.env` or `vendor/` is reachable from the browser.**
The document root has not been pointed to `public/`. Change it in the hosting panel. The `.htaccess` in the root is only a safety net for Apache.

## Appearance

**The admin page has no styling, and the browser console shows `ERR_CONNECTION_REFUSED` to `:5173`.**
A `public/hot` file is left over from `npm run dev`. Delete `public/hot` or run `npm run dev` again.

**Images do not appear.**
- `php artisan storage:link` has not been run, or the `public/storage` symlink points to another folder (e.g. after the app folder was copied).
  Fix: `php artisan storage:link --force`.
- `APP_URL` in `.env` is not the same as the address you open.

**A new theme does not show up in the choices.**
`php artisan dk:theme:list` shows validation errors (e.g. a wrong `app` in `theme.json`, or an `@php`). After
adding a theme package run `composer dump-autoload`.

**Text appears as a key (`desa::desa.menu.x`).**
The key is missing from the active language file. Check `php artisan dk:lang:missing`.

## Login & access

**All Super Admins are locked out by 2FA.** `php artisan dk:2fa:reset {username}`.

**An account is locked because of wrong passwords.** `php artisan dk:user:unlock {username}`.

**Forgot the password and SMTP is not set up.** `php artisan dk:user:password {username}`.

**A new menu does not appear.** The user does not have its permission yet. Run `php artisan dk:permissions:sync`, then grant the permission in Roles & Permissions.

**A new module is not detected.** `php artisan dk:module:sync`; if it is still missing, `php artisan dk:module:clear`.

## Email & queue

**Email is not delivered.** Check `php artisan dk:mail:test`. Without cron and without a worker, the `database` queue is only
processed when there is a visit (at most once per minute). Install cron, or a worker (see [12 — Hosting](12-hosting.md)).

**Health shows "the scheduler has never run".** Cron is not installed. The cron line is on the installer's final screen.

## Update & backup

**The update fails with "invalid signature".** The zip is corrupted or is not an official release. Do not force it. If you use a fork,
set `DK_UPDATE_PUBLIC_KEY` to the fork's key.

**The update fails halfway.** The application restores files and database from the automatic backup. See the audit log and
`storage/logs/laravel.log`. Files already replaced but migrations not run: `php artisan dk:update:finish`.

**The server may not write the application files.** Manual update: overwrite the files from the new zip (except `.env` and `storage/`),
then `php artisan dk:update:finish`.

**Restored on a new server, encrypted data is unreadable.** `APP_KEY` differs. Use the `APP_KEY` from the old `.env`
(see [13 — Operator guide](13-panduan-operator.md)).

## Development

**Tests pass on SQLite but fail on PostgreSQL CI.**
Common causes:
- `FOR UPDATE` together with an aggregate (`MAX()`, `COUNT()`) is rejected by PostgreSQL. Lock the row instead: `orderByDesc('urut')->lockForUpdate()->value('urut')`.
- Case-sensitive string comparisons, default ordering without `orderBy`, boolean/JSON types.

**Larastan reports odd errors on view strings after switching branches.** `vendor/bin/phpstan clear-result-cache`.

**`npm install` does not install devDependencies.** Your shell uses `NODE_ENV=production`: `npm install --include=dev`.

**A `.test` site (Laravel Herd) cannot be opened although it worked yesterday.** Herd's local DNS is down: `herd restart`.

**Split fails with `src refspec main does not match any`.** The target repo is still empty. Create one initial commit (README) in
that repo, then re-run the failed job.

**Split fails because of authentication.** `SPLIT_TOKEN` has expired. Ask the owner to renew it (see [09 — Owner tasks](09-tugas-owner.md)).

**A Livewire action named `upload` does not work.** That name collides with Livewire's `$wire.upload`. Use another name.

**`@js(...)` in an attribute of an `<x-...>` component is not compiled.** Compute the value outside the attribute or pass it as a property.

## Hosting panel integration

**`dk:install --answers=-` prints `{"status":"failed","message":"…stdin…"}`.** The standard input was empty or is not valid JSON.
Check the pipe (`< install.json`) and validate the file against `schema/install.<app>.schema.json`.

**The theme chosen in the answers is not the active one.** Fixed: the theme in the app section (e.g. `desa_identitas.theme`) is kept unless a top-level
`theme` is given. This applies to releases published after this fix (check the release notes).
