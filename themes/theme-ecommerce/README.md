# Theme E-commerce

Theme frontend untuk [Digitalku E-commerce](https://github.com/digitalku-apps/app-ecommerce).
Satu folder = satu theme. Kontrak theme: `docs/spec/05-branding-theme.md` di monorepo.

| Theme | Keterangan |
|---|---|
| `classic` | Toko serba ada: bar atas gelap, kolom cari besar, bar kategori berwarna brand, kartu berbingkai |
| `modern` | Header lengket transparan, hero bergradasi warna brand, kontrol membulat, kartu dengan bayangan lembut |
| `minimal` | Hitam-putih dan lapang: nama toko di tengah, garis tipis, tipografi besar, foto tanpa bingkai |

Aturan singkat: tanpa PHP (hanya Blade, CSS, JS, gambar), tanpa `@php`. CSS biasa tanpa build step, hanya properti logis (RTL).
Helper yang boleh dipakai: `setting()`, `theme_option()`, `asset_theme()`, `theme_layout()`, `menu()`, `__()`,
dan komponen `<x-dk::...>`. Layout wajib memanggil `<x-dk::theme.head />` di `<head>` dan `<x-dk::theme.body />` sebelum `</body>`,
dan footer wajib memuat `<x-dk::credit />`.

Opsi theme (Pengaturan → Tampilan): `hero_judul`, `hero_tagline`, `hero_image`, `show_keunggulan`, `show_announcement_bar`, `announcement`.

## Kontrak data halaman (app-ecommerce)

Semua view theme menerima `$toko`:

| Kunci | Isi |
|---|---|
| `nama` | Nama toko |
| `tautan` | URL: `beranda, produk, cari, keranjang, akun, pesanan, masuk, daftar, keluar, cek_pesanan, wishlist, unduhan` (sesuai bahasa aktif) |
| `keranjang` | Jumlah barang di keranjang (int) |
| `pelanggan` | Nama pelanggan yang masuk atau `null` |
| `wishlist` | Jumlah produk di wishlist pelanggan (0 untuk tamu) |
| `kategori` | Menu kategori: list `nama, url, gambar` (URL atau `null`), `anak` (list `nama, url`) |
| `whatsapp`, `whatsapp_url` | Nomor WhatsApp toko dan tautan `wa.me`, atau `null` |

Teks memakai kunci `shop::shop.situs.*` dan `shop::shop.keranjang.*`.

**Kartu produk** (dipakai di beranda, katalog, produk terkait): `id, nama, ringkasan, url, gambar` (URL atau `null`), `harga` (label, mis. "Rp 50.000" atau rentang),
`harga_coret` (label atau `null`), `diskon` (persen atau `null`), `tersedia` (bool), `unggulan` (bool), `merek` (nama atau `null`).

| Halaman | View | Data |
|---|---|---|
| Beranda `/` | `pages/home` | `$intro`, `$kategori` (list `nama, url, gambar, jumlah`), `$unggulan`, `$terbaru` (list kartu), `$tautan` (`masuk, akun, produk`) |
| Katalog `/produk`, kategori `/kategori/{slug}`, pencarian `/produk?q=` | `pages/products` | `$judul`, `$q`, `$filter` (`q, merek, min, max, urut, tersedia`), `$aksi` (URL GET daftar ini), `$kategori` (`nama, url, gambar, deskripsi, induk` (`nama, url` atau `null`), `anak`; atau `null`), `$opsi` (`merek`: list `slug, nama`; `urut`: kode => label), `$produk` (list kartu), `$jumlah`, `$halaman` (`ke, dari, sebelum, berikut`), `$paginator` |
| Produk `/produk/{slug}` | `pages/product` | `$produk` (kartu + `deskripsi`, `galeri` (list URL, gambar utama pertama), `digital` (bool), `kategori` (list `nama, url`)), `$varian` (list `id, label, sku, harga, harga_coret, tersedia, stok` (`null` = tidak dilacak)), `$terkait` (list kartu), `$aksi` (URL POST keranjang), `$wishlist` (`aktif`, `aksi` (URL POST untuk menyimpan/menghapus; `null` untuk tamu), `masuk` (URL login untuk tamu)) |
| Wishlist `/akun/wishlist` | `pages/account-wishlist` | `$menuAkun` (list `label, url, aktif`), `$produk` (list kartu + `hapus`: URL POST untuk menghapus), `$belanja` |
| Keranjang `/keranjang` | `pages/cart` | `$baris` (list `variant_id, nama, varian, sku, gambar, url, harga, qty, subtotal, masalah, hapus`), `$subtotal`, `$bisaCheckout`, `$checkout`, `$belanja` |

`deskripsi` produk dan kategori sudah disanitasi dan berupa `HtmlString`: cetak dengan `{{ }}` (tidak di-escape).

Formulir yang wajib dipertahankan:
- Tambah ke keranjang: `method="post"` ke `$aksi`, `@csrf`, field `variant_id` (radio/select bila varian > 1, hidden bila satu) dan `qty` (kecuali produk digital).
- Ubah keranjang: form `PUT` ke URL keranjang (`@csrf @method('PUT')`) dengan input `qty[variant_id]`; hapus baris: form `DELETE` ke `hapus`.
- Filter katalog: `method="get"` ke `$aksi` dengan field `q, merek, min, max, urut, tersedia`.

Halaman lain (checkout, status pesanan, akun, masuk/daftar, alamat, unduhan, cek pesanan) memakai view bawaan app di dalam layout theme;
theme cukup memberi gaya dasar untuk elemen formulir, tabel, dan pesan (`[role=alert]`, `[role=status]`).
Pertahankan atribut `data-*` (`data-wishlist`, `data-wishlist-form`, `data-wishlist-masuk`, `data-wishlist-kosong`, `data-home-*`, `data-filter-produk`, `data-produk`, `data-harga`, `data-tambah-keranjang`, `data-keranjang`, `data-baris`, `data-subtotal`, `data-checkout`, `data-keranjang-kosong`) agar pengujian tetap berjalan.

## Lisensi
AGPL-3.0-only. Lihat `LICENSE`.
