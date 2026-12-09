# 08 — CLI reference

Run every command from the app folder: `php artisan <command>`. Add `--help` for all options.

## Installation & updates
| Command | Purpose |
|---|---|
| `dk:install` | Install the application (interactive, or `--answers=install.json`, or `--answers=-` from stdin; `--force` reinstalls) |
| `dk:install:status` | Installation progress |
| `dk:demo:remove` | Remove all demo data created by the installer |
| `dk:update:check` | Check GitHub for a new release |
| `dk:update` | Update to the latest release |
| `dk:update:finish` | Finish an update whose files were already replaced (migrations, cache) |
| `dk:about` | Core, module and version info; `--json` for hosting panels (app, version, installed, demo data, theme, modules) |

## Users & access
| Command | Purpose |
|---|---|
| `dk:user:password {username}` | Set a new password |
| `dk:user:unlock {username}` | Unlock after failed logins |
| `dk:2fa:reset {username}` | Turn off a user's 2FA (emergency) |
| `dk:role:assign` | Give a role to a user |
| `dk:permissions:sync` | Create registered roles & permissions, apply default grants |

## Modules & themes
| Command | Purpose |
|---|---|
| `dk:module:list` | List installed modules |
| `dk:module:sync` | Register new modules, update versions, build the cache |
| `dk:module:enable {name}` / `dk:module:disable {name}` | Enable / disable (data stays) |
| `dk:module:uninstall {name}` | Roll back the module's migrations (data is deleted), remove permissions |
| `dk:module:cache` / `dk:module:clear` | Build / clear the module cache |
| `dk:theme:list` | List themes + validation result |
| `dk:theme:activate {name}` | Activate a frontend theme |
| `dk:theme:publish` | Copy theme assets to `public/themes` |
| `dk:custom-code:disable` | Emergency: stop custom frontend CSS/JS (the code stays saved) |

## Settings & languages
| Command | Purpose |
|---|---|
| `dk:settings:get {key}` / `dk:settings:set {key} {value}` | Read / change a setting |
| `dk:settings:export` / `dk:settings:import` | Export / import JSON (import shows a preview) |
| `dk:settings:cache-clear` | Clear the settings cache |
| `dk:lang:export` / `dk:lang:import` | Export / import the text of one language (JSON) |
| `dk:lang:missing` | Untranslated text (exit code 1 if any) |

## Operations
| Command | Purpose |
|---|---|
| `dk:health:check` | Run the health checks |
| `dk:mail:test` | Send a test email with the current SMTP |
| `dk:backup:run` / `dk:backup:list` / `dk:backup:restore` / `dk:backup:prune` | Backup, history, restore, prune old backups |
| `dk:media:move` | Move media files to another disk |
| `dk:seo:sitemap` | Rebuild / clear the sitemap cache |
| `dk:payment:check-pending` | Re-check pending transactions at the payment provider |
| `dk:feeder:sync` | Queue a Neo Feeder sync |

## Cleanup (scheduled automatically)
`dk:audit:prune`, `dk:logs:prune`, `dk:notifications:prune`, `dk:api:prune`, `dk:import-export:prune`.

## Monorepo scripts (`tools/build/`)
| Script | Purpose |
|---|---|
| `check.sh` | Pint + Larastan + Pest for core, all modules, all apps; logical-CSS check |
| `check-logical-css.sh` | Reject physical CSS properties (`margin-left`, etc.) |
| `check-index.sh` | Keep `index/` in sync with the code (repo table, versions, catalog, schema, guides, screenshots) |
| `release.sh <app> <version>` | Build the release zip + checksum + manifest (+ signature when `DK_SIGNING_KEY` is set) |
| `sign.php keygen \| sign <file> \| verify <file> <public-key>` | Ed25519 keys & signatures |
