# Theme Web Desa

Frontend theme for [Digitalku Web Desa](https://github.com/digitalku-apps/app-webdesa).
One folder = one theme. The theme contract: `docs/spec/05-branding-theme.md` in the monorepo, village data: `docs/spec/50-webdesa.md` §12.

| Theme | Description |
|---|---|
| `asri` | Green and friendly: a large photo banner of the village office, quick-service icons, picture news cards, an announcements & events column on the side |
| `modern` | Blue and bold: a dark header, a split banner (the title beside the photo), population figures right below the banner, square service cards |
| `minimal` | Text first: no banner photo, news as a list of headlines without pictures, few rules, light on a weak signal |
| `pesisir` | Coastal villages: a photo banner with a wave-curved edge, service icons floating below it, population figures in large tiles; deep sea, aqua and sand |
| `tani` | Farming villages: a split banner (olive text panel beside the photo), a bold number strip of village figures, services as outlined stamps; olive, soil and harvest yellow |
| `wisata` | Tourism villages: a full-width photo banner with a large serif title, attractions first in a photo mosaic, news as a clean list; raspberry, plum and gold |

Short rules: no PHP (only Blade, CSS, JS, images), no `@php`. Plain CSS with no build step, logical properties only (RTL).
Allowed helpers: `setting()`, `theme_option()`, `asset_theme()`, `theme_layout()`, `menu()`, `__()`, and the components `<x-dk::...>`.
A layout must call `<x-dk::theme.head />` in `<head>` and `<x-dk::theme.body />` before `</body>`, and the footer must contain `<x-dk::credit />`.

The new themes (`pesisir`, `tani`, `wisata`) ship their own palette and a `brand_colors` option (default off) that switches to the brand variables from core.

Theme options (Settings → Appearance): `hero_judul`, `hero_gambar` (asri, modern, pesisir, tani, wisata; empty = the office photo from the Village profile), `footer_tentang`.

## Pages the theme does not have to make

A theme only needs to provide `pages/home`, `pages/kabar-list` and `pages/kabar`. Other pages that the theme does not have use the app's fallback views
(`resources/views/frontend/pages/*` in app-webdesa) inside the theme layout. The fallback views use plain HTML elements and the classes
`fb-meta`, `fb-grid`, `fb-nav`, and `data-*` attributes on forms (`data-form-surat`, `data-form-pengaduan`, `data-form-kontak`,
`data-form-verifikasi`), so style those in the theme's CSS. To replace a fallback page, copy its view into the theme's `views/pages/`.

## Data contract (app-webdesa)

A theme never reads the database. Every theme view receives `$desa`:

| Key | Contents |
|---|---|
| `nama`, `jenis` (`desa`/`kelurahan`), `jenis_label` | The name and type of the area |
| `kecamatan`, `kabupaten`, `provinsi`, `kode_pos` | Each text or `null` |
| `wilayah` | "Kecamatan X, Kabupaten Y, Provinsi Z" or `null` |
| `kontak` | `alamat, telepon, email, jam_layanan` (each or `null`) |
| `kepala_desa` | `nama, jabatan, foto, nip, pendidikan, kepala_desa` or `null` |
| `tautan` | URLs following the active language: `beranda, profil, pemerintahan, lembaga, kabar, pengumuman, agenda, rss, potensi, umkm, galeri, transparansi, dokumen, statistik, layanan, pengaduan, kontak` |
| `menu` | The main menu: a list of `label, url` (including the static pages shown in the menu) |
| `pengumuman_sematan` | Pinned announcements currently showing: a list of `judul, url` |

Text uses the keys `desa::desa.situs.*` and `desa::desa.statistik.*`.

**A news card**: `id, judul, url, ringkasan, gambar` (a URL or `null`), `kategori` (`nama, url` or `null`), `penulis` (a name or `null`),
`waktu` (ISO 8601), `waktu_label`. **A page** (pagination): `ke, dari, total, sebelum, berikut`.

| Page | View | Data |
|---|---|---|
| Home `/` | `pages/home` | `$sambutan` (an HtmlString or `null`), `$foto_kantor` (a URL or `null`), `$kabar` (a list of cards), `$pengumuman` (a list of `id, judul, isi, mulai, selesai, disematkan, lampiran`), `$agenda` (a list of `judul, deskripsi, mulai, mulai_iso, selesai, lokasi, penyelenggara, hari, bulan`), `$statistik` (`penduduk, kk, laki, perempuan, url` or `null`), `$potensi` (a list of `judul, url, ringkasan, gambar, kategori`), `$galeri` (a list of `url, keterangan, album, album_url`), `$layanan` (a list of `kunci, label, url, ikon`) |
| News list, category | `pages/kabar-list` | `$judul`, `$kabar` (a list of cards), `$kategori` (a list of `nama, url`), `$halaman`, `$paginator` |
| News | `pages/kabar` | `$kabar` (a card + `isi` (an HtmlString, already sanitised), `gambar_keterangan`), `$terkait` (a list of cards), `$pratinjau` (bool) |
| Static page | `pages/halaman` | `$halaman` (`judul, isi`), `$layout` |
| Others | `pages/{profil, pemerintahan, lembaga, lembaga-detail, pengumuman, agenda, potensi-list, potensi, umkm-list, umkm, galeri, album, transparansi, dokumen, statistik, layanan, surat-ajukan, surat-terkirim, surat-status, surat-cek, pengaduan, pengaduan-form, pengaduan-terkirim, pengaduan-status, kontak}` | See the fallback view with the same name in app-webdesa; the data is exactly the same. |

Citizens' personal data is never sent to a theme: statistics are aggregates only, and names in the letter check and the complaint list are already masked.
