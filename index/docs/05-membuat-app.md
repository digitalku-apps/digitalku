# 05 — Membuat app baru

Sebuah app = proyek Laravel di `apps/app-{nama}` yang me-require core, modul, dan paket theme-nya. Logika
domainnya berada di `app/{Domain}/` dengan service provider yang berperilaku seperti modul.

Cara tercepat: **salin app yang paling mirip** (mis. `app-webdesa` untuk situs + layanan, `app-ecommerce` untuk
transaksi), ganti nama, buang domain lamanya. Langkah di bawah menjelaskan apa saja yang harus ada.

## 0. Spesifikasi

Tulis `docs/spec/NN-{nama}.md`: lingkup 1.0, struktur kode, peran, fitur per bagian, frontend & theme,
notifikasi, settings, installer & data demo, keputusan default, urutan pengerjaan. Tambahkan bagian di `TODO.md`.

## 1. Kerangka Laravel

```bash
cd apps
composer create-project laravel/laravel app-{nama} "^13.0"
```

`composer.json`:
```json
{
  "name": "digitalku-apps/app-{nama}",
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
    "digitalku-apps/theme-{nama}": "@dev"
  }
}
```
Tambahkan modul lain sesuai kebutuhan (`module-payment`, `module-shipping`, …).

## 2. Berkas wajib (salin dari app lain lalu sesuaikan)

| Berkas | Isi |
|---|---|
| `app.json` | `name`, `title` (id/en), `version`, `requires.core` |
| `config/dk-updater.php` | `public_key` resmi (sama untuk semua app) |
| `app/Models/User.php` | trait `HasAccess`, `HasTwoFactor`, `Auditable`, `PrefersLocale`; implements `HasLocalePreference` |
| `resources/css/app.css` | impor `dk.css` core + `@source` modul |
| `resources/js/app.js` | impor `dk.js` core |
| `vite.config.js` | `resolve.preserveSymlinks: true` |
| `package.json` | dependensi JS UI kit (salin dari app lain) |
| `phpstan.neon.dist`, `pint.json`, `phpunit.xml` | konfigurasi kualitas |
| `LICENSE`, `README.md`, `.gitattributes` | README: deskripsi, tangkapan layar, syarat, lisensi |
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

    public function permissions(PermissionRegistry $permissions): void { /* izin + role bawaan */ }
    public function menus(MenuRegistry $menu): void { /* sidebar */ }
    public function settings(SettingsRegistry $settings): void { /* Pengaturan → Toko */ }
}
```
Daftarkan di `bootstrap/providers.php`. Folder di bawah `app/{Domain}/` dimuat otomatis seperti modul:
`database/` (migrasi), `lang/{id,en,ar}/`, `resources/views/`, `routes/{web,admin}.php`.

## 4. Installer & data demo

Daftarkan dari provider:
```php
$this->callAfterResolving(InstallerRegistry::class, fn ($i) => $i
    ->add(new Install\TokoStep, after: 'identity')
    ->demo(Install\DemoSeeder::class));
```
- Langkah (`Step`) mendefinisikan `key()`, `fields()`, `rules()`, `handle()`. Biasanya ikut memilih theme.
- Seeder demo harus deterministik, tidak mengirim notifikasi, dan bisa dihapus tuntas (`Demo::recording` mencatat
  setiap baris yang dibuat; berkas ikut dihapus). Pakai data fiktif (mis. NIK kode wilayah 3201 99).

## 5. Frontend

- Controller halaman publik mengirim data siap pakai ke view; **theme tidak pernah membaca database**.
- Sediakan view cadangan di `resources/views/frontend/pages/*` untuk setiap halaman.
- Dokumentasikan kontrak data di README paket theme.
- Paket theme: lihat [07 — Membuat theme](07-membuat-theme.md). Minimal 2–3 theme bawaan.

## 6. Test

Pest di `tests/`. Wajib ada: izin per peran, alur utama, render semua halaman publik di setiap theme (termasuk
credit footer), installer step + demo create/remove, paritas bahasa.

## 7. CI, split, repo

1. `.github/workflows/ci.yml`: tambahkan filter path dan job app (salin job app lain).
2. `split.json`: tambahkan `{"path": "apps/app-{nama}", "repo": "app-{nama}"}` dan paket theme-nya.
3. Buat repo `digitalku-apps/app-{nama}` dan `theme-{nama}` (publik, dengan satu commit awal README agar split bisa push).
   Lihat [09 — Tugas owner](09-tugas-owner.md).
4. Push ke `main` → split jalan. Periksa job Split hijau.

## 8. Rilis pertama

Ikuti [03 — Update & rilis](03-update-dan-rilis.md#bagian-b--merilis-versi-baru-maintainer). Tambahkan app ke tabel
di README repo index.
