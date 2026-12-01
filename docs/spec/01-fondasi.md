# 01 — Fondasi Teknis

Status: disepakati · 2026-11-30

## 1. Versi minimum
| Komponen | Versi |
|---|---|
| PHP | **8.4+** |
| Laravel | 13.x (upgrade ke 14 setelah Siakad MVP) |
| Livewire | 4.x |
| MySQL / MariaDB | 8.0+ / 10.6+ |
| PostgreSQL | 14+ |
| SQLite | 3.35+ |

PHP 8.4 dipilih karena `spatie/laravel-activitylog` 5.x dan `spatie/laravel-translatable` 6.x memerlukannya.

## 2. Dependensi
### Core (`digitalku-apps/core`)
| Paket | Fungsi |
|---|---|
| `laravel/framework` ^13 | Framework |
| `pragmarx/google2fa`, `bacon/bacon-qr-code` | 2FA TOTP + QR (login & 2FA ditulis sendiri, tanpa Fortify) |
| `livewire/livewire` ^4 | UI admin interaktif |
| `spatie/laravel-permission` ^8 | Role & permission |
| `spatie/laravel-activitylog` ^5 | Audit log |
| `spatie/laravel-translatable` ^6 | Konten multi-bahasa |
| `composer/semver` | Cek versi dependensi modul |

Settings registry ditulis sendiri karena butuh struktur Category → Card → Field.

### Modul
| Modul | Paket |
|---|---|
| `module-api` | `laravel/sanctum` |
| `module-backup` | `spatie/laravel-backup` |
| `module-media` | `spatie/laravel-medialibrary` |
| `module-import-export` | `openspout/openspout`, `barryvdh/laravel-dompdf` |
| `module-installer` | `laravel/prompts` (bawaan Laravel) |

### Frontend
Tailwind CSS v4, Alpine.js (via Livewire), Vite, ikon Lucide (Blade icons).

## 3. Penamaan
| Jenis | Paket Composer | Namespace PHP |
|---|---|---|
| Core | `digitalku-apps/core` | `Digitalku\Core\` |
| Modul | `digitalku-apps/module-{nama}` | `Digitalku\Modules\{Nama}\` |
| App | `digitalku-apps/app-{nama}` | `App\` |
| Theme | `digitalku-apps/theme-{app}` | — (tanpa PHP) |

| Jenis | Core | Modul |
|---|---|---|
| View | `dk::` | `{nama}::` (mis. `payment::`) |
| Config | `dk.*` | `dk-{nama}.*` |
| Route name | `dk.*` | `dk.{nama}.*` |
| URL admin | `/admin/...` | `/admin/{nama}/...` |
| Tabel DB | `dk_*` | `dk_{nama}_*` |
| Permission | `core.{resource}.{aksi}` | `{nama}.{resource}.{aksi}` |

## 4. Struktur `core`
```
core/
├── composer.json
├── module.json                 ← core juga punya versi & metadata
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
│   ├── Auth/                   ← login, 2FA, banner, wajib-2FA per role
│   ├── Access/                 ← role, permission, PermissionRegistry
│   ├── Users/                  ← manajemen user & profil
│   ├── Settings/               ← SettingsRegistry, store, cache, enkripsi
│   ├── Branding/               ← warna brand → CSS variables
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
│   ├── Attribution/            ← credit footer
│   └── Support/
└── tests/
```

## 5. Kontrak modul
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

### Struktur modul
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
Dimuat otomatis dari folder standar: migrasi, route, view, bahasa, config.

### Status & siklus hidup
- Status disimpan di tabel `dk_modules` (`name`, `version`, `enabled`, `installed_at`).
- Status di-cache ke `bootstrap/cache/dk-modules.php`, jadi saat boot tidak ada query DB.

| Aksi | Yang terjadi |
|---|---|
| Aktifkan | Cek `requires` (versi core & modul), jalankan migrasi, daftarkan permission, bangun ulang cache |
| Nonaktifkan | Route, menu, widget tidak dimuat. Data tetap ada. Ditolak jika modul lain yang aktif membutuhkannya |
| Update | Versi di `module.json` lebih baru dari DB → jalankan migrasi baru |
| Uninstall | Rollback migrasi modul (dengan konfirmasi), hapus baris status |

## 6. Cara app memuat core & modul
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
- Path repository membuat symlink, jadi perubahan core langsung berlaku di semua app.
- App hanya me-require modul yang dipakainya.

### Versi app
Setiap app punya `app.json` (nama, versi, versi core yang dibutuhkan). Versi di sini harus sama dengan tag rilis.

### Rilis
`tools/build/release.sh <app> <versi>` melakukan:
1. Salin app ke folder build.
2. Ganti path repository dengan versi tag.
3. Jalankan `composer install --no-dev --optimize-autoloader`.
4. Jalankan `vite build`.
5. Buat zip.
6. Unggah ke GitHub Release.

## 7. Titik ekstensi (registry)
| Registry | Diisi oleh | Dipakai untuk |
|---|---|---|
| `MenuRegistry` | core, modul, app | Sidebar admin (difilter permission) |
| `PermissionRegistry` | core, modul, app | Sinkronisasi permission ke DB |
| `SettingsRegistry` | core, modul, app | Halaman settings per kategori/card |
| `WidgetRegistry` | core, modul, app | Dashboard |
| `InstallerRegistry` | modul, app | Langkah installer tambahan |
| `ThemeRegistry` | core (scan `themes/`) | Pilihan template frontend |

## 8. Kualitas
- Test: Pest
- Static analysis: Larastan (level 6+)
- Format: Pint
- CI matrix: PHP 8.4 / 8.5 × MySQL / MariaDB / PostgreSQL / SQLite
