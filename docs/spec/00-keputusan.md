# 00 — Platform Decisions Summary

Status: agreed · 2026-11-30

## Goal
A set of open source, free Laravel applications, ready to install on hosting (including shared hosting). One installation = one institution (single-tenant).

## Apps
| App | Notes |
|---|---|
| `app-siakad-kampus` | Higher education + Neo Feeder PDDikti integration — **built first** |
| `app-siakad-sekolah` | Primary–secondary school (SD–SMA) + Dapodik integration |
| `app-ecommerce` | Online store similar to WooCommerce + point of sale |
| `app-berita` | News portal |
| `app-webdesa` | Village website |

## Repositories
- Development happens in **one monorepo**.
- Each folder is **auto-split** (splitsh, GitHub Action) into its own repo in the **`digitalku-apps`** GitHub org.
- Repo prefixes: `core`, `app-*`, `module-*`, `theme-*`.

```
digitalku/
├── core/
├── apps/      app-siakad-kampus, app-siakad-sekolah, app-ecommerce, app-berita, app-webdesa
├── modules/   module-installer, module-updater, module-backup, module-media,
│              module-import-export, module-seo, module-api, module-payment,
│              module-shipping, module-feeder, module-dapodik
├── themes/    theme-<app>/ (templates as folders: classic/, modern/, ...)
├── tools/build/
├── docs/
└── .github/workflows/
```

Rule: **always modular**. A module only depends on `core` or other modules, never on an app.

## License & attribution
- **AGPL-3.0 + additional term under Section 7(b)**: the "Powered by Digitalku" attribution in the footer must be kept.
- The footer credit is rendered by core (not by the theme).
- If the credit is removed: a warning banner in the admin, then after 3 days the application stops serving (503).
- The applications are fully free. Premium themes may exist in the future.

## Features required in every app
**Foundation**
- Login + 2FA (TOTP, recovery codes, a warning if not enabled)
- Settings per category → cards
- Brand theme colour (CSS variables, logo, favicon, dark mode)
- CLI + web installer (language, database, admin, theme)
- Multi-language (UI + content)
- Choice of database: MySQL/MariaDB/PostgreSQL/SQLite
- Theme engine (templates can be switched at any time)

**Operations**
- Roles & permissions
- Audit log
- User management & profile
- Dashboard
- Notifications (in-app + email)
- SMTP configuration
- Self-update
- Backup & restore
- Health / requirement check
- Maintenance mode
- Import/export (Excel, PDF, CSV)
- SEO & meta
- Media manager
- API (Sanctum)
- Log viewer

**Not included**
- WhatsApp notifications
- Multi-tenant
- Payment gateway in core (only `module-payment`, used by specific apps)

## UI
- Admin: our own UI kit (Blade + Livewire + Alpine + Tailwind v4). **No Filament.**
- **Every modal = a right-hand drawer**, except confirmation dialogs (centred modal).
- **A Help button on every admin page** (topbar). Clicking it starts a tour that highlights features one by one. Feature elements carry `data-help="…"` (optional `data-help-title`); core components (header, table toolbar, row actions, topbar, menu) already have it, and a new page must add `data-help` for its own special features, with text through `__()` in id/en/ar.
- **More than 3 table row actions → a single hamburger menu** (dangerous actions at the bottom); 3 or fewer stay as icons.
- **The sidebar remembers its scroll position** between pages and always shows the active item.
- **Uploads always give feedback**: files over the limit (PHP/Livewire) are rejected with a message stating the limit; a failed upload appears as a toast.
- **System errors always show a warning + support contact** (`support@digitalku.com`, changeable with `DK_SUPPORT_EMAIL` / `config('dk.support.email')`): a failed admin request (HTTP 5xx or a dropped connection) → a red toast with the support email (from core, automatic in every app/module); 5xx error pages also show it. The support contact is also always shown in the admin footer and the login page. Never swallow exceptions silently; errors you handle yourself must still mention the support contact through `__('dk::ui.error.support', ['email' => config('dk.support.email')])`.
- **Info cards (stat-card) have solid colours** (full background, white text, no transparency), not plain white, and **cards in the same row do not share one colour**: each card gets a different `variant` (primary/info/accent/success; status uses warning/danger/success). Regular content stays a white `dk-card`.
- The admin has one uniform look. Only the brand colour, logo, and dark mode can be changed.

## Themes
- A theme is **presentation only**: Blade + CSS + assets + `theme.json`, no PHP.
- For the public frontend only.
- All themes are made by the project owner. Others can only submit requests.
- Official registry + download from inside the app: **after the Siakad MVP**. The MVP uses 2–3 bundled themes.

## Distribution
- End users receive a **zip per app** containing core + modules + `vendor/` + built assets.
- The server does not need Composer, Node, or Git.
