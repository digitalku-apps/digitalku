# 01 — Struktur repository

## Monorepo dan split

Semua kode dikembangkan di satu monorepo, [`digitalku-apps/digitalku`](https://github.com/digitalku-apps/digitalku).
Setiap paket di-*auto-split* oleh GitHub Action ke repo read-only sendiri di org `digitalku-apps`.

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
│   └── theme-<app>/          → digitalku-apps/theme-<app>   (satu folder per theme di dalamnya)
├── index/                    → digitalku-apps/index         (dokumentasi ini)
├── docs/
│   ├── spec/                 spesifikasi (tidak di-split)
│   └── lisensi-atribusi.md
├── tools/build/              skrip check, rilis, tanda tangan (tidak di-split)
├── split.json                daftar folder → repo
├── .github/workflows/
│   ├── ci.yml                test semua paket (hanya yang berubah)
│   └── split.yml             split ke repo read-only
├── TODO.md                   rencana kerja per fase
├── SECURITY.md
└── LICENSE
```

- Push ke `main` → semua paket di `split.json` di-split ke branch `main` repo masing-masing.
- Tag `<repo>-v<versi>` (mis. `app-webdesa-v1.0.1`) → hanya paket itu, dan repo tujuannya mendapat tag `v<versi>`.

## Jenis paket

| Jenis | Folder | Paket Composer | Tipe Composer | Namespace PHP |
|---|---|---|---|---|
| Core | `core/` | `digitalku-apps/core` | library | `Digitalku\Core\` |
| Modul | `modules/module-{nama}/` | `digitalku-apps/module-{nama}` | `digitalku-module` | `Digitalku\Modules\{Nama}\` |
| App | `apps/app-{nama}/` | `digitalku-apps/app-{nama}` | `project` | `App\` |
| Theme | `themes/theme-{app}/` | `digitalku-apps/theme-{app}` | `digitalku-theme` | — (tanpa PHP) |

Aturan ketergantungan:
- **core** tidak bergantung pada apa pun milik Digitalku.
- **modul** hanya bergantung pada core dan modul lain.
- **app** me-require core, modul yang dipakainya, dan paket theme-nya.
- **theme** hanya tampilan (Blade, CSS, JS, gambar).

## Konvensi penamaan

| Hal | Core | Modul | Domain app |
|---|---|---|---|
| View | `dk::` | `{nama}::` | `{domain}::` (mis. `desa::`) |
| Config | `dk.*` | `dk-{nama}.*` | — |
| Route name | `dk.*` | `dk.{nama}.*` | `dk.{domain}.*` |
| URL admin | `/admin/...` | `/admin/{nama}/...` | `/admin/{domain}/...` |
| Tabel DB | `dk_*` | `dk_{nama}_*` | bebas per app |
| Permission | `core.{resource}.{aksi}` | `{nama}.{resource}.{aksi}` | `{domain}.{resource}.{aksi}` |
| Perintah | `dk:*` | `dk:{nama}:*` | — |

## Susunan sebuah app

Contoh `apps/app-webdesa`:

```
app-webdesa/
├── app.json                  nama, judul, versi (= tag rilis), versi core yang dibutuhkan
├── composer.json             path repository ke ../../core, ../../modules/*, ../../themes/*
├── config/dk-updater.php     kunci publik resmi untuk verifikasi rilis
├── app/
│   ├── Models/User.php       memakai trait core: HasAccess, HasTwoFactor, Auditable, PrefersLocale
│   └── Desa/                 domain app, berperilaku seperti modul
│       ├── DesaServiceProvider.php   extends Digitalku\Core\Modules\ModuleServiceProvider
│       ├── database/         migrasi domain
│       ├── lang/{id,en,ar}/
│       ├── resources/views/
│       ├── routes/
│       ├── Install/          langkah installer + seeder data demo
│       └── <Fitur>/          Models, Livewire, Http, Policies per fitur
├── resources/views/frontend/ view cadangan halaman publik (dipakai bila theme tidak menyediakan)
├── tests/                    Pest
└── docs/screenshots/         gambar README (tidak ikut zip rilis)
```

## Susunan sebuah modul

```
module-{nama}/
├── composer.json             type: digitalku-module, autoload Digitalku\Modules\{Nama}\
├── module.json               nama, judul, deskripsi, versi, requires (core & modul), provider
├── config/{nama}.php         dibaca sebagai config dk-{nama}
├── database/migrations/
├── lang/{id,en,ar}/
├── resources/views/
├── routes/{web,admin,api}.php
├── src/{Nama}ServiceProvider.php
└── tests/                    Pest + Orchestra Testbench
```

## Susunan sebuah paket theme

```
theme-{app}/
├── composer.json             type: digitalku-theme
├── README.md                 kontrak data dari app
└── {theme}/                  satu folder per theme
    ├── theme.json
    ├── screenshot.png
    ├── views/layouts|partials|pages/
    └── assets/
```

## Titik ekstensi (registry di core)

| Registry | Hook di `ModuleServiceProvider` | Untuk |
|---|---|---|
| `MenuRegistry` | `menus()` | Sidebar admin (difilter izin) |
| `PermissionRegistry` | `permissions()` | Izin + role bawaan |
| `SettingsRegistry` | `settings()` | Halaman Pengaturan (kategori → card → field) |
| `WidgetRegistry` | `widgets()` | Dasbor |
| `ScopeRegistry` | `scopes()` | Cakupan data per user/role |
| `CommandRegistry` | `commandPalette()` | Palet perintah Ctrl+K |
| `NotificationRegistry` | `notifications()` | Jenis notifikasi |
| `HealthRegistry` | `health()` | Pemeriksaan kesehatan sistem |
| `ProfileRegistry` | `profile()` | Bagian tambahan di halaman profil |
| `InstallerRegistry` | `callAfterResolving` | Langkah installer + seeder demo |
| `ThemeManager` | otomatis | Theme dari paket `digitalku-theme` |
