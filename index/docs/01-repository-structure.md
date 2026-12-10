# 01 — Repository structure

## Monorepo and split

All code is developed in one monorepo, [`digitalku-apps/digitalku`](https://github.com/digitalku-apps/digitalku).
A GitHub Action *auto-splits* every package into its own read-only repo in the `digitalku-apps` org.

```
digitalku/                    (monorepo)
├── core/                     → digitalku-apps/core
├── apps/
│   ├── app-siakad-kampus/    → digitalku-apps/app-siakad-kampus
│   ├── app-ecommerce/        → digitalku-apps/app-ecommerce
│   ├── app-berita/           → digitalku-apps/app-berita
│   └── app-webdesa/          → digitalku-apps/app-webdesa
├── modules/
│   └── module-*/             → digitalku-apps/module-*
├── themes/
│   └── theme-<app>/          → digitalku-apps/theme-<app>   (one folder per theme inside)
├── index/                    → digitalku-apps/index         (this documentation, including catalog.json and schema/)
├── docs/
│   ├── spec/                 specifications (not split)
│   └── license-attribution.md   license & attribution
├── tools/build/              check, release and signing scripts (not split)
├── split.json                folder → repo list
├── .github/workflows/
│   ├── ci.yml                tests all packages (only the changed ones)
│   └── split.yml             split to the read-only repos
├── TODO.md                   work plan per phase
├── SECURITY.md
└── LICENSE
```

- A push to `main` → every package in `split.json` is split to the `main` branch of its own repo.
- A tag `<repo>-v<version>` (e.g. `app-webdesa-v1.0.1`) → only that package, and its target repo gets the tag `v<version>`.

## Package types

| Type | Folder | Composer package | Composer type | PHP namespace |
|---|---|---|---|---|
| Core | `core/` | `digitalku-apps/core` | library | `Digitalku\Core\` |
| Module | `modules/module-{name}/` | `digitalku-apps/module-{name}` | `digitalku-module` | `Digitalku\Modules\{Name}\` |
| App | `apps/app-{name}/` | `digitalku-apps/app-{name}` | `project` | `App\` |
| Theme | `themes/theme-{app}/` | `digitalku-apps/theme-{app}` | `digitalku-theme` | — (no PHP) |

Dependency rules:
- **core** depends on nothing from Digitalku.
- **modules** depend only on core and other modules.
- **apps** require core, the modules they use, and their theme package.
- **themes** are presentation only (Blade, CSS, JS, images).

## Naming conventions

| Item | Core | Module | App domain |
|---|---|---|---|
| View | `dk::` | `{name}::` | `{domain}::` (e.g. `desa::`) |
| Config | `dk.*` | `dk-{name}.*` | — |
| Route name | `dk.*` | `dk.{name}.*` | `dk.{domain}.*` |
| Admin URL | `/admin/...` | `/admin/{name}/...` | `/admin/{domain}/...` |
| DB table | `dk_*` | `dk_{name}_*` | free per app |
| Permission | `core.{resource}.{action}` | `{name}.{resource}.{action}` | `{domain}.{resource}.{action}` |
| Command | `dk:*` | `dk:{name}:*` | — |

## Layout of an app

Example `apps/app-webdesa`:

```
app-webdesa/
├── app.json                  name, title, version (= release tag), required core version
├── composer.json             path repositories to ../../core, ../../modules/*, ../../themes/*
├── config/dk-updater.php     official public key for release verification
├── app/
│   ├── Models/User.php       uses core traits: HasAccess, HasTwoFactor, Auditable, PrefersLocale
│   └── Desa/                 app domain, behaves like a module
│       ├── DesaServiceProvider.php   extends Digitalku\Core\Modules\ModuleServiceProvider
│       ├── database/         domain migrations
│       ├── lang/{id,en,ar}/
│       ├── resources/views/
│       ├── routes/
│       ├── Install/          installer steps + demo data seeder
│       └── <Feature>/        Models, Livewire, Http, Policies per feature
├── resources/views/frontend/ fallback public-page views (used when the theme does not provide them)
├── tests/                    Pest
└── docs/screenshots/         README images (not included in the release zip)
```

## Layout of a module

```
module-{name}/
├── composer.json             type: digitalku-module, autoload Digitalku\Modules\{Name}\
├── module.json               name, title, description, version, requires (core & modules), provider
├── config/{name}.php         read as config dk-{name}
├── database/migrations/
├── lang/{id,en,ar}/
├── resources/views/
├── routes/{web,admin,api}.php
├── src/{Name}ServiceProvider.php
└── tests/                    Pest + Orchestra Testbench
```

## Layout of a theme package

```
theme-{app}/
├── composer.json             type: digitalku-theme
├── README.md                 data contract from the app
└── {theme}/                  one folder per theme
    ├── theme.json
    ├── screenshot.png
    ├── views/layouts|partials|pages/
    └── assets/
```

## Extension points (registries in core)

| Registry | Hook in `ModuleServiceProvider` | For |
|---|---|---|
| `MenuRegistry` | `menus()` | Admin sidebar (filtered by permission) |
| `PermissionRegistry` | `permissions()` | Permissions + default roles |
| `SettingsRegistry` | `settings()` | Settings page (category → card → field) |
| `WidgetRegistry` | `widgets()` | Dashboard |
| `ScopeRegistry` | `scopes()` | Data scope per user/role |
| `CommandRegistry` | `commandPalette()` | Ctrl+K command palette |
| `NotificationRegistry` | `notifications()` | Notification types |
| `HealthRegistry` | `health()` | System health checks |
| `ProfileRegistry` | `profile()` | Extra sections on the profile page |
| `InstallerRegistry` | `callAfterResolving` | Installer steps + demo seeder |
| `ThemeManager` | automatic | Themes from `digitalku-theme` packages |
