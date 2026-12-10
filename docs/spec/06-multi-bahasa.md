# 06 — Multi-language

Status: agreed · 2026-11-30
Location: `core/src/Localization/` · Basis: Laravel localization + `spatie/laravel-translatable`

## 1. Languages
| Code | Name | Direction | Built-in status |
|---|---|---|---|
| `id` | Bahasa Indonesia | LTR | complete, default |
| `en` | English | LTR | complete |
| `ar` | العربية | **RTL** | available (translation files included) |

- Other languages can be added by adding `lang/{code}/` files in core, modules, and apps.
- Language metadata: code, name, native name, direction (`ltr`/`rtl`), default date format.
- The **Language** settings: the default language and the active languages.
- No automatic translation (Google Translate/DeepL).

## 2. UI language
### Text sources
Priority order (higher overrides lower):
1. Overrides from the **Translations** page (database)
2. The app's `lang/` files
3. The module's `lang/` files (namespace `payment::`)
4. Core's `lang/` files (namespace `dk::`)

### Choosing the language
| Area | Order |
|---|---|
| Admin | user preference → default language |
| Frontend | URL prefix → default language |
| Email & notifications | recipient's language → default language |
| CLI | default language |

- The language switcher is in the admin topbar and in the frontend (a component the theme uses).
- The frontend does **not** redirect automatically based on the browser language (bad for SEO). Instead a suggestion bar appears: "This page is available in English".

### Translations page (admin)
- A list of texts per namespace (core, each module, the app) with a column per active language.
- Filters: "untranslated", "changed". A search box.
- Edit directly in the table. Changes are stored in the database, so the **original files are not modified and are not overwritten on update**.
- A "restore original text" button per row.
- JSON export/import per language (for a translator to work on outside the app).
- Permission: `core.translations.update`.

Table `dk_translations`:

| Column | Notes |
|---|---|
| `locale` | |
| `namespace` | `dk`, `payment`, `*` (app) |
| `group` | file name, e.g. `auth` |
| `key` | |
| `value` | |

All overrides are loaded into the cache per language.

## 3. Content language
- Translatable content columns are stored as JSON (`{"id": "...", "en": "..."}`) using `spatie/laravel-translatable`.
- Examples: news titles & bodies, pages, frontend menus, study programme/faculty names, product names.
- Official master data (e.g. student names, NIM) is **not** translated.
- In forms, translatable fields appear with **language tabs**. Tabs that are not filled in are marked.
- Only the default language is required.
- An empty translation → the default-language version is shown.
- Slugs are per language too: `/berita/wisuda-2026` and `/en/news/graduation-2026`.

## 4. Frontend URLs
- **The default language has no prefix**, other languages do:
  - `id` (default): `/berita/wisuda-2026`
  - `en`: `/en/news/graduation-2026`
  - `ar`: `/ar/...`
- Changing the default language in settings also changes which language has no prefix. This changes URLs, so there is a warning before saving.
- Addresses with the default-language prefix (e.g. `/id/berita/...` when the default is `id`) are permanently redirected (301) to the address without the prefix; the prefix of an inactive language → 404.
- `hreflang` tags and `<link rel="alternate">` on every page.
- A sitemap per language (by `module-seo`).
- Admin URLs do **not** use a language prefix.

## 5. RTL support
- `<html lang="{code}" dir="{ltr|rtl}">` in every layout (admin, auth, installer, frontend).
- **The UI kit must use Tailwind logical properties**: `ms-*`/`me-*`, `ps-*`/`pe-*`, `start-*`/`end-*`, `text-start`/`text-end`. Fixed-direction classes such as `ml-*`, `left-*`, `text-left` are **forbidden**. This rule is checked automatically in CI.
- In RTL the display is mirrored:
  - The admin sidebar moves to the right.
  - **The drawer appears from the left side** (the "end" side in RTL).
  - Arrow icons are flipped.
- Numbers, codes, and technical inputs (email, URL, NIM) stay LTR.
- A theme must declare RTL support in `theme.json` (`"rtl": true`). If the active theme does not support RTL, the admin is warned when enabling an RTL language.
- Arabic fonts from Google Fonts (e.g. Noto Naskh Arabic / IBM Plex Sans Arabic) are used automatically for the `ar` language.

## 6. Regional formats
- Dates, numbers, and currency are formatted according to the language in use (Carbon + PHP `intl`).
- The time zone and date format follow the user's preference (see [04](04-settings.md)).
- The PHP `intl` extension is in the installer's requirement list.

## 7. Rules for developers
- All UI text must go through `__()` / `@lang`. No text may be hard-coded in Blade.
- CI checks:
  - keys that exist in `id` but not in `en` (and vice versa)
  - keys used in code but missing from the language files
- Commands:

| Command | Purpose |
|---|---|
| `dk:lang:missing {locale}` | List keys that are not yet translated |
| `dk:lang:export {locale} {file}` | Export translations (files + DB overrides) |
| `dk:lang:import {locale} {file}` | Import into the database |
