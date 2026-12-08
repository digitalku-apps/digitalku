# 02 — Instalasi

Panduan untuk memasang app di server. Untuk lingkungan development, lihat [04 — Alur kerja development](04-alur-kerja-development.md).

## Syarat server

| Komponen | Versi |
|---|---|
| PHP | 8.4+ dengan ekstensi `bcmath, ctype, curl, dom, fileinfo, filter, gd, intl, mbstring, openssl, pdo, tokenizer, xml, zip` + driver PDO database; disarankan `opcache, imagick, exif`; `sodium` untuk verifikasi rilis saat update |
| Database | MySQL 8.0+ / MariaDB 10.6+ / PostgreSQL 14+ / SQLite 3.35+ |
| Web server | Apache / Nginx / LiteSpeed, document root ke folder `public/` |
| Cron | Disarankan (tanpa cron ada cadangan otomatis) |

Installer memeriksa syarat ini sendiri dan menolak lanjut bila ada yang merah.

## 1. Unduh

Ambil zip rilis terbaru dari halaman Releases repo app, mis.
[`app-webdesa/releases`](https://github.com/digitalku-apps/app-webdesa/releases). Setiap rilis berisi:

| Berkas | Fungsi |
|---|---|
| `app-<nama>-v<versi>.zip` | Aplikasi lengkap (core, modul, `vendor/`, aset jadi) |
| `.zip.sha256` | Checksum |
| `.zip.sig` | Tanda tangan Ed25519 |
| `.json` | Manifest (versi core, modul, theme yang dibundel) |

Cek checksum bila perlu: `shasum -a 256 -c app-webdesa-v1.0.0.zip.sha256`.

## 2. Unggah & arahkan domain

1. Ekstrak zip ke folder di server (mis. `/home/user/webdesa`).
2. Arahkan document root domain ke `…/webdesa/public`.
   - Bila hosting tidak bisa mengubah document root, `.htaccess` di root memblokir `.env`, `storage/`, `vendor/`
     dan meneruskan request ke `public/`; installer juga memberi peringatan.
3. Pastikan `storage/` dan `bootstrap/cache/` bisa ditulis web server.

## 3. Jalankan installer

### Lewat browser
Buka `https://domain-anda/install`. Langkahnya:

1. Bahasa
2. Syarat sistem
3. Database (tes koneksi, menulis `.env`, membuat `APP_KEY`)
4. Migrasi bertahap
5. Email/SMTP (opsional)
6. Super Admin
7. 2FA (opsional, disarankan)
8. Identitas institusi (nama, logo, warna, zona waktu)
9. Langkah khusus app (mis. tahun akademik, data toko, identitas desa, pilihan theme)
10. Data demo (ya/tidak, bisa dihapus nanti)
11. Selesai: baris cron dan tautan login. Installer lalu dikunci (`storage/installed.lock`).

Installer tahan gagal: bila terputus, buka lagi dan ia melanjutkan dari langkah terakhir.

### Lewat CLI
```bash
php artisan dk:install                      # interaktif
php artisan dk:install:status               # lihat progres
```

### Tanpa interaksi (otomasi panel hosting)
```bash
php artisan dk:install --answers=install.json --no-interaction
```
Contoh `install.json`:
```json
{
  "locale": "id",
  "accept_license": true,
  "url": "https://desa.example.id",
  "database": { "driver": "mysql", "host": "localhost", "port": 3306, "database": "desa", "username": "desa", "password": "…", "prefix": "" },
  "admin": { "name": "Admin", "username": "admin", "email": "admin@example.id", "password": "…" },
  "identity": { "name": "Sukamaju", "timezone": "Asia/Jakarta", "primary_color": "#15803d" },
  "demo": false,
  "desa_identitas": { "jenis": "desa", "kecamatan": "…", "kabupaten": "…", "provinsi": "…", "kepala_desa": "…", "theme": "asri" }
}
```
Bagian khusus app (kunci = nama langkah):

| App | Kunci | Isi wajib |
|---|---|---|
| Siakad Kampus | `siakad_akademik` | `nama_pt`, `tahun`, `jenis` (`ganjil`/`genap`) |
| Toko Online | `shop_toko` | `theme` (`classic`/`modern`/`minimal`) |
| Portal Berita | `news_media` | `theme` (`portal`/`magazine`/`minimal`) |
| Web Desa | `desa_identitas` | `jenis` (`desa`/`kelurahan`), `theme` (`asri`/`modern`/`minimal`) |

Keluaran berupa JSON (status per langkah, akun demo bila ada, baris cron). Bagian yang hilang membuat langkah itu gagal
dengan pesan jelas; jalankan ulang setelah melengkapi file, dan installer melanjutkan.

Pasang ulang dari nol: `php artisan dk:install --force --confirm-name="<nama institusi>"` (menghapus semua data).

## 4. Setelah instalasi

- **Cron** (disarankan):
  ```
  * * * * * cd /path/app && php artisan schedule:run >> /dev/null 2>&1
  ```
  Tanpa cron, scheduler dan antrean dijalankan setelah response terkirim, paling sering sekali per menit.
- Login pertama diarahkan ke halaman **Health**: bereskan yang masih kuning/merah (cron, SMTP, backup).
- Data demo bisa dihapus kapan saja: banner "Mode demo" → **Hapus data demo**, atau `php artisan dk:demo:remove`.
- Aktifkan 2FA untuk Super Admin dan Admin.
- Atur backup terjadwal (Pengaturan → Backup), sebaiknya ke S3/R2.
