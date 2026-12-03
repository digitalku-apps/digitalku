# Theme Siakad Kampus

Theme frontend untuk [Digitalku Siakad Kampus](https://github.com/digitalku-apps/app-siakad-kampus).
Satu folder = satu theme. Kontrak theme: `docs/spec/05-branding-theme.md` di monorepo.

| Theme | Keterangan |
|---|---|
| `classic` | Sederhana, ringan, tanpa build step, mendukung RTL |
| `modern` | Hero besar bergradasi, angka kampus berwarna, pengumuman berbentuk kartu |
| `minimal` | Tipografis dan lapang (judul serif), pengumuman berbentuk daftar bertanggal |

Aturan singkat: tanpa PHP (hanya Blade, CSS, JS, gambar), tanpa `@php`.
Helper yang boleh dipakai: `setting()`, `theme_option()`, `asset_theme()`, `theme_layout()`, `menu()`, `__()`,
dan komponen `<x-dk::...>`. Layout wajib memanggil `<x-dk::theme.head />` di `<head>` dan `<x-dk::theme.body />` sebelum `</body>`.

## Kontrak data halaman (app-siakad-kampus)
Semua halaman menerima `$tautan` = `['beranda', 'pengumuman', 'kontak', 'masuk']` (URL sudah sesuai bahasa aktif).
Teks memakai kunci `siakad::siakad.situs.*`.

| Halaman | View | Data |
|---|---|---|
| Beranda `/` | `pages/home` | `$pengumuman` (3 terbaru), `$prodi` (`kode, label, jenjang, nama, fakultas, akreditasi`), `$statistik` (`mahasiswa, dosen, prodi`) |
| Pengumuman `/pengumuman` | `pages/news` | `$items`, `$halaman` (`ke, dari, sebelum, berikut`) |
| Detail `/pengumuman/{id}` | `pages/news-detail` | `$item`, `$lainnya` (3 lainnya) |
| Halaman `/halaman/{slug}` | `pages/page` | `$halaman` (`judul, isi, gambar, url, diperbarui`) |
| Kontak `/kontak` | `pages/contact` | `$kontak` (`nama, alamat, telepon, email, website, whatsapp, whatsapp_url, jam, peta`; selain `nama` bisa `null`) |

Item pengumuman: `id, judul, ringkas, isi` (teks biasa; tampilkan dengan `white-space: pre-line`), `tanggal, tanggal_iso, url`,
`gambar` (URL atau `null`), `lampiran` (`['url', 'nama']` atau `null`).
`$halaman['isi']` sudah disanitasi dan berupa `HtmlString`: cetak dengan `{{ $halaman['isi'] }}` (tidak di-escape).
`$kontak['peta']` hanya berisi URL sematan Google Maps/OpenStreetMap yang lolos pemeriksaan; tampilkan dalam `<iframe>`.
Menu `menu('header')` berisi Beranda, halaman yang tampil di menu, Pengumuman, Kontak. Halaman tanpa view di theme memakai view bawaan app.
Hanya pengumuman bertanda "tampil di situs publik" yang sudah terbit dan belum berakhir.

## Atribusi
Credit **"Powered by Digitalku"** dirender core lewat `<x-dk::theme.body />` (atau `<x-dk::credit />`).
Theme boleh mengatur posisi dan gaya credit, tetapi tidak boleh menyembunyikan, menghapus, atau mengubah teks/tautannya
(syarat tambahan AGPL-3.0 Pasal 7(b)). Halaman tanpa credit memicu peringatan di admin, lalu situs berhenti melayani
setelah 3 hari sampai credit dipulihkan. Lihat [`docs/lisensi-atribusi.md`](https://github.com/digitalku-apps/digitalku/blob/main/docs/lisensi-atribusi.md).

## Lisensi
AGPL-3.0-only + syarat atribusi Pasal 7(b). Lihat `LICENSE`.
