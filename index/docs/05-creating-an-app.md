# 05 — Creating a new app

An app = a Laravel project in `apps/app-{name}` that requires core, modules and its theme package. Its domain
logic lives in `app/{Domain}/` with a service provider that behaves like a module.

The fastest way: **copy the most similar app** (e.g. `app-webdesa` for a site + services, `app-ecommerce` for
transactions), rename it, and remove the old domain. The steps below explain what must exist.

## 0. Specification

Write `docs/spec/NN-{name}.md`: 1.0 scope, code structure, roles, features per section, frontend & theme,
notifications, settings, installer & demo data, default decisions, build order. Add a section to `TODO.md`.

## 1. Laravel skeleton

```bash
cd apps
composer create-project laravel/laravel app-{name} "^13.0"
```

`composer.json`:
```json
{
  "name": "digitalku-apps/app-{name}",
  "type": "project",
  "license": "AGPL-3.0-only",
  "repositories": [
    { "type": "path", "url": "../../core" },
    { "type": "path", "url": "../../modules/*" },
    { "type": "path", "url": "../../themes/*" }
  ],
  "require": {
    "php": "^8.4",
    "digitalku-apps/core": "@dev",
    "digitalku-apps/module-installer": "@dev",
    "digitalku-apps/module-updater": "@dev",
    "digitalku-apps/module-backup": "@dev",
    "digitalku-apps/module-media": "@dev",
    "digitalku-apps/module-import-export": "@dev",
    "digitalku-apps/module-seo": "@dev",
    "digitalku-apps/module-api": "@dev",
    "digitalku-apps/theme-{name}": "@dev"
  }
}
```
Add other modules as needed (`module-payment`, `module-shipping`, …).

## 2. Required files (copy from another app, then adapt)

| File | Contents |
|---|---|
| `app.json` | `name`, `title` (id/en), `version`, `requires.core` |
| `config/dk-updater.php` | the official `public_key` (same for all apps) |
| `app/Models/User.php` | traits `HasAccess`, `HasTwoFactor`, `Auditable`, `PrefersLocale`; implements `HasLocalePreference` |
| `resources/css/app.css` | imports core's `dk.css` + `@source` for modules |
| `resources/js/app.js` | imports core's `dk.js` |
| `vite.config.js` | `resolve.preserveSymlinks: true` |
| `package.json` | the UI kit's JS dependencies (copy from another app) |
| `phpstan.neon.dist`, `pint.json`, `phpunit.xml` | quality configuration |
| `LICENSE`, `README.md`, `.gitattributes` | README: description, screenshots, requirements, license |
| `.env.example` | `QUEUE_CONNECTION=database`, `APP_URL` |

## 3. Domain provider

`app/{Domain}/{Domain}ServiceProvider.php`:
```php
namespace App\Toko;

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Menu\MenuRegistry;
use Digitalku\Core\Modules\ModuleServiceProvider;
use Digitalku\Core\Settings\SettingsRegistry;

class TokoServiceProvider extends ModuleServiceProvider
{
    public function name(): string { return 'toko'; }           // view toko::, route dk.toko.*, URL /admin/toko

    protected function moduleRoot(): string { return __DIR__; } // database/, lang/, resources/views/, routes/

    public function permissions(PermissionRegistry $permissions): void { /* permissions + default roles */ }
    public function menus(MenuRegistry $menu): void { /* sidebar */ }
    public function settings(SettingsRegistry $settings): void { /* Settings → Toko */ }
}
```
Register it in `bootstrap/providers.php`. Folders under `app/{Domain}/` are loaded automatically like a module:
`database/` (migrations), `lang/{id,en,ar}/`, `resources/views/`, `routes/{web,admin}.php`.

## 4. Installer & demo data

Register from the provider:
```php
$this->callAfterResolving(InstallerRegistry::class, fn ($i) => $i
    ->add(new Install\TokoStep, after: 'identity')
    ->demo(Install\DemoSeeder::class));
```
- A step (`Step`) defines `key()`, `fields()`, `rules()`, `handle()`. It usually also selects the theme.
- The demo seeder must be deterministic, must not send notifications, and must be removable completely (`Demo::recording` records
  every created row; files are deleted too). Use fictional data (e.g. NIK with area code 3201 99).
- Answers-file installs: every step is also read from `install.json` (`fromAnswers`); add the new section to
  `index/schema/install.<app>.schema.json` (see [19](19-hosting-panel-integration.md)).

## 5. Frontend

- Public page controllers pass ready-to-use data to the view; **a theme never reads the database**.
- Provide fallback views in `resources/views/frontend/pages/*` for every page.
- Document the data contract in the theme package README.
- Theme package: see [07 — Creating a theme](07-creating-a-theme.md). At least 2–3 bundled themes.

## 6. Tests

Pest in `tests/`. Required: permissions per role, the main flow, rendering of all public pages in every theme (including
the credit footer), installer step + demo create/remove, language parity.

## 7. CI, split, repos

1. `.github/workflows/ci.yml`: add the path filter and an app job (copy another app's job).
2. `split.json`: add `{"path": "apps/app-{name}", "repo": "app-{name}"}` and its theme package.
3. Create the repos `digitalku-apps/app-{name}` and `theme-{name}` (public, with one initial README commit so the split can push).
   See [09 — Owner tasks](09-owner-tasks.md).
4. Push to `main` → the split runs. Check that the Split job is green.

## 8. First release

Follow [03 — Updates & releases](03-updates-and-releases.md#part-b--publishing-a-new-version-maintainers). Add the app to the table
in the index repo README, to `index/catalog.json`, to `index/schema/`, and write user guides in `index/guides/en/` and `index/guides/id/`.
