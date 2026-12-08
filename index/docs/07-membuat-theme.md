# 07 — Membuat theme

Theme mengatur **tampilan frontend publik** sebuah app. Admin tidak memakai theme (hanya warna brand, logo, mode gelap).
Satu paket `theme-{app}` berisi beberapa theme, satu folder per theme.

## Aturan

- **Tanpa PHP**: hanya Blade, CSS, JS, gambar. Tidak boleh ada berkas `.php` selain `.blade.php`, dan Blade tidak boleh
  memuat `@php` atau `<?php`. Pemeriksaan ini dijalankan saat theme diaktifkan.
- Theme tidak membaca database. Ia hanya memakai data yang dikirim app (kontrak data ada di README paket theme).
- Helper yang boleh dipakai: `setting()`, `theme_option()`, `asset_theme()`, `theme_layout()`, `menu()`, `__()`,
  komponen `<x-dk::...>` dan `<x-{app}::...>`.
- Layout wajib memanggil `<x-dk::theme.head />` di `<head>` dan `<x-dk::theme.body />` sebelum `</body>`.
- Footer wajib memuat `<x-dk::credit />`.
- CSS biasa tanpa build step, hanya properti logis (mendukung RTL).
- Halaman yang tidak disediakan theme otomatis memakai view cadangan app di dalam layout theme.

## Struktur

```
themes/theme-{app}/
├── composer.json        {"name": "digitalku-apps/theme-{app}", "type": "digitalku-theme", "require": {"digitalku-apps/core": "*"}}
├── README.md            kontrak data per halaman
├── LICENSE
└── {theme}/
    ├── theme.json
    ├── screenshot.png   1200×900
    ├── views/
    │   ├── layouts/default.blade.php
    │   ├── partials/
    │   └── pages/       home, dll. (sesuai "pages")
    └── assets/          CSS, JS, gambar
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
`options` otomatis tampil di Pengaturan → Tampilan → Opsi theme dan dibaca dengan `theme_option('hero_judul')`.

## Langkah

1. Salin theme yang ada di paket yang sama sebagai titik awal.
2. Ubah `name`, `title`, `description`, lalu desain ulang layout, halaman, dan CSS.
3. Uji: `php artisan dk:theme:list` (cek galat validasi), `php artisan dk:theme:activate {theme}`.
4. Tambahkan nama theme ke test render app (setiap halaman publik dirender di setiap theme).
5. Bila theme dipilih di installer, tambahkan ke konstanta `THEMES` di langkah installer app.
6. Perbarui README paket theme (tabel theme).

Untuk performa, aset theme bisa disalin ke `public/themes` agar dilayani langsung oleh web server: `php artisan dk:theme:publish`.

Theme resmi dibuat oleh pemilik proyek; pihak lain dapat mengajukan permintaan. Registry theme dan unduh dari
dalam app direncanakan.
