# 15 — Architecture

## Package layers

```mermaid
flowchart TB
    subgraph Theme["Themes (Blade/CSS, no PHP)"]
        T1[theme-siakad-kampus]
        T2[theme-ecommerce]
        T3[theme-berita]
        T4[theme-webdesa]
    end
    subgraph Apps["Apps (Laravel projects)"]
        A1[app-siakad-kampus]
        A2[app-ecommerce]
        A3[app-berita]
        A4[app-webdesa]
    end
    subgraph Modules["Modules"]
        M1[installer] & M2[updater] & M3[backup] & M4[media]
        M5[import-export] & M6[seo] & M7[api]
        M8[payment] & M9[shipping] & M10[feeder] & M11[attendance]
    end
    Core[core]

    A1 --> T1
    A2 --> T2
    A3 --> T3
    A4 --> T4
    Apps --> Modules
    Apps --> Core
    Modules --> Core
```

Dependencies only point downwards. A module does not know apps; a theme does not know the database.

## Module use per app

| Module | Campus Academic System | Online Store | News | Village Website |
|---|:-:|:-:|:-:|:-:|
| installer, updater, backup, media, import-export, seo, api | ✓ | ✓ | ✓ | ✓ |
| payment | ✓ | ✓ | | |
| shipping | | ✓ | | |
| feeder | ✓ | | | |
| attendance | ✓ | | | |

## Booting a request

```mermaid
sequenceDiagram
    participant B as Browser
    participant L as Laravel
    participant C as Core
    participant M as Modules & app domain
    participant T as Theme
    L->>C: CoreServiceProvider (settings, locale, branding, theme)
    C->>M: ModuleManager loads providers from the dk-modules.php cache
    M->>C: register menus, permissions, settings, widgets, routes
    B->>L: GET /kabar
    L->>M: the controller prepares data
    M->>T: view theme::pages/kabar-list (falls back to the app view)
    T-->>B: HTML + credit footer
```

## From development to release

```mermaid
flowchart LR
    Dev[Commit to the monorepo] --> CI[CI: Pint, Larastan, Pest × 4 DBs]
    Dev --> Split[split.yml]
    Split --> Repos[read-only repos core/app/module/theme/index]
    Tag[Tag app-x-v1.2.0] --> Split
    Split --> AppTag[tag v1.2.0 in the app repo]
    Build[release.sh + DK_SIGNING_KEY] --> Zip[zip + sha256 + sig + json]
    Zip --> Rel[GitHub Release in the app repo]
```

## Self-update flow on an installation

```mermaid
flowchart TD
    Check[Daily release check / button] --> New{New version?}
    New -- no --> Done
    New -- yes --> Notif[Notify the Super Admin]
    Notif --> Click[Press Update + confirm password]
    Click --> Pre[Pre-check requirements & disk] --> MM[Maintenance] --> BK[Automatic backup]
    BK --> DL[Download zip] --> V{sha256 & signature match?}
    V -- no --> Abort[Abort, show the error]
    V -- yes --> Replace[Replace files, keep .env & storage]
    Replace --> Mig[Migrate, sync permissions, cache]
    Mig --> OK{Succeeded?}
    OK -- yes --> Audit[Maintenance off, record audit]
    OK -- no --> RB[Roll back files & database from the backup]
```

## Data & storage

| Location | Contents |
|---|---|
| Database | Application data, settings (`dk_settings`), module state (`dk_modules`), audit, notifications, queue, sessions |
| `storage/app/public` | Public files (photos, article images) |
| `storage/app/private` | Private files (documents, letter PDFs, attachments) |
| `storage/dk-backups` | Local backups |
| Disk `dk-remote` (optional) | S3/R2 for media and backups |
| `bootstrap/cache/dk-modules.php` | Module state cache (no query at boot) |
