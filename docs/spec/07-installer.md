# 07 — Installer

Status: disepakati · 2026-11-30
Lokasi: `modules/module-installer/` · Dipakai semua app

## 1. Bentuk
| Bentuk | Untuk |
|---|---|
| **Web** `/install` | Pemasangan manual lewat browser |
| **CLI interaktif** `php artisan dk:install` | Server dengan SSH |
| **CLI non-interaktif** `php artisan dk:install --answers=install.json` | Otomatisasi oleh panel hosting milik sendiri |

- Tidak ada paket Softaculous/Installatron.
- Ketiganya memakai logika langkah yang sama (kelas `InstallerStep`), hanya tampilannya berbeda.

## 2. Asumsi hosting
- Hosting milik sendiri **otomatis mengarahkan document root ke `public/`** untuk aplikasi Laravel.
- Jaring pengaman jika ternyata dipasang tanpa document root `public/`:
  - `.htaccess` di root memblokir akses ke `.env`, `storage/`, `vendor/`, dll, dan meneruskan request ke `public/`.
  - Installer mendeteksi kondisi ini (mis. URL memuat `/public/`, atau `/.env` bisa diakses) dan menampilkan peringatan + panduan.

## 3. Langkah
| # | Langkah | Isi |
|---|---|---|
| 1 | Bahasa | Bahasa installer, sekaligus jadi bahasa default aplikasi |
| 2 | Syarat sistem | Cek PHP, ekstensi, izin folder, batas PHP (lihat bagian 4). Merah = tidak bisa lanjut, kuning = peringatan |
| 3 | Database | Pilih MySQL/MariaDB/PostgreSQL/SQLite → isi kredensial + prefix tabel (opsional) → **tes koneksi** → tulis `.env` + buat `APP_KEY` |
| 4 | Migrasi | Jalankan migrasi core, modul, dan app **bertahap** (lihat bagian 5) + data dasar (role, permission, settings default) |
| 5 | Email (opsional) | SMTP + tes kirim. Bisa dilewati. Jika diisi, 2FA email bisa dipakai sejak awal |
| 6 | Super Admin | Nama, username, email, password |
| 7 | Setup 2FA | Opsional (bisa dilewati, disarankan). TOTP, atau email OTP jika langkah 5 diisi. Tampilkan recovery code |
| 8 | Identitas | Nama institusi, alamat, logo, warna primary, zona waktu |
| 9 | Theme | Pilih theme frontend dari theme bawaan app |
| 10 | Data demo | Ya / tidak |
| + | Langkah app/modul | Didaftarkan lewat `InstallerRegistry`, mis. Siakad: tahun akademik & semester aktif |
| 11 | Selesai | Ringkasan, perintah cron, tautan ke login. Installer dikunci |

Langkah tambahan dari app/modul disisipkan dengan urutan (`after('identity')`, dsb).

## 4. Syarat sistem
| Jenis | Syarat |
|---|---|
| PHP | ≥ 8.4 |
| Ekstensi wajib | bcmath, ctype, curl, dom, fileinfo, filter, gd, intl, mbstring, openssl, pdo, tokenizer, xml, zip, + driver DB (pdo_mysql / pdo_pgsql / pdo_sqlite) |
| Ekstensi disarankan | opcache, imagick, exif |
| Folder writable | `storage/`, `bootstrap/cache/`, root (untuk `.env`), `database/` (jika SQLite) |
| Batas PHP (peringatan) | `memory_limit` ≥ 256M, `max_execution_time` ≥ 60, `upload_max_filesize` ≥ 16M |
| Lainnya | `proc_open`/`exec` (peringatan saja, untuk backup & queue) |

Pemeriksaan yang sama dipakai halaman **Health** setelah instalasi.

## 5. Tahan gagal & bisa dilanjutkan
- Setiap langkah dijalankan dalam request terpisah. Migrasi dibagi per paket (core, tiap modul, app) dan dijalankan **satu per satu lewat AJAX**, supaya tidak kena batas waktu eksekusi shared hosting.
- Progres disimpan di `storage/dk-install/state.json`: langkah yang selesai + jawaban non-rahasia. Password tidak disimpan di file ini.
- Membuka `/install` lagi → **lanjut dari langkah terakhir yang belum selesai**.
- Tombol **Mulai ulang**: hapus progres, kosongkan tabel milik aplikasi (dengan konfirmasi), lalu kembali ke langkah 1.
- Langkah yang gagal menampilkan pesan error yang bisa dibaca + tombol coba lagi. Detail teknis ditulis ke `storage/logs/install.log`.

## 6. Keamanan
- Setelah selesai: file `storage/installed.lock` dibuat dan `installed_at` dicatat di settings. Semua route `/install` mengembalikan 404.
- Jika `.env` berisi `DK_INSTALL_TOKEN`, web installer meminta token itu sebelum langkah 1. Panel hosting bisa mengisinya otomatis supaya orang lain tidak bisa menjalankan installer lebih dulu.
- Pasang ulang hanya lewat CLI: `php artisan dk:install --force` dengan konfirmasi ketik nama institusi.

## 7. Data demo
- Tiap app (dan modul) menyediakan `DemoSeeder` sendiri. Contoh Siakad: 2 fakultas, 4 prodi, 20 dosen, 200 mahasiswa, jadwal, KRS, nilai.
- Akun demo per role dibuat dengan password acak yang ditampilkan di langkah selesai.
- Setiap record demo dicatat di tabel `dk_demo_records` (tipe model + id).
- Tombol **Hapus data demo** di Settings → Sistem menghapus semua record yang tercatat, dengan konfirmasi.
- Banner "Mode demo aktif" di admin selama data demo masih ada.

## 8. CLI non-interaktif
```bash
php artisan dk:install --answers=install.json --no-interaction
php artisan dk:install --answers=- --no-interaction < install.json   # dari stdin
```
`install.json`:
```json
{
  "locale": "id",
  "database": {
    "driver": "mysql",
    "host": "localhost",
    "port": 3306,
    "database": "kampus",
    "username": "kampus",
    "password": "rahasia",
    "prefix": ""
  },
  "admin": {
    "name": "Admin",
    "username": "admin",
    "email": "admin@kampus.ac.id",
    "password": "..."
  },
  "identity": {
    "name": "Universitas X",
    "timezone": "Asia/Jakarta",
    "primary_color": "#1d4ed8"
  },
  "theme": "modern",
  "demo": false
}
```
- Output JSON (status + pesan per langkah) untuk dibaca panel hosting.
- 2FA tidak bisa disetup tanpa interaksi; langkah ini dilewati dan 2FA bisa diaktifkan nanti dari profil.
- File jawaban berisi password: panel hosting wajib menghapusnya setelah dipakai.

## 9. Setelah instalasi
### Scheduler & queue
| Kondisi | Cara jalan |
|---|---|
| Cron tersedia | Installer menampilkan baris cron: `* * * * * php /path/artisan schedule:run` |
| Tanpa cron | **Cadangan:** scheduler dan queue dijalankan setelah response dikirim (saat ada request), maksimal sekali per menit, dengan lock |

- Settings → Sistem menampilkan status: kapan scheduler terakhir jalan dan cara yang dipakai.
- Queue driver default: `database`.

### Halaman pertama
Setelah login pertama, Super Admin diarahkan ke **Health** untuk melihat apa yang masih perlu dibereskan (cron, SMTP, backup).

## 10. Perintah CLI
| Perintah | Fungsi |
|---|---|
| `dk:install` | Instalasi (interaktif / `--answers`) |
| `dk:install --force` | Pasang ulang |
| `dk:install:status` | Lihat progres instalasi |
| `dk:demo:remove` | Hapus data demo |
