# Module Media

Manajer media app Digitalku, berbasis `spatie/laravel-medialibrary` (tabel `dk_media`). Spec: `docs/spec/09-operasional.md` §9.

- Folder bertingkat, upload banyak file (drag & drop), pencarian, filter jenis, tampilan grid/list.
- Drawer detail: nama, teks alternatif per bahasa, ukuran, akses, folder, tautan, **dipakai di mana**.
- Gambar: potong, putar, thumbnail otomatis `small`/`medium`/`large` dalam WebP (`dk-media.sizes`).
- Batas ekstensi dan ukuran per jenis (gambar, dokumen, video, audio) di Pengaturan → Penyimpanan → Media.
- File berbahaya selalu ditolak (`.php`, `.exe`, `.svg`, `.html`, nama ganda seperti `x.php.jpg`, …).
  Jenis file dicek dari isinya (finfo), bukan hanya ekstensi; gambar harus bisa dibaca sebagai gambar.
- Publik (disk `public` / S3-R2) atau privat (disk `local` / S3-R2): file privat hanya lewat tautan bertanda tangan
  `dk.media.file` (berlaku `dk-media.private_link_minutes`).
- Disk penyimpanan file baru: lokal atau S3/R2. File lama dipindah bertahap: `php artisan dk:media:move dk-remote [--chunk=50] [--all]`.
- Izin `media.files.view|upload|update|delete`; Admin mendapat semuanya secara default.

## Untuk modul/app

```php
$item = app(MediaManager::class)->upload($uploadedFile, folderId: null, visibility: 'private');
$item->url('medium');                                          // URL publik atau tautan bertanda tangan
app(MediaManager::class)->syncUsage($post, 'cover', [$item->id]); // catat "dipakai di mana"
```

Mode pemilih: `<livewire:dk-media-library mode="pick" />` mengirim event `dk-media-picked` (id, url, thumb, name, alt, kind).
Integrasi dengan field `image`/`file`, editor Tiptap, dan logo dikerjakan di langkah berikutnya.

## Lisensi
AGPL-3.0-only + syarat atribusi Pasal 7(b). Lihat `LICENSE`.
