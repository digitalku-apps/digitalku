# 00 — Ringkasan Keputusan Platform

Status: disepakati · 2026-11-30

## Tujuan
Kumpulan aplikasi Laravel open source, gratis, siap dipasang di hosting (termasuk shared hosting). Satu instalasi = satu institusi (single-tenant).

## Aplikasi
| App | Catatan |
|---|---|
| `app-siakad-kampus` | Perguruan tinggi + integrasi Neo Feeder PDDikti — **dibangun pertama** |
| `app-siakad-sekolah` | SD–SMA + integrasi Dapodik |
| `app-ecommerce` | Toko online mirip WooCommerce + kasir |
| `app-berita` | Portal berita |
| `app-webdesa` | Web desa |

## Repositori
- Pengembangan di **satu monorepo**.
- Tiap folder di-**auto-split** (splitsh, GitHub Action) ke repo sendiri di org GitHub **`digitalku-apps`**.
- Prefix repo: `core`, `app-*`, `module-*`, `theme-*`.

```
digitalku/
├── core/
├── apps/      app-siakad-kampus, app-siakad-sekolah, app-ecommerce, app-berita, app-webdesa
├── modules/   module-installer, module-updater, module-backup, module-media,
│              module-import-export, module-seo, module-api, module-payment,
│              module-shipping, module-feeder, module-dapodik
├── themes/    theme-<app>/ (template sebagai folder: classic/, modern/, ...)
├── tools/build/
├── docs/
└── .github/workflows/
```

Aturan: **modular selalu**. Modul hanya bergantung pada `core` atau modul lain, tidak pernah pada app.

## Lisensi & atribusi
- **AGPL-3.0 + syarat tambahan Pasal 7(b)**: atribusi "Powered by Digitalku" di footer wajib dipertahankan.
- Credit footer dirender oleh core (bukan theme).
- Jika credit dihapus: banner peringatan di admin, lalu setelah 3 hari aplikasi berhenti melayani (503).
- Aplikasi gratis penuh. Theme premium mungkin ada di masa depan.

## Fitur wajib di semua app
**Fondasi**
- Login + 2FA (TOTP, recovery code, peringatan jika belum aktif)
- Settings per kategori → card
- Brand theme color (CSS variables, logo, favicon, dark mode)
- Installer CLI + web (bahasa, database, admin, theme)
- Multi bahasa (UI + konten)
- Database pilihan: MySQL/MariaDB/PostgreSQL/SQLite
- Theme engine (template bisa diganti kapan saja)

**Operasional**
- Role & permission
- Audit log
- Manajemen user & profil
- Dashboard
- Notifikasi (in-app + email)
- Konfigurasi SMTP
- Self-update
- Backup & restore
- Health / requirement check
- Maintenance mode
- Import/export (Excel, PDF, CSV)
- SEO & meta
- Media manager
- API (Sanctum)
- Log viewer

**Tidak termasuk**
- Notifikasi WhatsApp
- Multi-tenant
- Payment gateway di core (hanya `module-payment`, dipakai app tertentu)

## UI
- Admin: UI kit sendiri (Blade + Livewire + Alpine + Tailwind v4). **Tanpa Filament.**
- **Semua modal = drawer kanan**, kecuali dialog konfirmasi (modal tengah).
- **Tombol Bantuan di setiap halaman admin** (topbar). Diklik → tur yang menyorot fitur satu per satu. Elemen fitur diberi `data-help="…"` (opsional `data-help-title`); komponen core (header, toolbar tabel, aksi baris, topbar, menu) sudah diberi, halaman baru wajib menambah `data-help` untuk fitur khususnya, teks lewat `__()` di id/en/ar.
- **Aksi baris tabel lebih dari 3 → satu menu hamburger** (aksi berbahaya paling bawah); 3 atau kurang tetap ikon.
- **Sidebar mengingat posisi scroll** antar halaman dan selalu menampilkan item aktif.
- **Upload selalu memberi kabar**: berkas melebihi batas (PHP/Livewire) ditolak dengan pesan berisi batasnya; unggahan gagal tampil sebagai toast.
- **Error sistem selalu memberi peringatan + kontak support** (`support@digitalku.com`, bisa diganti `DK_SUPPORT_EMAIL` / `config('dk.support.email')`): request admin gagal (HTTP 5xx atau koneksi putus) → toast merah berisi email support (dari core, otomatis di semua app/modul); halaman error 5xx juga menampilkannya. Kontak support juga selalu tampil di footer admin dan halaman login. Jangan menelan exception diam-diam; error yang ditangani sendiri tetap menyebut kontak support lewat `__('dk::ui.error.support', ['email' => config('dk.support.email')])`.
- **Kartu info (stat-card) berwarna solid** (latar penuh, teks putih, tanpa transparansi), bukan putih polos, dan **kartu sebaris tidak satu warna**: tiap kartu diberi `variant` berbeda (primary/info/accent/success, status pakai warning/danger/success). Konten biasa tetap `dk-card` putih.
- Admin satu tampilan seragam. Yang bisa diubah hanya warna brand, logo, dan dark mode.

## Theme
- Theme hanya **tampilan**: Blade + CSS + aset + `theme.json`, tanpa PHP.
- Hanya untuk frontend publik.
- Semua theme dibuat oleh pemilik proyek. Pihak lain hanya bisa mengajukan permintaan.
- Registry resmi + download dari dalam app: **setelah Siakad MVP**. MVP memakai 2–3 theme bawaan.

## Distribusi
- End-user menerima **zip per app** berisi core + modul + `vendor/` + aset hasil build.
- Server tidak membutuhkan Composer, Node, maupun Git.
