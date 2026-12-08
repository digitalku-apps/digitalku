# 13 — Panduan operator

Untuk yang mengelola instalasi sehari-hari: backup, pemulihan, pindah server, perawatan.

## Yang paling penting disimpan

| Aset | Kenapa |
|---|---|
| **`APP_KEY`** di `.env` | Data terenkripsi (NIK, kredensial Feeder/Midtrans/Biteship, rahasia 2FA, settings rahasia) hanya bisa dibaca dengan kunci ini. **Hilang = data itu tidak bisa dipulihkan.** Simpan salinan `.env` di tempat aman terpisah dari server |
| Database | Semua data |
| `storage/app/` | Berkas unggahan (foto, dokumen, PDF surat) |
| Kode pemulihan 2FA Super Admin | Masuk saat ponsel hilang |

## Backup

- Pengaturan → Backup: jadwal (harian disarankan), isi (database, berkas), tujuan (lokal atau S3/R2), retensi
  (default 7 backup lokal terakhir).
- Simpan **di luar server** (S3/R2). Backup lokal ikut hilang bila server rusak.
- Manual: `php artisan dk:backup:run`. Riwayat: `php artisan dk:backup:list`.
- Uji pemulihan minimal sekali per semester di server percobaan.

## Restore

Dari admin (Sistem → Backup → Restore) atau:
```bash
php artisan dk:backup:restore
```
Restore meminta konfirmasi password, menyalakan maintenance mode, dan tercatat di audit log.

## Pindah server

1. Di server lama: buat backup lengkap, salin `.env` (terutama `APP_KEY`).
2. Di server baru: pasang zip **versi yang sama**, jangan jalankan installer.
3. Salin `.env` lama, sesuaikan `DB_*` dan `APP_URL`.
4. Buat database kosong, jalankan `php artisan migrate --force`, lalu restore backup (`dk:backup:restore`).
5. `php artisan storage:link --force && php artisan optimize`.
6. Salin `storage/installed.lock` (atau buat ulang) agar `/install` terkunci.
7. Pasang cron, arahkan DNS, cek halaman Health.

## Pemulihan bencana

| Kejadian | Langkah |
|---|---|
| Server mati total | Server baru → langkah "Pindah server" dengan backup S3/R2 terakhir |
| Database rusak | Restore database saja dari backup terakhir |
| Situs diretas | Maintenance mode, ganti semua password & token API, pasang zip bersih versi sama, restore backup sebelum kejadian, cek audit log, laporkan bila ada celah (SECURITY.md) |
| Update gagal | Rollback otomatis; bila tidak, restore backup `pre-update` |
| Super Admin terkunci | `dk:2fa:reset`, `dk:user:unlock`, `dk:user:password` |

## Perawatan rutin

| Frekuensi | Tugas |
|---|---|
| Harian | Backup otomatis berhasil (notifikasi/riwayat) |
| Mingguan | Halaman Health hijau; notifikasi update |
| Bulanan | Pasang update; tinjau user & peran; tinjau audit log aksi sensitif |
| Semester | Uji restore; tinjau retensi data |

## Retensi data (bisa diubah di Pengaturan)

| Data | Default |
|---|---|
| Audit log | 365 hari |
| Notifikasi in-app | 90 hari |
| Log email | 30 hari |
| File log Laravel | 14 hari |
| Backup lokal | 7 terakhir |
| Tautan ekspor | 24 jam |

## Maintenance mode

Sistem → Maintenance: pengunjung melihat halaman pemeliharaan, admin tetap bisa bekerja. Dipakai otomatis saat update dan restore.
