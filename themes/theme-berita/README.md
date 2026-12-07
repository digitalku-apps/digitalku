# Theme Berita

Theme frontend untuk [Digitalku Berita](https://github.com/digitalku-apps/app-berita).
Satu folder = satu theme. Kontrak theme: `docs/spec/05-branding-theme.md` di monorepo.

| Theme | Keterangan |
|---|---|
| `portal` | Portal berita klasik: bar tanggal, menu rubrik berwarna brand, ticker breaking news, headline besar, kolom terpopuler di samping |
| `magazine` | Majalah editorial: masthead di tengah dengan huruf serif, mozaik foto besar dengan judul di atas gambar, grid tiga kolom |
| `minimal` | Mengutamakan teks: satu kolom sempit, menu teks, daftar judul alih-alih grid foto, blok samping ditaruh di bawah |

Aturan singkat: tanpa PHP (hanya Blade, CSS, JS, gambar), tanpa `@php`. CSS biasa tanpa build step, hanya properti logis (RTL).
Helper yang boleh dipakai: `setting()`, `theme_option()`, `asset_theme()`, `theme_layout()`, `menu()`, `__()`,
dan komponen `<x-dk::...>` serta `<x-news::...>`. Layout wajib memanggil `<x-dk::theme.head />` di `<head>` dan `<x-dk::theme.body />` sebelum `</body>`,
dan footer wajib memuat `<x-dk::credit />`.

Opsi theme (Pengaturan → Tampilan): `show_tanggal`, `show_breaking`, `footer_tentang`.

## Slot iklan

Iklan diatur di admin (Berita → Iklan); theme hanya menaruh slotnya. Slot kosong tidak menghasilkan HTML.

| Komponen | Letak |
|---|---|
| `<x-news::iklan posisi="header" />` | Di header |
| `<x-news::iklan posisi="sidebar" />` | Kolom samping |
| `<x-news::iklan posisi="beranda_tengah" />` | Tengah beranda |
| `<x-news::iklan posisi="bawah_artikel" />` | Setelah isi artikel |
| `<x-news::iklan-sticky />` | Melekat di bawah layar dengan tombol tutup (taruh sekali di layout) |

Iklan "dalam artikel" disisipkan app ke `isi` setelah paragraf ke-N, theme tidak perlu berbuat apa-apa.
Kelas yang bisa diberi gaya: `.dk-iklan`, `.dk-iklan-label`, `.dk-iklan-sticky`, `.dk-iklan-sticky-close`.

## Kontrak data halaman (app-berita)

Semua view theme menerima `$portal`:

| Kunci | Isi |
|---|---|
| `nama`, `tagline` | Nama media dan tagline (bahasa aktif, atau `null`) |
| `tanggal` | Tanggal hari ini menurut zona waktu situs, mis. "Senin, 7 Desember 2026" |
| `tautan` | URL: `beranda, cari, indeks, kontak, rss` (sesuai bahasa aktif) |
| `rubrik` | Menu rubrik: list `nama, url, warna` (hex atau `null`), `anak` (list `nama, url, warna`) |
| `breaking` | Breaking news 2 hari terakhir: list `judul, url` |
| `halaman` | Halaman statis yang tampil di menu: list `judul, url` |
| `tampil_dibaca` | Tampilkan jumlah pembaca di kartu (bool) |

Teks memakai kunci `news::news.situs.*`, `news::news.kontak.*`, dan `news::news.komentar.*`.

**Kartu artikel** (beranda, daftar, terkait, terpopuler): `id, judul, url, ringkasan, tipe` (`standar`/`foto`/`video`), `gambar` (URL atau `null`),
`gambar_keterangan`, `rubrik` (`nama, url, warna` atau `null`), `penulis` (`nama, url` (`url` bisa `null`) atau `null`),
`waktu` (ISO 8601), `waktu_label`, `waktu_relatif`, `dibaca` (int), `breaking` (bool).

| Halaman | View | Data |
|---|---|---|
| Beranda `/` | `pages/home` | `$headline`, `$terbaru`, `$populer`, `$pilihan` (list kartu), `$blok` (list `rubrik` (`nama, url, warna`), `artikel` (list kartu)), `$topik` (list `judul, url, gambar, deskripsi`), `$kosong` (bool, belum ada artikel) |
| Rubrik, tag, topik, penulis, cari, indeks | `pages/list` | `$jenis` (`rubrik`/`tag`/`topik`/`penulis`/`cari`/`indeks`), `$judul`, `$artikel` (list kartu), `$halaman` (`ke, dari, total, sebelum, berikut`), `$paginator`, `$populer`; tambahan per jenis: `$deskripsi`, `$rubrik` (+ `induk`, `anak`), `$rss`, `$topik`, `$penulis` (`nama, url, foto, jabatan, bio, sosial`), `$q`, `$indeks` (`tanggal, maks, rubrik, sebelum, berikut, aksi, opsi_rubrik` (list `slug, nama`)) |
| Artikel | `pages/article` | `$artikel` (kartu + `isi` (HtmlString, sudah disanitasi, dateline & iklan dalam artikel sudah disisipkan), `gambar_kredit`, `galeri` (list `url, keterangan`), `video` (URL embed atau `null`), `dateline`, `sumber` (`nama, url` atau `null`), `diperbarui_label`, `tag` (list `nama, url`), `topik`, `profil` (data penulis atau `null`)), `$terkait`, `$populer`, `$komentar` (`tampil, terbuka, url, jumlah, daftar` (list `id, nama, redaksi, isi, waktu, waktu_label, balasan`)), `$bagikan` (`whatsapp, facebook, x, telegram, email`), `$pratinjau` (bool) |
| Halaman statis | `pages/page` | `$halaman` (`judul, isi, diperbarui`), `$redaksi` (list data penulis untuk susunan redaksi), `$layout` |
| Kontak | `pages/contact` | `$kontak` (`alamat, telepon, email`, masing-masing atau `null`), `$aksi` (URL POST) |

`isi` artikel, `isi` halaman, dan `isi` komentar berupa `HtmlString`: cetak dengan `{{ }}`.

Formulir yang wajib dipertahankan:
- Cari: `method="get"` ke `$portal['tautan']['cari']` dengan field `q`.
- Indeks: `method="get"` ke `$indeks['aksi']` dengan field `tanggal` (maks. `$indeks['maks']`) dan `rubrik`.
- Komentar: `method="post"` ke `$komentar['url']`, `@csrf`, field `nama, email, isi, parent_id` (balasan), dan honeypot `situs_web` yang disembunyikan.
- Kontak: `method="post"` ke `$aksi`, `@csrf`, field `nama, email, subjek, pesan`.

Pertahankan atribut `data-*` (`data-home-*`, `data-portal-*`, `data-sidebar-populer`, `data-artikel*`, `data-terkait`, `data-bagikan`, `data-komentar*`,
`data-form-*`, `data-list-kosong`, `data-penulis-bio`, `data-halaman-isi`, `data-redaksi`, `data-pratinjau`) agar pengujian tetap berjalan.

## Lisensi
AGPL-3.0-only. Lihat `LICENSE`.
