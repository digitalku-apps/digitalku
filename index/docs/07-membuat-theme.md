# 07 — Creating a theme

A theme controls the **public frontend look** of an app. The admin does not use themes (only brand colour, logo, dark mode).
One `theme-{app}` package contains several themes, one folder per theme.

## Rules

- **No PHP**: only Blade, CSS, JS and images. No `.php` files other than `.blade.php`, and Blade must not contain
  `@php` or `<?php`. This check runs when a theme is activated.
- A theme does not read the database. It only uses the data the app passes in (the data contract is in the theme package README).
- Allowed helpers: `setting()`, `theme_option()`, `asset_theme()`, `theme_layout()`, `menu()`, `__()`,
  the `<x-dk::...>` and `<x-{app}::...>` components.
- A layout must call `<x-dk::theme.head />` in `<head>` and `<x-dk::theme.body />` before `</body>`.
- The footer must contain `<x-dk::credit />`.
- Plain CSS without a build step, logical properties only (RTL support).
- Pages a theme does not provide automatically use the app's fallback view inside the theme's layout.
- Every theme must ship a `screenshot.png` of **1200×900** (checked by `tools/build/check-index.sh`); hosting panels show it to customers.

## Structure

```
themes/theme-{app}/
├── composer.json        {"name": "digitalku-apps/theme-{app}", "type": "digitalku-theme", "require": {"digitalku-apps/core": "*"}}
├── README.md            data contract per page
├── LICENSE
└── {theme}/
    ├── theme.json
    ├── screenshot.png   1200×900
    ├── views/
    │   ├── layouts/default.blade.php
    │   ├── partials/
    │   └── pages/       home, etc. (matching "pages")
    └── assets/          CSS, JS, images
```

## `theme.json`

```json
{
  "name": "asri",
  "title": { "id": "Asri", "en": "Asri", "ar": "…" },
  "description": { "id": "…", "en": "…", "ar": "…" },
  "version": "1.0.0",
  "app": "app-webdesa",
  "requires": { "core": "*" },
  "author": "Digitalku",
  "rtl": true,
  "pages": ["home", "kabar-list", "kabar"],
  "layouts": ["default"],
  "options": {
    "hero_judul": { "type": "text", "label": { "id": "Judul banner", "en": "Banner title" } },
    "hero_gambar": { "type": "image", "label": { "id": "Gambar banner", "en": "Banner image" } }
  }
}
```
`options` automatically appear in Settings → Appearance → Theme options and are read with `theme_option('hero_judul')`.

## Steps

1. Copy an existing theme in the same package as a starting point.
2. Change `name`, `title`, `description`, then redesign the layout, pages and CSS.
3. Test: `php artisan dk:theme:list` (check validation errors), `php artisan dk:theme:activate {theme}`.
4. Add the theme name to the app's render tests (every public page is rendered in every theme).
5. If the theme is chosen in the installer, add it to the `THEMES` constant of the app's installer step, and to
   `index/schema/install.<app>.schema.json` and `index/catalog.json`.
6. Update the theme package README (theme table).

For performance, theme assets can be copied to `public/themes` so the web server serves them directly: `php artisan dk:theme:publish`.

Official themes are made by the project owner; others may submit a request. A theme registry and in-app download
are planned.
