# 01 — Technical Foundation

Status: agreed · 2026-11-30

## 1. Minimum versions
| Component | Version |
|---|---|
| PHP | **8.4+** |
| Laravel | 13.x (upgrade to 14 after the Siakad MVP) |
| Livewire | 4.x |
| MySQL / MariaDB | 8.0+ / 10.6+ |
| PostgreSQL | 14+ |
| SQLite | 3.35+ |

PHP 8.4 was chosen because `spatie/laravel-activitylog` 5.x and `spatie/laravel-translatable` 6.x require it.

## 2. Dependencies
### Core (`digitalku-apps/core`)
| Package | Purpose |
|---|---|
| `laravel/framework` ^13 | Framework |
| `pragmarx/google2fa`, `bacon/bacon-qr-code` | TOTP 2FA + QR (login & 2FA are written in-house, without Fortify) |
| `livewire/livewire` ^4 | Interactive admin UI |
| `spatie/laravel-permission` ^8 | Roles & permissions |
| `spatie/laravel-activitylog` ^5 | Audit log |
| `spatie/laravel-translatable` ^6 | Multi-language content |
| `composer/semver` | Checking module dependency versions |

The settings registry is written in-house because it needs a Category → Card → Field structure.

### Modules
| Module | Package |
|---|---|
| `module-api` | `laravel/sanctum` |
| `module-backup` | `spatie/laravel-backup` |
| `module-media` | `spatie/laravel-medialibrary` |
| `module-import-export` | `openspout/openspout`, `barryvdh/laravel-dompdf` |
| `module-installer` | `laravel/prompts` (bundled with Laravel) |

### Frontend
Tailwind CSS v4, Alpine.js (via Livewire), Vite, Lucide icons (Blade icons).

## 3. Naming
| Kind | Composer package | PHP namespace |
|---|---|---|
| Core | `digitalku-apps/core` | `Digitalku\Core\` |
| Module | `digitalku-apps/module-{name}` | `Digitalku\Modules\{Name}\` |
| App | `digitalku-apps/app-{name}` | `App\` |
| Theme | `digitalku-apps/theme-{app}` | — (no PHP) |

| Kind | Core | Module |
|---|---|---|
| View | `dk::` | `{name}::` (e.g. `payment::`) |
| Config | `dk.*` | `dk-{name}.*` |
| Route name | `dk.*` | `dk.{name}.*` |
| Admin URL | `/admin/...` | `/admin/{name}/...` |
| DB table | `dk_*` | `dk_{name}_*` |
| Permission | `core.{resource}.{action}` | `{name}.{resource}.{action}` |

## 4. `core` structure
```
core/
├── composer.json
├── module.json                 ← core also has a version & metadata
├── config/dk.php
├── database/migrations/
├── lang/{id,en}/
├── resources/
│   ├── views/
│   │   ├── layouts/            ← admin, auth, installer
│   │   └── components/         ← UI kit: drawer, confirm, input, table, ...
│   ├── css/
│   └── js/
├── routes/{web,admin}.php
├── src/
│   ├── CoreServiceProvider.php
│   ├── Auth/                   ← login, 2FA, banner, required 2FA per role
│   ├── Access/                 ← roles, permissions, PermissionRegistry
│   ├── Users/                  ← user management & profile
│   ├── Settings/               ← SettingsRegistry, store, cache, encryption
│   ├── Branding/               ← brand colours → CSS variables
│   ├── Localization/           ← locale, switcher
│   ├── Theme/                  ← ThemeRegistry, loader, fallback
│   ├── Modules/                ← ModuleManager, ModuleServiceProvider
│   ├── Menu/                   ← MenuRegistry
│   ├── Dashboard/              ← WidgetRegistry
│   ├── Notifications/          ← in-app, email, SMTP
│   ├── Audit/
│   ├── Health/                 ← requirement & health check
│   ├── Maintenance/
│   ├── Logs/                   ← log viewer
│   ├── Attribution/            ← footer credit
│   └── Support/
└── tests/
```

## 5. Module contract
### `module.json`
```json
{
  "name": "payment",
  "title": { "id": "Pembayaran", "en": "Payment" },
  "description": { "id": "Gerbang pembayaran", "en": "Payment gateway" },
  "version": "1.0.0",
  "requires": {
    "core": "^1.0",
    "modules": {}
  },
  "provider": "Digitalku\\Modules\\Payment\\PaymentServiceProvider"
}
```

### Module structure
```
module-payment/
├── composer.json
├── module.json
├── config/
├── database/migrations/
├── lang/{id,en}/
├── resources/views/
├── routes/{web,admin,api}.php
├── src/PaymentServiceProvider.php
└── tests/
```

### Base provider
```php
namespace Digitalku\Core\Modules;

abstract class ModuleServiceProvider extends ServiceProvider
{
    public function menus(MenuRegistry $menu): void {}
    public function permissions(PermissionRegistry $permissions): void {}
    public function settings(SettingsRegistry $settings): void {}
    public function widgets(WidgetRegistry $widgets): void {}
    public function installerSteps(InstallerRegistry $steps): void {}
}
```
Loaded automatically from the standard folders: migrations, routes, views, languages, config.

### Status & lifecycle
- The status is stored in the `dk_modules` table (`name`, `version`, `enabled`, `installed_at`).
- The status is cached to `bootstrap/cache/dk-modules.php`, so there are no DB queries at boot.

| Action | What happens |
|---|---|
| Enable | Check `requires` (core & module versions), run migrations, register permissions, rebuild the cache |
| Disable | Routes, menus, and widgets are not loaded. Data stays. Rejected if another enabled module needs it |
| Update | The version in `module.json` is newer than in the DB → run the new migrations |
| Uninstall | Roll back the module's migrations (with confirmation), delete the status row |

## 6. How an app loads core & modules
### Development (monorepo)
```json
{
  "repositories": [
    { "type": "path", "url": "../../core" },
    { "type": "path", "url": "../../modules/*" }
  ],
  "require": {
    "digitalku-apps/core": "@dev",
    "digitalku-apps/module-installer": "@dev",
    "digitalku-apps/module-feeder": "@dev"
  }
}
```
- A path repository creates symlinks, so a change in core takes effect in every app immediately.
- An app only requires the modules it uses.

### App version
Every app has an `app.json` (name, version, required core version). The version here must match the release tag.

### Release
`tools/build/release.sh <app> <version>` does the following:
1. Copy the app into a build folder.
2. Replace the repository paths with the tagged versions.
3. Run `composer install --no-dev --optimize-autoloader`.
4. Run `vite build`.
5. Create the zip.
6. Upload it to a GitHub Release.

## 7. Extension points (registries)
| Registry | Filled by | Used for |
|---|---|---|
| `MenuRegistry` | core, modules, apps | The admin sidebar (filtered by permission) |
| `PermissionRegistry` | core, modules, apps | Syncing permissions to the DB |
| `SettingsRegistry` | core, modules, apps | The settings page per category/card |
| `WidgetRegistry` | core, modules, apps | The dashboard |
| `InstallerRegistry` | modules, apps | Extra installer steps |
| `ThemeRegistry` | core (scans `themes/`) | The choice of frontend template |

## 8. Quality
- Tests: Pest
- Static analysis: Larastan (level 6+)
- Formatting: Pint
- CI matrix: PHP 8.4 / 8.5 × MySQL / MariaDB / PostgreSQL / SQLite
