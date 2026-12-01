# Module Backup

Backup & restore app Digitalku. Spec: `docs/spec/09-operasional.md` §4.

- Jenis: **database** (seluruh tabel), **file** (`storage/app`, `.env` opsional), **lengkap**.
- Dump database: `mysqldump` / `pg_dump` jika server mengizinkan; jika tidak, **dumper PHP murni** (MySQL/MariaDB, PostgreSQL, SQLite).
  Cara yang dipakai tampil di halaman Backup dan Health.
- Tujuan: disk lokal (`storage/dk-backups`) dan/atau S3/R2 (Pengaturan → Penyimpanan). Banyak tujuan sekaligus.
- Jadwal harian/mingguan, retensi per tujuan (N terakhir dan/atau N hari), enkripsi zip AES-256 dengan password.
- Riwayat `dk_backups`: unduh, hapus, restore, unggah backup dari luar. Unduh/hapus/restore butuh konfirmasi password.
- Restore: cek checksum + manifest (versi lebih baru ditolak) → ketik nama institusi → maintenance → backup otomatis
  kondisi sekarang → pulihkan → migrasi + bersihkan cache. Gagal → kondisi sebelumnya dipulihkan.
- Backup gagal → notifikasi Super Admin; Health merah jika backup terjadwal terlambat.
- Dengan `module-updater`: backup lengkap otomatis sebelum update dan restore database jika update gagal.
- Izin `backup.backups.*`: default hanya Super Admin.

Isi zip: `manifest.json` (versi app/core/modul, driver, cara dump, checksum), `database.sql`, `files/…`, `env/.env`.

## CLI

```bash
php artisan dk:backup:run [--type=full|database|files] [--disk=local --disk=dk-remote] [--note=]
php artisan dk:backup:list
php artisan dk:backup:restore <id> [--only=database|files] [--password=] [--confirm-name="Nama Institusi"]
php artisan dk:backup:restore --file=/path/backup.zip
php artisan dk:backup:prune
```

## Uji ke server database sungguhan

```bash
DK_TEST_DB=mysql DB_PORT=3306 DB_DATABASE=testing DB_USERNAME=root vendor/bin/pest
DK_TEST_DB=pgsql DB_PORT=5432 DB_DATABASE=testing DB_USERNAME=postgres vendor/bin/pest
DK_BACKUP_MYSQLDUMP=/nonexistent ...   # paksa dumper PHP murni
```

## Lisensi
AGPL-3.0-only + syarat atribusi Pasal 7(b). Lihat `LICENSE`.
