# 04 — Alur kerja development

## Syarat

- PHP 8.4+ (CI juga menguji 8.5), Composer 2
- Node 22+, npm (bila shell memakai `NODE_ENV=production`, pasang dengan `npm install --include=dev`)
- Opsional: MySQL/MariaDB/PostgreSQL untuk menguji driver selain SQLite

## Menyiapkan

```bash
git clone https://github.com/digitalku-apps/digitalku.git && cd digitalku

# core
(cd core && composer install && vendor/bin/pest)

# sebuah app
cd apps/app-webdesa
composer install                 # core, modul, theme terhubung lewat symlink (path repository)
cp .env.example .env && php artisan key:generate
npm install && npm run build     # atau npm run dev
php artisan serve                # lalu buka /install
```

Perubahan di `core/`, `modules/`, atau `themes/` langsung berlaku di semua app karena symlink.
Vite memakai `preserveSymlinks: true`; CSS app mengimpor `vendor/digitalku-apps/core/resources/css/dk.css`.

Bila berkas `public/hot` tertinggal setelah `npm run dev` dihentikan, hapus agar halaman tidak mencari server Vite.

## Pemeriksaan kualitas

| Alat | Perintah per paket |
|---|---|
| Format | `vendor/bin/pint` (`--test` untuk cek saja) |
| Static analysis | `vendor/bin/phpstan analyse` (Larastan level 6+) |
| Test | `vendor/bin/pest` |
| CSS logis (RTL) | `tools/build/check-logical-css.sh` |

Semua sekaligus: `tools/build/check.sh` dari root monorepo.

Test modul memakai SQLite memori; untuk driver lain: `DK_TEST_DB=mysql|mariadb|pgsql` + `DB_*`.

## CI

`.github/workflows/ci.yml` hanya menjalankan job untuk paket yang berubah (`dorny/paths-filter`):
- core & modul: PHP 8.4 / 8.5
- app: PHP 8.4 / 8.5 × SQLite / MySQL / MariaDB / PostgreSQL
- module-backup: uji dump/restore di MySQL, MariaDB, PostgreSQL

Kode harus portabel ke keempat database (mis. PostgreSQL menolak `FOR UPDATE` bersama fungsi agregat).

## Aturan kerja

- **Spesifikasi dulu.** Fitur besar ditulis di `docs/spec/NN-*.md`, keputusan dicatat, baru dibangun.
- **Rencana di `TODO.md`.** Centang item di commit yang sama dengan pekerjaannya.
- **Satu commit = satu langkah utuh** dengan test. Pesan commit: `<paket>: <ringkasan>` dalam bahasa Indonesia.
- **Tanpa dependensi pihak ketiga baru** tanpa persetujuan pemilik. Cek lisensi (harus boleh diredistribusi).
- Jangan menyunting repo hasil split; semua perubahan lewat monorepo.

## Aturan UI admin (wajib)

- UI kit sendiri: Blade + Livewire 4 + Alpine + Tailwind v4. **Tanpa Filament.**
- Form tambah/ubah = **drawer kanan**; hanya dialog konfirmasi yang modal tengah.
- Setiap fitur di halaman baru diberi `data-help="…"` untuk tur Bantuan.
- Aksi baris lebih dari 3 → satu menu hamburger (aksi berbahaya paling bawah).
- Stat-card berwarna solid, kartu sebaris tidak satu warna.
- Upload selalu memberi kabar (batas ukuran, gagal → toast). Error sistem selalu menyebut kontak support.
- CSS hanya properti logis (`margin-inline-start`, bukan `margin-left`) agar RTL benar.

## Multi-bahasa

- Semua teks lewat `__()`. Kunci wajib ada di **id, en, ar** (paritas dicek test di core; untuk app jalankan `dk:lang:missing`).
- Konten yang bisa diterjemahkan memakai `spatie/laravel-translatable`.
- URL bahasa non-default diberi prefix (`/en/...`).

## Keamanan

- Jangan commit `.env`, kunci, token, atau data pribadi. Kredensial pihak ketiga (Feeder, Midtrans, Biteship) disimpan
  terenkripsi di settings dan tidak pernah ditulis ke log.
- Data pribadi (mis. NIK) disimpan terenkripsi dan ditampilkan tersamar.
- Rute admin modul otomatis mendapat `auth` + `dk.2fa` + `dk.locale`.
