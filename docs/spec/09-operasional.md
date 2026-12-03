# 09 — Fitur Operasional

Status: disepakati · 2026-12-01

| Fitur | Lokasi |
|---|---|
| Penyimpanan (disk lokal / S3 / R2) | `core` |
| Audit log | `core` |
| Notifikasi & SMTP | `core` |
| Health check | `core` |
| Maintenance mode | `core` |
| Log viewer | `core` |
| Backup & restore | `module-backup` |
| Self-update | `module-updater` |
| Media manager | `module-media` |
| Import / export | `module-import-export` |
| API | `module-api` |

---

## 1. Penyimpanan (dipakai backup & media)
- Settings → **Penyimpanan**: daftar disk.
  - **Lokal** (bawaan, selalu ada)
  - **Amazon S3**
  - **Cloudflare R2**
  - **S3-compatible lainnya** (MinIO, Wasabi, dll)
- Field per disk: nama, endpoint, region, bucket, access key, secret key (terenkripsi), path awalan.
- Tombol **Tes koneksi** (tulis, baca, hapus file uji).
- Backup dan media masing-masing memilih disk tujuan.
- Paket: `league/flysystem-aws-s3-v3` (R2 memakai API S3).

## 2. Audit log
- Basis: `spatie/laravel-activitylog`.
- Dicatat: user (dan impersonator), aksi, objek, nilai lama → baru, IP, user agent, waktu.
- Otomatis untuk model yang memakai trait `Auditable`, plus kejadian sistem: login/gagal login, 2FA, settings, role, modul, backup, restore, update, impersonate.
- Nilai sensitif (password, secret, token) **tidak pernah dicatat**, hanya "diubah".
- Halaman: tabel dengan filter (user, modul, aksi, rentang tanggal), detail perubahan di drawer (diff), export.
- **Masa simpan: bisa diatur, default 365 hari.** Data lebih lama **dihapus otomatis** oleh scheduler harian. Pilihan "simpan selamanya" tersedia.
- Audit log tidak bisa diedit atau dihapus manual dari UI.

## 3. Notifikasi & SMTP
### Kanal
| Kanal | Catatan |
|---|---|
| In-app | lonceng di topbar, halaman "Semua notifikasi" |
| Email | butuh SMTP |

- Modul/app mendaftarkan **jenis notifikasi** (mis. `siakad.krs.approved`) beserta kanal default.
- User mengatur kanal per jenis di **Profil → Preferensi** (lihat [04](04-settings.md)).
- Beberapa jenis bisa ditandai wajib (mis. keamanan akun), tidak bisa dimatikan.
- Email dan notifikasi dikirim lewat queue.
- Notifikasi in-app dihapus otomatis setelah 90 hari (bisa diatur).

### SMTP
- Settings → Email: host, port, enkripsi, username, password (terenkripsi), nama & alamat pengirim, reply-to.
- Tombol **Tes kirim** ke alamat tertentu.
- Template email bawaan memakai logo, warna brand, dan bahasa penerima. Credit footer ikut tampil.
- Log pengiriman 30 hari terakhir: tujuan, subjek, status, error.

## 4. Backup & restore
### Isi backup
| Jenis | Isi |
|---|---|
| Database | dump seluruh tabel |
| File | `storage/app` (upload, media lokal), `.env` opsional |
| Lengkap | database + file |

Setiap backup berisi `manifest.json`: versi app, versi core, daftar modul + versi, driver DB, waktu, checksum.

### Cara membuat dump DB
| Driver | Cara utama | Cadangan (tanpa `exec`) |
|---|---|---|
| MySQL/MariaDB | `mysqldump` | dumper PHP murni |
| PostgreSQL | `pg_dump` | dumper PHP murni (tabel + data) |
| SQLite | salin file | — |

Shared hosting sering mematikan `exec`, jadi cadangan PHP murni wajib ada. Halaman Health menampilkan cara yang dipakai.

### Tujuan & jadwal
- **Default disimpan di server (disk lokal).** Bisa juga ke S3 / R2 / S3-compatible, atau ke beberapa disk sekaligus.
- Backup manual (tombol) dan terjadwal (harian / mingguan + jam).
- Retensi per disk: simpan N backup terakhir dan/atau N hari. Default lokal: 7 backup terakhir.
- Opsi enkripsi zip dengan password.
- Notifikasi ke Super Admin jika backup gagal atau tidak berjalan sesuai jadwal.

### Riwayat backup
Tabel `dk_backups`:

| Kolom | Catatan |
|---|---|
| `type` | database / files / full |
| `disks` | daftar disk tujuan |
| `path` | |
| `size` | |
| `checksum` | sha256 |
| `status` | running / success / failed |
| `trigger` | manual / scheduled / pre-update / pre-restore |
| `created_by` | null jika terjadwal |
| `started_at`, `finished_at` | |
| `error` | |
| `note` | catatan opsional |

Halaman **Backup**:
- tabel riwayat dengan filter status, jenis, disk
- **Unduh** (lokal: streaming; S3/R2: link sementara)
- **Hapus** (konfirmasi)
- **Restore** dari riwayat
- **Upload** file backup dari luar untuk direstore
- Butuh konfirmasi password untuk unduh, hapus, dan restore.
- Hanya Super Admin (default).

### Restore
1. Pilih backup (dari riwayat atau upload).
2. Validasi: checksum, manifest. Backup dari versi app **lebih baru** ditolak. Backup dari versi lebih lama diizinkan, migrasi dijalankan setelah restore.
3. Konfirmasi password + ketik nama institusi.
4. Maintenance mode aktif.
5. **Backup otomatis kondisi saat ini** (`trigger = pre-restore`).
6. Pulihkan database dan/atau file.
7. Jalankan migrasi, bersihkan cache.
8. Maintenance mode mati. Hasil dicatat di audit log.

Jika gagal di tengah jalan, kondisi dikembalikan dari backup langkah 5.

## 5. Self-update
- **Manual**, dengan notifikasi.
- Cek rilis baru dari GitHub Releases repo app (`digitalku-apps/app-*`) sekali sehari lewat scheduler, plus tombol "Cek sekarang".
- Ada versi baru:
  - notifikasi in-app (dan email) ke Super Admin
  - badge di menu Sistem
- Halaman **Update**: versi sekarang, versi baru, changelog, syarat sistem versi baru.

### Proses saat tombol **Update** ditekan
1. Konfirmasi password.
2. Pra-cek: syarat PHP/ekstensi versi baru, ruang disk, izin tulis folder.
3. Maintenance mode aktif.
4. **Backup lengkap otomatis** (`trigger = pre-update`).
5. Unduh zip rilis, cocokkan **checksum sha256** dan **tanda tangan digital** rilis (kunci publik tertanam di app).
6. Ekstrak ke folder sementara, lalu ganti file aplikasi. Yang **dipertahankan**: `.env`, `storage/`, `public/storage`, file yang diupload.
7. Jalankan migrasi, sinkronisasi permission, bersihkan cache.
8. Maintenance mode mati. Hasil dicatat di audit log.

Jika gagal: file dan database dikembalikan dari backup langkah 4, lalu error ditampilkan.

- Modul ikut ter-update karena dibundel di zip app.

### Update modul (disepakati 2026-12-03)
- Update **per app, bukan per modul**. Rilis modul (mis. `module-payment` 1.2.0) belum sampai ke instalasi mana pun;
  baru sampai setelah setiap app pemakainya merilis versi baru yang membundel modul itu. Notifikasi tetap "update app tersedia"
  per instalasi, ke Super Admin instalasi itu.
- Alasan: tiap rilis app teruji sebagai satu paket (core + modul + app cocok), satu backup, satu rollback; instalasi yang
  tidak memakai modul tidak terganggu.
- **Otomasi CI**: rilis `module-*` memicu CI tiap `app-*` yang memakainya → naikkan versi modul di composer → tes →
  bila hijau, rilis patch app otomatis (perbaikan modul, termasuk keamanan, cepat sampai ke semua app).
- **Manifest rilis app** mencantumkan versi core, modul, dan theme yang dibundel; halaman Update menampilkan perubahannya
  (mis. `module-payment 1.1.0 → 1.2.0`) di samping changelog app.
- Update modul/theme mandiri (tanpa rilis app) baru dipertimbangkan bersama registry resmi (setelah Siakad MVP), karena butuh
  cek kompatibilitas (`requires` core/modul) dan rollback per paket.
- Jika server tidak mengizinkan menulis file aplikasi, tampilkan panduan update manual (unggah zip lewat file manager).
- CLI: `php artisan dk:update:check`, `php artisan dk:update`.

## 6. Health check
Halaman **Sistem → Health** (status hijau/kuning/merah):

| Grup | Pemeriksaan |
|---|---|
| Server | versi PHP, ekstensi, batas PHP, `exec` tersedia |
| Folder | izin tulis, ruang disk tersisa |
| Keamanan | `APP_DEBUG` mati di produksi, `.env` tidak bisa diakses publik, HTTPS aktif, installer terkunci |
| Jadwal | scheduler terakhir jalan, cara jalan (cron / cadangan), antrean queue tertunda/gagal |
| Email | SMTP terisi, tes kirim terakhir |
| Backup | backup sukses terakhir, umur backup |
| Update | versi sekarang vs terbaru |
| Penyimpanan | koneksi disk S3/R2 |
| Atribusi | status credit footer |

- Modul/app bisa menambah pemeriksaan (mis. Siakad: koneksi Feeder).
- Pemeriksaan dijalankan harian. Status merah → notifikasi ke Super Admin.
- Ringkasan ditampilkan sebagai widget dashboard Super Admin.

## 7. Maintenance mode
- Settings → Sistem → Maintenance: toggle, judul, pesan (multi-bahasa), perkiraan selesai.
- Saat aktif:
  - frontend menampilkan halaman maintenance (mengikuti theme jika theme menyediakannya)
  - admin tetap bisa login dan bekerja
  - API mengembalikan 503
- Banner di admin selama maintenance aktif.
- Daftar IP yang dikecualikan (bisa mengakses frontend).
- CLI: `php artisan down` / `up` tetap berfungsi.

## 8. Log viewer
- Halaman **Sistem → Log**: daftar file log, isi per entri (level, waktu, pesan, stack trace terlipat).
- Filter level dan tanggal, pencarian teks.
- Unduh file, hapus file (konfirmasi).
- Hanya Super Admin.
- Data sensitif (password, token) disamarkan saat ditampilkan.
- Rotasi log harian, simpan 14 hari (bisa diatur).

## 9. Media manager
- Basis: `spatie/laravel-medialibrary`.
- **Default disk lokal**, bisa dipindah ke S3 / R2 / S3-compatible (dari Settings → Penyimpanan).
- Fitur:
  - folder
  - upload banyak file (drag & drop)
  - pencarian, filter tipe
  - tampilan grid/list
  - detail di drawer: nama, alt text (multi-bahasa), ukuran, dipakai di mana
- Gambar: crop, rotasi, thumbnail otomatis (kecil/sedang/besar + WebP).
- Batas ukuran dan tipe file per kategori (gambar, dokumen, video) diatur di settings.
- File berbahaya ditolak (`.php`, `.exe`, dll). Tipe dicek dari isi file, bukan hanya ekstensi.
- File publik vs privat. File privat hanya bisa diakses lewat link bertanda tangan.
- Dipakai oleh field `image`/`file`, editor Tiptap, dan settings logo.
- Pindah disk: perintah `dk:media:move {disk}` memindahkan file lama bertahap.

## 10. Import / export
- **Export**: dari table builder (data sesuai filter & scope user) → Excel (XLSX), CSV, PDF.
- Export besar diproses di queue, hasilnya dikirim lewat notifikasi dengan link unduh (berlaku 24 jam).
- **Import** (Excel/CSV):
  1. Unduh template (kolom + contoh + petunjuk)
  2. Upload
  3. Pemetaan kolom
  4. **Preview + validasi per baris** (error ditandai)
  5. Jalankan (queue)
  6. Laporan: berhasil / gagal + file baris gagal untuk diperbaiki
- Mode import: tambah baru saja / tambah + perbarui (berdasarkan kunci, mis. NIM).
- PDF memakai kop dari logo dokumen + identitas institusi.
- Modul/app mendefinisikan importer & exporter per data.
- Paket: `openspout/openspout`, `barryvdh/laravel-dompdf`.

## 11. API
- Basis: `laravel/sanctum`.
- Token dibuat user dari **Profil → Token API**:
  - nama token
  - **izin terbatas** (subset dari permission user)
  - masa berlaku
  - token hanya ditampilkan sekali
- Admin bisa melihat dan mencabut token semua user.
- Rate limit per token (default 60 request/menit, bisa diatur).
- Endpoint: `/api/v1/...`. Mengikuti permission dan data scope pemilik token.
- Dokumentasi OpenAPI otomatis di `/admin/api-docs` (hanya user login).
- API bisa dimatikan total dari settings.
- Setiap request yang mengubah data dicatat di audit log.

## 12. Ringkasan masa simpan (bisa diatur)
| Data | Default |
|---|---|
| Audit log | 365 hari, hapus otomatis |
| Notifikasi in-app | 90 hari |
| Log email | 30 hari |
| File log Laravel | 14 hari |
| Backup lokal | 7 backup terakhir |
| Link export | 24 jam |
