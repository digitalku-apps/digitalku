# Digitalku Core

Fondasi bersama untuk aplikasi Digitalku (Laravel 13, PHP 8.4+).

> Repo ini adalah salinan read-only hasil auto-split dari monorepo.
> Kirim issue dan pull request ke monorepo utama.

## Memakai core di app

1. `composer require digitalku-apps/core`, lalu tambahkan trait `HasAccess` dan `HasTwoFactor` ke model `User`.
2. Aset: `resources/css/app.css`

   ```css
   @import 'tailwindcss';
   @import '../../vendor/digitalku-apps/core/resources/css/dk.css';
   ```

   `resources/js/app.js`: `import '../../vendor/digitalku-apps/core/resources/js/dk.js';`
3. Pasang dependensi JS core di app (dimuat terpisah, hanya saat dipakai):

   ```bash
   npm i @tiptap/core @tiptap/pm @tiptap/starter-kit @tiptap/extension-text-align \
         @tiptap/extension-image @tiptap/extension-table @tiptap/extension-youtube chart.js
   ```

4. `vite.config.js`: `resolve: { preserveSymlinks: true }` agar dependensi itu ditemukan dari `node_modules` app.

## Atribusi
Credit **"Powered by Digitalku"** (tautan ke https://www.digitalku.com) wajib dipertahankan di footer setiap halaman web
sesuai syarat tambahan AGPL-3.0 Pasal 7(b). Mengubah atau menghapus credit membuat aplikasi menampilkan peringatan,
lalu berhenti melayani setelah 3 hari. Lihat `LICENSE`.

## Lisensi
AGPL-3.0-only + syarat atribusi Pasal 7(b).
