# 11 — Troubleshooting & FAQ

## Instalasi

**Installer berhenti di tengah (koneksi putus, timeout).**
Buka lagi `/install` atau jalankan `php artisan dk:install`. Installer melanjutkan dari langkah terakhir.
Cek progres: `php artisan dk:install:status`. Log: `storage/logs/install.log`.

**`/install` menampilkan 404.**
Aplikasi sudah terpasang (`storage/installed.lock` ada). Pasang ulang hanya dengan
`php artisan dk:install --force --confirm-name="<nama institusi>"` (menghapus semua data).

**Syarat sistem merah: ekstensi tidak ada.**
Aktifkan ekstensi PHP di panel hosting (mis. "Select PHP Version" di cPanel), lalu muat ulang halaman.

**Halaman putih / error 500 setelah unggah.**
- `storage/` dan `bootstrap/cache/` belum bisa ditulis: `chmod -R u+rwX storage bootstrap/cache`.
- Versi PHP di bawah 8.4.
- Lihat `storage/logs/laravel.log`.

**`.env` atau `vendor/` bisa diakses dari browser.**
Document root belum diarahkan ke `public/`. Ubah di panel hosting. `.htaccess` di root hanya jaring pengaman untuk Apache.

## Tampilan

**Halaman admin tanpa gaya, konsol browser berisi `ERR_CONNECTION_REFUSED` ke `:5173`.**
Berkas `public/hot` tertinggal dari `npm run dev`. Hapus `public/hot` atau jalankan lagi `npm run dev`.

**Gambar tidak muncul.**
- `php artisan storage:link` belum dijalankan, atau symlink `public/storage` menunjuk ke folder lain (mis. setelah folder app disalin).
  Perbaiki: `php artisan storage:link --force`.
- `APP_URL` di `.env` tidak sama dengan alamat yang dibuka.

**Theme baru tidak muncul di pilihan.**
`php artisan dk:theme:list` menampilkan galat validasi (mis. `app` di `theme.json` salah, ada `@php`). Setelah
menambah paket theme jalankan `composer dump-autoload`.

**Teks tampil sebagai kunci (`desa::desa.menu.x`).**
Kunci belum ada di berkas bahasa aktif. Cek `php artisan dk:lang:missing`.

## Login & akses

**Semua Super Admin terkunci 2FA.** `php artisan dk:2fa:reset {username}`.

**Akun terkunci karena salah password.** `php artisan dk:user:unlock {username}`.

**Lupa password dan SMTP belum diatur.** `php artisan dk:user:password {username}`.

**Menu baru tidak muncul.** User belum punya izinnya. Jalankan `php artisan dk:permissions:sync`, lalu beri izin di Peran & izin.

**Modul baru tidak terbaca.** `php artisan dk:module:sync`; bila masih tidak ada, `php artisan dk:module:clear`.

## Email & antrean

**Email tidak terkirim.** Cek `php artisan dk:mail:test`. Tanpa cron dan tanpa worker, antrean `database` hanya
diproses saat ada kunjungan (paling sering sekali per menit). Pasang cron, atau worker (lihat [12 — Hosting](12-hosting.md)).

**Health menampilkan "scheduler belum pernah jalan".** Cron belum dipasang. Baris cron ada di layar akhir installer.

## Update & backup

**Update gagal "tanda tangan tidak valid".** Zip rusak atau bukan rilis resmi. Jangan dipaksa. Bila memakai fork,
atur `DK_UPDATE_PUBLIC_KEY` sesuai kunci fork.

**Update gagal di tengah.** Aplikasi mengembalikan file dan database dari backup otomatis. Lihat audit log dan
`storage/logs/laravel.log`. File sudah diganti tapi migrasi belum: `php artisan dk:update:finish`.

**Server tidak boleh menulis file aplikasi.** Update manual: timpa file dari zip baru (kecuali `.env` dan `storage/`),
lalu `php artisan dk:update:finish`.

**Restore di server baru, data terenkripsi tidak terbaca.** `APP_KEY` berbeda. Pakai `APP_KEY` dari `.env` lama
(lihat [13 — Panduan operator](13-panduan-operator.md)).

## Development

**Test lulus di SQLite, gagal di PostgreSQL CI.**
Penyebab umum:
- `FOR UPDATE` bersama agregat (`MAX()`, `COUNT()`) ditolak PostgreSQL. Kunci barisnya: `orderByDesc('urut')->lockForUpdate()->value('urut')`.
- Perbandingan string peka huruf besar/kecil, urutan default tanpa `orderBy`, tipe boolean/JSON.

**Larastan galat aneh pada view string setelah ganti cabang.** `vendor/bin/phpstan clear-result-cache`.

**`npm install` tidak memasang devDependencies.** Shell memakai `NODE_ENV=production`: `npm install --include=dev`.

**Situs `.test` (Laravel Herd) tidak bisa dibuka, padahal kemarin bisa.** DNS lokal Herd mati: `herd restart`.

**Split gagal `src refspec main does not match any`.** Repo tujuan masih kosong. Buat satu commit awal (README) di
repo itu, lalu jalankan ulang job yang gagal.

**Split gagal karena autentikasi.** `SPLIT_TOKEN` kedaluwarsa. Minta owner memperbarui (lihat [09 — Tugas owner](09-tugas-owner.md)).

**Livewire action bernama `upload` tidak jalan.** Nama itu bentrok dengan `$wire.upload` milik Livewire. Pakai nama lain.

**`@js(...)` di atribut komponen `<x-...>` tidak dikompilasi.** Hitung nilainya di luar atribut atau kirim sebagai properti.
