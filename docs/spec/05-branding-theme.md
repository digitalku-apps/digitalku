# 05 — Branding & Kontrak Theme

Status: disepakati · 2026-11-30
Lokasi: `core/src/Branding/`, `core/src/Theme/`

## 1. Branding
Berlaku untuk admin **dan** frontend.

### Logo
| Aset | Dipakai di |
|---|---|
| Logo terang | header di latar terang |
| Logo gelap | header di latar gelap / dark mode |
| Logo ikon (persegi) | sidebar collapse, PWA |
| Favicon | browser (dibuat otomatis ke 16/32/180/512 px) |
| Logo dokumen | email, PDF, kop surat |

### Warna
- **Primary** wajib.
- **Secondary** dan **accent** opsional. Kalau kosong, dibuat otomatis dari primary (secondary = netral bernuansa primary, accent = warna komplementer).
- Warna status: success, warning, danger, info. Ada default, bisa diubah.
- Tiap warna dibuat shade **50–950** (ruang warna OKLCH) lalu dikeluarkan sebagai CSS variables:
  ```css
  :root {
    --dk-primary-50: ...;  ...  --dk-primary-950: ...;
    --dk-secondary-50: ...; ...
  }
  ```
- CSS variables dirender inline di `<head>` dan di-cache, jadi tidak perlu rebuild aset.
- Peringatan kontras WCAG AA jika teks di atas warna primary sulit dibaca.
- Dark mode: terang / gelap / ikut sistem. Default global, bisa ditimpa per user.

### Font
- Sumber: **Google Fonts** (default).
- Dua pilihan: font heading dan font body, dari daftar terkurasi ±20 font populer (Inter, Plus Jakarta Sans, Poppins, Public Sans, Roboto, Nunito, …).
- Jika gagal dimuat (server offline), font sistem dipakai sebagai cadangan.

## 2. Kontrak theme (frontend publik)
### Struktur
```
themes/theme-siakad-kampus/
└── modern/
    ├── theme.json
    ├── screenshot.png          ← 1200×900
    ├── views/
    │   ├── layouts/default.blade.php   ← wajib (+ layout lain sesuai "layouts")
    │   ├── partials/{header,footer,nav}.blade.php
    │   └── pages/{home,news,news-detail,page,contact,pmb}.blade.php
    └── assets/                 ← CSS/JS/gambar sudah di-build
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

### Aturan
- **Tanpa PHP.** Hanya Blade, CSS, JS, dan gambar.
- Blade theme hanya boleh memakai:
  - data yang dikirim app ke view (kontrak data per halaman, didokumentasikan per app)
  - komponen `<x-dk::...>` dan `<x-{app}::...>`
  - helper resmi: `setting()`, `theme_option()`, `asset_theme()`, `menu()`, `__()`
- Opsi di `options` otomatis muncul sebagai card **Tampilan → Opsi Theme**.
- **Fallback:** halaman yang tidak disediakan theme memakai view default app.
- Credit footer disisipkan oleh core di semua layout, bukan oleh theme.
- Saat theme dipasang/diaktifkan dilakukan pengecekan: versi core cocok, `app` cocok, tidak ada file `.php` selain `.blade.php`, dan Blade tidak mengandung `@php` / `<?php`.

### Implementasi (1.12)
- Paket theme = Composer `type: digitalku-theme` (satu repo per app, satu folder per theme), atau folder di `config('dk.themes.paths')`.
- View theme dipanggil lewat namespace `theme::` (mis. `view('theme::pages.home')`); kalau theme tidak punya file itu, dipakai `resources/views/frontend/` milik app.
- Layout wajib memanggil `<x-dk::theme.head />` di `<head>` dan `<x-dk::theme.body />` sebelum `</body>` (meta, warna brand, hreflang, kode kustom, bar pratinjau, bar saran bahasa). Slot credit: `<x-dk::credit />` di footer; kalau tidak ada, `theme.body` menyisipkannya.
- Halaman memakai `@extends(theme_layout($layout ?? null, '<jenis>'))`; default per jenis diatur app: `ThemeManager::pageLayout('pmb', 'landing')`.
- Aset: disalin ke `public/themes/{nama}` saat aktivasi (`dk:theme:publish`); kalau `public/` tidak bisa ditulis, dilayani lewat route `/_theme/{nama}/{path}`.
- Menu frontend: `FrontMenu` (lokasi + sumber item dari app/modul), dibaca theme lewat `menu('header')`.
- CLI: `dk:theme:list`, `dk:theme:activate`, `dk:theme:publish`, `dk:custom-code:disable`.

### Ganti theme
- **Tampilan → Theme**: kartu-kartu theme dengan screenshot.
- Tombol **Preview** membuka frontend dengan theme itu hanya untuk admin yang sedang melihat (lewat sesi), tanpa mengubah tampilan untuk publik.
- Tombol **Aktifkan** dengan konfirmasi.
- Opsi theme disimpan per theme, jadi saat kembali ke theme lama pengaturannya tetap ada.

### Theme buatan sendiri (`themes-custom/`) — direncanakan, belum dikerjakan
Disepakati 2026-12-03, dikerjakan nanti:
- Folder `themes-custom/` di root app dipindai otomatis (bawaan `dk.themes.paths`); tiap subfolder dengan `theme.json` muncul di Tampilan → Theme tanpa update app.
- Folder itu **dipertahankan saat self-update** (ditambahkan ke daftar preserve updater, spec 09 §5) dan ikut backup.
- Aturan validasi sama dengan theme resmi (tanpa PHP mentah, `app` cocok, versi core); dokumentasi singkat cara membuat theme di README theme.
- Unggah zip / unduh dari registry tetap menunggu registry resmi.

### Situs publik aktif/nonaktif
**Tampilan → Situs publik** (`appearance.frontend.mode`), berlaku untuk semua route `Route::dkLocalized()` (middleware `dk.frontend`):
- `theme` (bawaan): situs publik memakai theme aktif.
- `off`: beranda (`/`, `/{locale}`) dialihkan ke halaman login, halaman frontend lain 404. Untuk kampus yang punya situs sendiri atau sedang membuat theme sendiri.
- `redirect`: semua halaman frontend dialihkan ke `appearance.frontend.redirect_url` (situs kampus sendiri); tanpa URL valid dianggap `off`.
- Pengelola tampilan (`core.settings.appearance`) tetap melihat situs dalam mode apa pun, supaya theme buatan sendiri bisa dibangun dan dipratinjau sebelum dibuka.

## 3. Layout per halaman
- Tiap halaman/konten (mis. halaman statis, PMB) bisa memilih layout dari daftar `layouts` milik theme aktif.
- App bisa menetapkan layout default per jenis halaman. Contoh: PMB memakai `landing`.
- Kalau layout yang dipilih tidak ada di theme aktif, dipakai `default`.

## 4. Custom CSS & JS
Lokasi: **Tampilan → Kode Kustom**.

| Field | Disisipkan di |
|---|---|
| CSS kustom | `<head>` frontend, setelah CSS theme |
| JS di `<head>` | `<head>` frontend |
| JS sebelum `</body>` | akhir `<body>` frontend |

Pengaman:
- Hanya **Super Admin** yang boleh mengubah, dengan konfirmasi password, dan tercatat di audit log (isi lama & baru).
- **Hanya berlaku di frontend**, tidak di admin. Kode yang rusak tidak bisa mengunci admin.
- Editor dengan syntax highlight.
- Riwayat 10 versi terakhir, bisa dikembalikan.
- Toggle "nonaktifkan kode kustom" untuk mematikan cepat tanpa menghapus isinya.
- Darurat: `php artisan dk:custom-code:disable`.
- Peringatan di UI: JS kustom berjalan dengan hak penuh di browser pengunjung, jadi tempel kode hanya dari sumber tepercaya.

## 5. Settings yang ditambahkan
| Kategori | Card | Field |
|---|---|---|
| Branding | Logo & favicon | logo terang, gelap, ikon, favicon, dokumen |
| Branding | Warna | primary, secondary, accent, status, mode default |
| Branding | Font | heading, body |
| Tampilan | Theme | theme aktif (halaman khusus) |
| Tampilan | Opsi Theme | dari `theme.json` |
| Tampilan | Kode Kustom | CSS, JS head, JS body, toggle nonaktif |

## 6. Gaya visual admin
Status: disepakati · 2026-11-30

**Keputusan:** UI kit Tailwind buatan sendiri dengan **gaya mirip Mantis** (CodedThemes). Hanya untuk **admin dashboard**.

### Alasan
- Mantis Pro melarang redistribusi ("publishing the original product files"), sehingga tidak boleh masuk repo publik AGPL walaupun lisensinya dimiliki.
- Versi utama Mantis adalah React + MUI, tidak cocok dengan stack Blade + Livewire + Tailwind.

### Aturan
- Yang ditiru hanya **gaya**: tata letak, kepadatan, bentuk card, hierarki tipografi.
- **Tidak menyalin** CSS, JS, ilustrasi, ikon, gambar, atau aset lain dari Mantis (Pro maupun free).
- Semua kode komponen ditulis sendiri di `core/resources/views/components/`.

### Arah visual
| Elemen | Gaya |
|---|---|
| Layout | Sidebar kiri terang (collapse jadi ikon), topbar putih tipis, konten berlatar abu sangat muda |
| Card | Putih, radius 8px, border tipis, bayangan minimal, header card dengan judul + aksi di kanan |
| Stat card | Angka besar, label kecil, badge tren (naik/turun) berwarna |
| Tipografi | Public Sans (default), heading tebal sedang, teks 14px |
| Warna | Mengikuti brand color (primary default biru) + warna status |
| Tabel | Header abu muda, baris berjarak, hover halus, aksi di kolom kanan |
| Form | Label di atas input, input border tipis, fokus ring warna primary |
| Drawer | Panel kanan putih, header + footer menempel |
| Dark mode | Latar navy gelap, card sedikit lebih terang |

Frontend publik tetap memakai theme (lihat bagian 2), bukan gaya ini.
