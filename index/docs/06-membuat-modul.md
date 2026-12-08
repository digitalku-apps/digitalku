# 06 — Membuat modul baru

Modul = paket Composer yang menambah fitur ke app mana pun tanpa mengenal app tersebut. Contoh: `module-payment`
dipakai Siakad Kampus dan Toko Online.

**Buat modul bila** fiturnya berguna untuk lebih dari satu app atau perlu bisa dinonaktifkan.
**Taruh di app bila** fiturnya khusus satu domain (mis. layanan surat desa).

## 1. Struktur

```
modules/module-{nama}/
├── composer.json
├── module.json
├── config/{nama}.php
├── database/migrations/
├── lang/{id,en,ar}/{nama}.php
├── resources/views/
├── routes/{web,admin,api}.php
├── src/{Nama}ServiceProvider.php
├── tests/            (Pest + Orchestra Testbench, testbench.yaml)
├── phpstan.neon.dist, phpunit.xml, pint.json
├── LICENSE, README.md
```

## 2. `composer.json`

```json
{
  "name": "digitalku-apps/module-{nama}",
  "type": "digitalku-module",
  "license": "AGPL-3.0-only",
  "require": { "php": "^8.4", "digitalku-apps/core": "*" },
  "autoload": { "psr-4": { "Digitalku\\Modules\\{Nama}\\": "src/" } }
}
```
Tipe `digitalku-module` membuat core menemukan modul otomatis dari `vendor/composer/installed.json`.

## 3. `module.json`

```json
{
  "name": "{nama}",
  "title": { "id": "…", "en": "…", "ar": "…" },
  "description": { "id": "…", "en": "…", "ar": "…" },
  "version": "0.1.0",
  "requires": { "core": "^0.1", "modules": { "media": "^0.1" } },
  "provider": "Digitalku\\Modules\\{Nama}\\{Nama}ServiceProvider"
}
```

## 4. Service provider

```php
namespace Digitalku\Modules\Kupon;

use Digitalku\Core\Modules\ModuleServiceProvider;

class KuponServiceProvider extends ModuleServiceProvider
{
    public function name(): string { return 'kupon'; }

    // Hook opsional: settings(), permissions(), menus(), widgets(), scopes(),
    // commandPalette(), notifications(), health(), profile()
}
```
Migrasi, route, view (`kupon::`), bahasa, dan config (`dk-kupon`) dimuat otomatis dari folder standar.
Rute admin otomatis berada di `/admin/kupon`, bernama `dk.kupon.*`, dan dilindungi `auth` + 2FA.

## 5. Penamaan

- Tabel `dk_{nama}_*`, izin `{nama}.{resource}.{aksi}`, perintah `dk:{nama}:*`.
- Modul tidak boleh memanggil kelas app. Butuh data dari app? Sediakan registry/kontrak di modul, app yang mengisinya
  (contoh: resolver tagihan di `module-payment`, `ImporterRegistry` di `module-import-export`).

## 6. Siklus hidup

| Aksi | Perintah | Yang terjadi |
|---|---|---|
| Aktifkan | `dk:module:enable {nama}` | Cek `requires`, migrasi, sinkron izin, bangun cache |
| Nonaktifkan | `dk:module:disable {nama}` | Route/menu/widget tidak dimuat, data tetap |
| Update | otomatis saat versi `module.json` naik | Migrasi baru dijalankan |
| Uninstall | `dk:module:uninstall {nama}` | Rollback migrasi (dengan konfirmasi) |

Status disimpan di tabel `dk_modules` dan di-cache ke `bootstrap/cache/dk-modules.php`.

## 7. Memasang ke app

1. Tambahkan `"digitalku-apps/module-{nama}": "@dev"` di `composer.json` app, lalu `composer update digitalku-apps/module-{nama}`.
2. `php artisan dk:module:sync` (atau aktifkan di Sistem → Modul).

## 8. Mendaftarkan modul baru

1. Tambahkan ke matrix modul di `.github/workflows/ci.yml`.
2. Tambahkan ke `split.json`.
3. Buat repo `digitalku-apps/module-{nama}` dengan commit awal README.
4. (Opsional) Daftarkan di Packagist.
5. Tambahkan baris di README repo index.
