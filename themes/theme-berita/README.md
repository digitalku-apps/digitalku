# Theme Berita

Frontend theme for [Digitalku Berita](https://github.com/digitalku-apps/app-berita).
One folder = one theme. The theme contract: `docs/spec/05-branding-theme.md` in the monorepo.

| Theme | Description |
|---|---|
| `portal` | A classic news portal: date bar, brand-coloured section menu, breaking-news ticker, big headline, most-read column on the side |
| `magazine` | An editorial magazine: a centred serif masthead, a mosaic of large photos with the headline over the picture, a three-column grid |
| `minimal` | Text first: one narrow column, a text menu, headline lists instead of photo grids, side blocks placed at the bottom |
| `pulse` | A digital newsroom: a dark header, a pulsing breaking-news ticker, the latest stories as a timeline feed with the time up front; graphite and coral |
| `harian` | A daily newspaper: a centred nameplate between double rules, a three-column front page (latest, lead story, most read), sections as ruled columns; ink, teal and brick |
| `sorot` | Photo-led: a wide hero with the headline over the picture, a wall of tall photo cards, sections as rows of photos; black, white and magenta |
| `ledger` | Business & finance: a three-column board (most read, lead story, timestamped tape of the latest), serif headlines, a dark ticker; navy and emerald |
| `arena` | Sports: a blue header, a numbered scoreboard strip of the top stories, big story cards, section headings on an orange ribbon; royal blue and orange |
| `lokal` | Regional & community news: a warm feel, a pill-shaped section menu, rounded cards, sections on softly tinted panels; forest green and marigold |

The category themes (`pulse`, `harian`, `sorot`, `ledger`, `arena`, `lokal`) ship their own palette and a `brand_colors` option (default off) that switches to the brand variables from core.

Short rules: no PHP (only Blade, CSS, JS, images), no `@php`. Plain CSS with no build step, logical properties only (RTL).
Allowed helpers: `setting()`, `theme_option()`, `asset_theme()`, `theme_layout()`, `menu()`, `__()`,
and the components `<x-dk::...>` and `<x-news::...>`. A layout must call `<x-dk::theme.head />` in `<head>` and `<x-dk::theme.body />` before `</body>`,
and the footer must contain `<x-dk::credit />`.

Theme options (Settings → Appearance): `show_tanggal`, `show_breaking`, `footer_tentang`.

## Ad slots

Ads are managed in the admin (News → Ads); the theme only places the slots. An empty slot produces no HTML.

| Component | Position |
|---|---|
| `<x-news::iklan posisi="header" />` | In the header |
| `<x-news::iklan posisi="sidebar" />` | The side column |
| `<x-news::iklan posisi="beranda_tengah" />` | The middle of the home page |
| `<x-news::iklan posisi="bawah_artikel" />` | After the article body |
| `<x-news::iklan-sticky />` | Stuck to the bottom of the screen with a close button (place once in the layout) |

"Inside article" ads are inserted by the app into `isi` after the Nth paragraph; the theme does not need to do anything.
Classes you can style: `.dk-iklan`, `.dk-iklan-label`, `.dk-iklan-sticky`, `.dk-iklan-sticky-close`.

## Page data contract (app-berita)

Every theme view receives `$portal`:

| Key | Contents |
|---|---|
| `nama`, `tagline` | The publication name and tagline (in the active language, or `null`) |
| `tanggal` | Today's date in the site's time zone, e.g. "Senin, 7 Desember 2026" |
| `tautan` | URLs: `beranda, cari, indeks, kontak, rss` (following the active language) |
| `rubrik` | The section menu: a list of `nama, url, warna` (hex or `null`), `anak` (a list of `nama, url, warna`) |
| `breaking` | Breaking news of the last 2 days: a list of `judul, url` |
| `halaman` | Static pages shown in the menu: a list of `judul, url` |
| `tampil_dibaca` | Show the reader count on cards (bool) |

Text uses the keys `news::news.situs.*`, `news::news.kontak.*` and `news::news.komentar.*`.

**An article card** (home, lists, related, most read): `id, judul, url, ringkasan, tipe` (`standar`/`foto`/`video`), `gambar` (a URL or `null`),
`gambar_keterangan`, `rubrik` (`nama, url, warna` or `null`), `penulis` (`nama, url` (`url` may be `null`) or `null`),
`waktu` (ISO 8601), `waktu_label`, `waktu_relatif`, `dibaca` (int), `breaking` (bool).

| Page | View | Data |
|---|---|---|
| Home `/` | `pages/home` | `$headline`, `$terbaru`, `$populer`, `$pilihan` (lists of cards), `$blok` (a list of `rubrik` (`nama, url, warna`), `artikel` (a list of cards)), `$topik` (a list of `judul, url, gambar, deskripsi`), `$kosong` (bool, no articles yet) |
| Section, tag, topic, author, search, index | `pages/list` | `$jenis` (`rubrik`/`tag`/`topik`/`penulis`/`cari`/`indeks`), `$judul`, `$artikel` (a list of cards), `$halaman` (`ke, dari, total, sebelum, berikut`), `$paginator`, `$populer`; extras per kind: `$deskripsi`, `$rubrik` (+ `induk`, `anak`), `$rss`, `$topik`, `$penulis` (`nama, url, foto, jabatan, bio, sosial`), `$q`, `$indeks` (`tanggal, maks, rubrik, sebelum, berikut, aksi, opsi_rubrik` (a list of `slug, nama`)) |
| Article | `pages/article` | `$artikel` (a card + `isi` (HtmlString, already sanitised, the dateline & in-article ads already inserted), `gambar_kredit`, `galeri` (a list of `url, keterangan`), `video` (an embed URL or `null`), `dateline`, `sumber` (`nama, url` or `null`), `diperbarui_label`, `tag` (a list of `nama, url`), `topik`, `profil` (author data or `null`)), `$terkait`, `$populer`, `$komentar` (`tampil, terbuka, url, jumlah, daftar` (a list of `id, nama, redaksi, isi, waktu, waktu_label, balasan`)), `$bagikan` (`whatsapp, facebook, x, telegram, email`), `$pratinjau` (bool) |
| Static page | `pages/page` | `$halaman` (`judul, isi, diperbarui`), `$redaksi` (a list of author data for the newsroom staff), `$layout` |
| Contact | `pages/contact` | `$kontak` (`alamat, telepon, email`, each or `null`), `$aksi` (the POST URL) |

An article's `isi`, a page's `isi` and a comment's `isi` are `HtmlString`s: print them with `{{ }}`.

Forms that must be kept:
- Search: `method="get"` to `$portal['tautan']['cari']` with the field `q`.
- Index: `method="get"` to `$indeks['aksi']` with the fields `tanggal` (max. `$indeks['maks']`) and `rubrik`.
- Comments: `method="post"` to `$komentar['url']`, `@csrf`, the fields `nama, email, isi, parent_id` (replies), and the hidden honeypot `situs_web`.
- Contact: `method="post"` to `$aksi`, `@csrf`, the fields `nama, email, subjek, pesan`.

Keep the `data-*` attributes (`data-home-*`, `data-portal-*`, `data-sidebar-populer`, `data-artikel*`, `data-terkait`, `data-bagikan`, `data-komentar*`,
`data-form-*`, `data-list-kosong`, `data-penulis-bio`, `data-halaman-isi`, `data-redaksi`, `data-pratinjau`) so the tests keep working.

## License
AGPL-3.0-only. See `LICENSE`.
