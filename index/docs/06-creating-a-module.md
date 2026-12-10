# 06 — Creating a new module

A module = a Composer package that adds features to any app without knowing that app. Example: `module-payment`
is used by the Campus Academic System and the Online Store.

**Make a module when** the feature is useful to more than one app or must be switchable off.
**Put it in the app when** the feature belongs to a single domain (e.g. the village letter service).

## 1. Structure

```
modules/module-{name}/
├── composer.json
├── module.json
├── config/{name}.php
├── database/migrations/
├── lang/{id,en,ar}/{name}.php
├── resources/views/
├── routes/{web,admin,api}.php
├── src/{Name}ServiceProvider.php
├── tests/            (Pest + Orchestra Testbench, testbench.yaml)
├── phpstan.neon.dist, phpunit.xml, pint.json
├── LICENSE, README.md
```

## 2. `composer.json`

```json
{
  "name": "digitalku-apps/module-{name}",
  "type": "digitalku-module",
  "license": "AGPL-3.0-only",
  "require": { "php": "^8.4", "digitalku-apps/core": "*" },
  "autoload": { "psr-4": { "Digitalku\\Modules\\{Name}\\": "src/" } }
}
```
The `digitalku-module` type makes core discover the module automatically from `vendor/composer/installed.json`.

## 3. `module.json`

```json
{
  "name": "{name}",
  "title": { "id": "…", "en": "…", "ar": "…" },
  "description": { "id": "…", "en": "…", "ar": "…" },
  "version": "0.1.0",
  "requires": { "core": "^0.1", "modules": { "media": "^0.1" } },
  "provider": "Digitalku\\Modules\\{Name}\\{Name}ServiceProvider"
}
```

## 4. Service provider

```php
namespace Digitalku\Modules\Kupon;

use Digitalku\Core\Modules\ModuleServiceProvider;

class KuponServiceProvider extends ModuleServiceProvider
{
    public function name(): string { return 'kupon'; }

    // Optional hooks: settings(), permissions(), menus(), widgets(), scopes(),
    // commandPalette(), notifications(), health(), profile()
}
```
Migrations, routes, views (`kupon::`), languages and config (`dk-kupon`) are loaded automatically from the standard folders.
Admin routes automatically live under `/admin/kupon`, are named `dk.kupon.*`, and are protected by `auth` + 2FA.

## 5. Naming

- Tables `dk_{name}_*`, permissions `{name}.{resource}.{action}`, commands `dk:{name}:*`.
- A module must not call app classes. Need data from the app? Provide a registry/contract in the module and let the app fill it
  (examples: the invoice resolver in `module-payment`, `ImporterRegistry` in `module-import-export`).

## 6. Lifecycle

| Action | Command | What happens |
|---|---|---|
| Enable | `dk:module:enable {name}` | Check `requires`, migrate, sync permissions, build the cache |
| Disable | `dk:module:disable {name}` | Routes/menus/widgets are not loaded, data stays |
| Update | automatic when the `module.json` version goes up | New migrations run |
| Uninstall | `dk:module:uninstall {name}` | Roll back migrations (with confirmation) |

State is stored in the `dk_modules` table and cached in `bootstrap/cache/dk-modules.php`.

## 7. Installing into an app

1. Add `"digitalku-apps/module-{name}": "@dev"` to the app's `composer.json`, then `composer update digitalku-apps/module-{name}`.
2. `php artisan dk:module:sync` (or enable it in System → Modules).

## 8. Registering a new module

1. Add it to the module matrix in `.github/workflows/ci.yml`.
2. Add it to `split.json`.
3. Create the repo `digitalku-apps/module-{name}` with an initial README commit.
4. (Optional) Register it on Packagist.
5. Add a row to the index repo README.
