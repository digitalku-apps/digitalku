# 03 — Update & rilis

## Bagian A — Memperbarui instalasi (pengguna)

Update dilakukan **per app**. Modul dan core ikut diperbarui karena dibundel di zip app.

1. Instalasi memeriksa GitHub Releases repo app sekali sehari (atau tombol **Cek sekarang** di Sistem → Pembaruan).
2. Ada versi baru → notifikasi ke Super Admin + badge menu.
3. Halaman **Pembaruan** menampilkan versi sekarang, versi baru, dan changelog.
4. Tekan **Update**:
   - konfirmasi password, pra-cek syarat sistem dan ruang disk;
   - maintenance mode, **backup lengkap otomatis**;
   - unduh zip, cocokkan **sha256** dan **tanda tangan Ed25519** dengan kunci publik yang tertanam di app;
   - ganti file (`.env`, `storage/`, `public/storage`, unggahan tetap dipertahankan);
   - migrasi, sinkron izin, bersihkan cache;
   - selesai dicatat di audit log.
5. Gagal di tengah jalan → file dan database dikembalikan dari backup.

CLI:
```bash
php artisan dk:update:check
php artisan dk:update
php artisan dk:update:finish     # langkah kedua (migrasi) bila dijalankan terpisah
```

Bila server tidak mengizinkan menulis file aplikasi: unduh zip baru, timpa file lewat file manager
(jangan timpa `.env` dan `storage/`), lalu jalankan `php artisan dk:update:finish` (migrasi + cache) atau ikuti panduan di halaman Pembaruan.

Fork dengan rilis sendiri: atur `DK_UPDATE_REPOSITORY=owner/repo` dan `DK_UPDATE_PUBLIC_KEY=<kunci publik fork>` di `.env`.

## Bagian B — Merilis versi baru (maintainer)

### Versi
- Semantic versioning. `app.json` → `version` **harus sama** dengan tag rilis.
- Modul punya versi di `module.json`, theme di `theme.json`. Rilis modul baru sampai ke pengguna lewat rilis app yang membundelnya.

### Langkah rilis app

```bash
# 1. Pastikan CI hijau di main dan semua check lokal lulus
tools/build/check.sh

# 2. Naikkan versi di apps/app-webdesa/app.json → "version": "1.0.1"; perbarui versi di index/README.md
#    dan tambahkan baris di index/docs/18-matriks-versi.md (dicek tools/build/check-index.sh); commit, push

# 3. Tag di monorepo → split membuat tag v1.0.1 di repo app-webdesa
git tag app-webdesa-v1.0.1 && git push origin app-webdesa-v1.0.1

# 4. Bangun zip bertanda tangan (lokal). Kunci rahasia hanya lewat environment, jangan ditulis ke file.
DK_SIGNING_KEY="…" tools/build/release.sh app-webdesa 1.0.1
#    hasil: dist/app-webdesa-v1.0.1.zip  .zip.sha256  .zip.sig  .json

# 5. Verifikasi tanda tangan dengan kunci publik resmi
php tools/build/sign.php verify dist/app-webdesa-v1.0.1.zip <kunci-publik>   # membaca .zip.sig di sebelahnya

# 6. Terbitkan GitHub Release di repo app (bukan di monorepo)
gh release create v1.0.1 --repo digitalku-apps/app-webdesa --title "Web Desa 1.0.1" --notes-file catatan.md \
  dist/app-webdesa-v1.0.1.zip dist/app-webdesa-v1.0.1.zip.sha256 dist/app-webdesa-v1.0.1.zip.sig dist/app-webdesa-v1.0.1.json
```

Yang dilakukan `release.sh`:
1. Salin app + core + modul + theme ke folder build (path relatif dipertahankan).
2. `composer install --no-dev --optimize-autoloader` dengan path repo disalin (bukan symlink).
3. `npm ci --include=dev && npm run build`.
4. Buang berkas development (`.env`, `node_modules`, database lokal, log, cache, `docs/screenshots`).
5. Buat zip, checksum, manifest, dan tanda tangan (bila `DK_SIGNING_KEY` ada).

### Kunci tanda tangan

- Pasangan kunci Ed25519 dibuat sekali: `php tools/build/sign.php keygen`.
- **Kunci publik** ditulis di `apps/*/config/dk-updater.php` (`public_key`). Ini yang dipakai instalasi untuk verifikasi.
- **Kunci rahasia** disimpan pemilik di password manager. Jangan pernah di-commit, ditempel di chat/issue, atau ditulis ke log.
- Rotasi kunci: lihat [09 — Tugas owner](09-tugas-owner.md#kunci-tanda-tangan-rilis).

### Merilis core, modul, atau theme

Tag `<repo>-v<versi>` (mis. `module-payment-v1.2.0`, `core-v0.2.0`) membuat tag `v<versi>` di repo paketnya.
Paket ini tidak punya zip rilis sendiri; pengguna menerimanya lewat rilis app berikutnya. Setelah merilis modul,
rilis patch setiap app yang memakainya.

### Catatan rilis

Tulis dalam bahasa Indonesia, kelompokkan: **Baru**, **Perbaikan**, **Perubahan**, **Catatan update** (langkah
manual bila ada). Sebut perubahan versi core/modul yang dibundel.
