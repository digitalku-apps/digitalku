# 06 — Multi-bahasa

Status: disepakati · 2026-11-30
Lokasi: `core/src/Localization/` · Basis: Laravel localization + `spatie/laravel-translatable`

## 1. Bahasa
| Kode | Nama | Arah | Status bawaan |
|---|---|---|---|
| `id` | Bahasa Indonesia | LTR | lengkap, default |
| `en` | English | LTR | lengkap |
| `ar` | العربية | **RTL** | tersedia (file terjemahan disertakan) |

- Bahasa lain bisa ditambah dengan menambah file `lang/{kode}/` di core, modul, dan app.
- Metadata bahasa: kode, nama, nama asli, arah (`ltr`/`rtl`), format tanggal default.
- Settings **Bahasa**: bahasa default dan bahasa yang aktif.
- Tidak ada terjemahan otomatis (Google Translate/DeepL).

## 2. Bahasa UI
### Sumber teks
Urutan prioritas (yang di atas menimpa yang di bawah):
1. Ubahan dari halaman **Terjemahan** (database)
2. File `lang/` milik app
3. File `lang/` milik modul (namespace `payment::`)
4. File `lang/` milik core (namespace `dk::`)

### Penentuan bahasa
| Area | Urutan |
|---|---|
| Admin | preferensi user → bahasa default |
| Frontend | awalan URL → bahasa default |
| Email & notifikasi | bahasa penerima → bahasa default |
| CLI | bahasa default |

- Pemilih bahasa ada di topbar admin dan di frontend (komponen yang dipakai theme).
- Frontend **tidak** mengalihkan otomatis berdasarkan bahasa browser (buruk untuk SEO). Sebagai gantinya muncul bar saran: "Halaman ini tersedia dalam English".

### Halaman Terjemahan (admin)
- Daftar teks per namespace (core, tiap modul, app) dengan kolom per bahasa aktif.
- Filter: "belum diterjemahkan", "sudah diubah". Kotak cari.
- Edit langsung di tabel. Ubahan disimpan di database, jadi **file asli tidak diubah dan tidak tertimpa saat update**.
- Tombol "kembalikan ke teks asli" per baris.
- Export/import JSON per bahasa (untuk dikerjakan penerjemah di luar app).
- Hak akses: `core.translations.update`.

Tabel `dk_translations`:

| Kolom | Catatan |
|---|---|
| `locale` | |
| `namespace` | `dk`, `payment`, `*` (app) |
| `group` | nama file, mis. `auth` |
| `key` | |
| `value` | |

Semua ubahan dimuat ke cache per bahasa.

## 3. Bahasa konten
- Kolom konten yang bisa diterjemahkan disimpan sebagai JSON (`{"id": "...", "en": "..."}`) memakai `spatie/laravel-translatable`.
- Contoh: judul & isi berita, halaman, menu frontend, nama prodi/fakultas, nama produk.
- Data master yang bersifat resmi (mis. nama mahasiswa, NIM) **tidak** diterjemahkan.
- Di form, field yang bisa diterjemahkan tampil dengan **tab bahasa**. Tab yang belum terisi diberi tanda.
- Hanya bahasa default yang wajib diisi.
- Terjemahan kosong → tampil versi bahasa default.
- Slug juga per bahasa: `/berita/wisuda-2026` dan `/en/news/graduation-2026`.

## 4. URL frontend
- **Bahasa default tanpa awalan**, bahasa lain dengan awalan:
  - `id` (default): `/berita/wisuda-2026`
  - `en`: `/en/news/graduation-2026`
  - `ar`: `/ar/...`
- Mengganti bahasa default di settings ikut mengubah bahasa mana yang tanpa awalan. Ini mengubah URL, jadi ada peringatan sebelum disimpan.
- Alamat dengan awalan bahasa default (mis. `/id/berita/...` saat default `id`) dialihkan permanen (301) ke alamat tanpa awalan; awalan bahasa yang tidak aktif → 404.
- Tag `hreflang` dan `<link rel="alternate">` di setiap halaman.
- Sitemap per bahasa (oleh `module-seo`).
- URL admin **tidak** memakai awalan bahasa.

## 5. Dukungan RTL
- `<html lang="{kode}" dir="{ltr|rtl}">` di semua layout (admin, auth, installer, frontend).
- **UI kit wajib memakai properti logis Tailwind**: `ms-*`/`me-*`, `ps-*`/`pe-*`, `start-*`/`end-*`, `text-start`/`text-end`. Kelas arah tetap seperti `ml-*`, `left-*`, `text-left` **dilarang**. Aturan ini dicek otomatis di CI.
- Saat RTL, tampilan dicerminkan:
  - Sidebar admin pindah ke kanan.
  - **Drawer muncul dari sisi kiri** (sisi "akhir" dalam RTL).
  - Ikon panah dibalik.
- Angka, kode, dan input teknis (email, URL, NIM) tetap LTR.
- Theme wajib menyatakan dukungan RTL di `theme.json` (`"rtl": true`). Kalau theme aktif tidak mendukung RTL, admin diperingatkan saat mengaktifkan bahasa RTL.
- Font Arab dari Google Fonts (mis. Noto Naskh Arabic / IBM Plex Sans Arabic) dipakai otomatis untuk bahasa `ar`.

## 6. Format regional
- Tanggal, angka, dan mata uang diformat sesuai bahasa yang dipakai (Carbon + PHP `intl`).
- Zona waktu dan format tanggal mengikuti preferensi user (lihat [04](04-settings.md)).
- Ekstensi PHP `intl` masuk daftar requirement installer.

## 7. Aturan untuk developer
- Semua teks UI wajib lewat `__()` / `@lang`. Tidak boleh ada teks tertanam langsung di Blade.
- CI memeriksa:
  - key yang ada di `id` tapi tidak ada di `en` (dan sebaliknya)
  - key yang dipakai di kode tapi tidak ada di file bahasa
- Perintah:

| Perintah | Fungsi |
|---|---|
| `dk:lang:missing {locale}` | Daftar key yang belum diterjemahkan |
| `dk:lang:export {locale} {file}` | Export terjemahan (file + ubahan DB) |
| `dk:lang:import {locale} {file}` | Import ke database |
