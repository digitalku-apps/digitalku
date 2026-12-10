# 05 — Branding & Theme Contract

Status: agreed · 2026-11-30
Location: `core/src/Branding/`, `core/src/Theme/`

## 1. Branding
Applies to the admin **and** the frontend.

### Logo
| Asset | Used in |
|---|---|
| Light logo | header on a light background |
| Dark logo | header on a dark background / dark mode |
| Icon logo (square) | collapsed sidebar, PWA |
| Favicon | browser (generated automatically at 16/32/180/512 px) |
| Document logo | email, PDF, letterhead |

### Colours
- **Primary** is required.
- **Secondary** and **accent** are optional. If empty, they are generated from primary (secondary = a neutral tinted with primary, accent = the complementary colour).
- Status colours: success, warning, danger, info. They have defaults and can be changed.
- Each colour gets shades **50–950** (OKLCH colour space), then is output as CSS variables:
  ```css
  :root {
    --dk-primary-50: ...;  ...  --dk-primary-950: ...;
    --dk-secondary-50: ...; ...
  }
  ```
- The CSS variables are rendered inline in `<head>` and cached, so no asset rebuild is needed.
- A WCAG AA contrast warning if text on the primary colour is hard to read.
- Dark mode: light / dark / follow system. A global default, which a user can override.

### Fonts
- Source: **Google Fonts** (default).
- Two choices: a heading font and a body font, from a curated list of about 20 popular fonts (Inter, Plus Jakarta Sans, Poppins, Public Sans, Roboto, Nunito, …).
- If loading fails (offline server), the system font is used as a fallback.

## 2. Theme contract (public frontend)
### Structure
```
themes/theme-siakad-kampus/
└── modern/
    ├── theme.json
    ├── screenshot.png          ← 1200×900
    ├── views/
    │   ├── layouts/default.blade.php   ← required (+ other layouts per "layouts")
    │   ├── partials/{header,footer,nav}.blade.php
    │   └── pages/{home,news,news-detail,page,contact,pmb}.blade.php
    └── assets/                 ← CSS/JS/images already built
```

### `theme.json`
```json
{
  "name": "modern",
  "title": { "id": "Modern", "en": "Modern" },
  "version": "1.0.0",
  "app": "app-siakad-kampus",
  "requires": { "core": "^1.0" },
  "author": "Digitalku",
  "pages": ["home", "news", "news-detail", "page", "contact", "pmb"],
  "layouts": ["default", "full-width", "landing"],
  "options": {
    "hero_style": {
      "type": "select",
      "label": { "id": "Gaya hero", "en": "Hero style" },
      "options": ["image", "slider", "video"],
      "default": "image"
    },
    "show_announcement_bar": { "type": "toggle", "default": true }
  }
}
```

### Rules
- **No PHP.** Only Blade, CSS, JS, and images.
- A theme's Blade may only use:
  - the data the app sends to the view (the data contract per page, documented per app)
  - the `<x-dk::...>` and `<x-{app}::...>` components
  - the official helpers: `setting()`, `theme_option()`, `asset_theme()`, `menu()`, `__()`
- The entries in `options` automatically appear as the **Appearance → Theme Options** card.
- **Fallback:** a page the theme does not provide uses the app's default view.
- The footer credit is inserted by core in every layout, not by the theme.
- When a theme is installed/activated these checks run: the core version matches, `app` matches, there are no `.php` files other than `.blade.php`, and the Blade does not contain `@php` / `<?php`.

### Implementation (1.12)
- A theme package = a Composer `type: digitalku-theme` (one repo per app, one folder per theme), or a folder in `config('dk.themes.paths')`.
- Theme views are called through the `theme::` namespace (e.g. `view('theme::pages.home')`); if the theme does not have that file, the app's own `resources/views/frontend/` is used.
- A layout must call `<x-dk::theme.head />` in `<head>` and `<x-dk::theme.body />` before `</body>` (meta, brand colours, hreflang, custom code, preview bar, language suggestion bar). The credit slot: `<x-dk::credit />` in the footer; if it is missing, `theme.body` inserts it.
- Pages use `@extends(theme_layout($layout ?? null, '<kind>'))`; the default per kind is set by the app: `ThemeManager::pageLayout('pmb', 'landing')`.
- Assets: copied to `public/themes/{name}` on activation (`dk:theme:publish`); if `public/` is not writable, they are served through the `/_theme/{name}/{path}` route.
- Frontend menus: `FrontMenu` (location + item sources from apps/modules), read by the theme through `menu('header')`.
- CLI: `dk:theme:list`, `dk:theme:activate`, `dk:theme:publish`, `dk:custom-code:disable`.

### Switching themes
- **Appearance → Theme**: theme cards with screenshots.
- The **Preview** button opens the frontend with that theme only for the admin who is viewing (through the session), without changing the look for the public.
- The **Activate** button with a confirmation.
- Theme options are stored per theme, so when going back to an old theme its settings are still there.

### Self-made themes (`themes-custom/`) — planned, not built yet
Agreed 2026-12-03, to be built later:
- A `themes-custom/` folder at the app root is scanned automatically (default in `dk.themes.paths`); every subfolder with a `theme.json` appears in Appearance → Theme without an app update.
- That folder is **kept during self-update** (added to the updater's preserve list, spec 09 §5) and is included in backups.
- The validation rules are the same as for official themes (no raw PHP, `app` matches, core version); a short guide on making a theme goes in the theme README.
- Zip upload / download from a registry still waits for the official registry.

### Public site on/off
**Appearance → Public site** (`appearance.frontend.mode`), applies to all `Route::dkLocalized()` routes (the `dk.frontend` middleware):
- `theme` (default): the public site uses the active theme.
- `off`: the home page (`/`, `/{locale}`) is redirected to the login page, and other frontend pages return 404. For campuses that have their own site or are building their own theme.
- `redirect`: all frontend pages are redirected to `appearance.frontend.redirect_url` (the campus's own site); without a valid URL it is treated as `off`.
- Appearance managers (`core.settings.appearance`) still see the site in any mode, so a self-made theme can be built and previewed before it is opened.

## 3. Layout per page
- Each page/content item (e.g. a static page, PMB) can choose a layout from the active theme's `layouts` list.
- An app can set a default layout per page kind. Example: PMB uses `landing`.
- If the chosen layout does not exist in the active theme, `default` is used.

## 4. Custom CSS & JS
Location: **Appearance → Custom Code**.

| Field | Inserted in |
|---|---|
| Custom CSS | the frontend `<head>`, after the theme CSS |
| JS in `<head>` | the frontend `<head>` |
| JS before `</body>` | the end of the frontend `<body>` |

Safeguards:
- Only a **Super Admin** may change it, with password confirmation, recorded in the audit log (old & new content).
- **Applies to the frontend only**, not the admin. Broken code cannot lock the admin out.
- An editor with syntax highlighting.
- A history of the last 10 versions, which can be restored.
- A "disable custom code" toggle to switch it off quickly without deleting the content.
- Emergency: `php artisan dk:custom-code:disable`.
- A warning in the UI: custom JS runs with full rights in the visitor's browser, so only paste code from trusted sources.

## 5. Settings added
| Category | Card | Fields |
|---|---|---|
| Branding | Logo & favicon | light, dark, icon logo, favicon, document |
| Branding | Colours | primary, secondary, accent, status, default mode |
| Branding | Font | heading, body |
| Appearance | Theme | the active theme (a dedicated page) |
| Appearance | Theme Options | from `theme.json` |
| Appearance | Custom Code | CSS, JS head, JS body, disable toggle |

## 6. Admin visual style
Status: agreed · 2026-11-30

**Decision:** our own Tailwind UI kit with a **Mantis-like style** (CodedThemes). For the **admin dashboard** only.

### Reasons
- Mantis Pro forbids redistribution ("publishing the original product files"), so it cannot go in a public AGPL repo even though we hold the licence.
- The main Mantis version is React + MUI, which does not fit the Blade + Livewire + Tailwind stack.

### Rules
- Only the **style** is imitated: layout, density, card shape, typographic hierarchy.
- **Do not copy** CSS, JS, illustrations, icons, images, or other assets from Mantis (Pro or free).
- All component code is written in-house in `core/resources/views/components/`.

### Visual direction
| Element | Style |
|---|---|
| Layout | A light left sidebar (collapses to icons), a thin white topbar, content on a very light grey background |
| Card | White, 8px radius, thin border, minimal shadow, a card header with the title + actions on the right |
| Stat card | A big number, a small label, a coloured trend badge (up/down) |
| Typography | Public Sans (default), medium-weight headings, 14px text |
| Colour | Follows the brand colour (primary defaults to blue) + status colours |
| Table | A light grey header, spaced rows, a subtle hover, actions in the right column |
| Form | The label above the input, thin-bordered inputs, a primary-coloured focus ring |
| Drawer | A white right-hand panel, with the header + footer pinned |
| Dark mode | A dark navy background, with cards slightly lighter |

The public frontend keeps using themes (see section 2), not this style.
