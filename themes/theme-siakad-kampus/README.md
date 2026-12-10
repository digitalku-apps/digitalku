# Theme Siakad Kampus

Frontend theme for [Digitalku Siakad Kampus](https://github.com/digitalku-apps/app-siakad-kampus).
One folder = one theme. The theme contract: `docs/spec/05-branding-theme.md` in the monorepo.

| Theme | Description |
|---|---|
| `classic` | Simple, light, no build step, supports RTL |
| `modern` | A large gradient hero, coloured campus figures, announcements as cards |
| `minimal` | Typographic and airy (serif headings), announcements as a dated list |
| `portal` | News-portal style: utility top bar, featured announcement with a side column, dark figures band, dated announcement rows; forest green and gold |
| `executive` | Corporate style: dark large-type hero, floating figures strip, programme list, announcement grid; charcoal, violet and teal |
| `admission` | Admissions-first style: warm hero with a PMB button, programme finder (level and keyword filter, a small script), promo figure cards, rounded footer; rose and amber |

The three newest themes (`portal`, `executive`, `admission`) ship their own palette and also offer the `brand_colors` option to use the institution brand colours instead.

Short rules: no PHP (only Blade, CSS, JS, images), no `@php`.
Allowed helpers: `setting()`, `theme_option()`, `asset_theme()`, `theme_layout()`, `menu()`, `__()`,
and the components `<x-dk::...>`. A layout must call `<x-dk::theme.head />` in `<head>` and `<x-dk::theme.body />` before `</body>`.

## Page data contract (app-siakad-kampus)
Every page receives `$tautan` = `['beranda', 'pengumuman', 'kontak', 'masuk']` (the URLs already follow the active language).
Text uses the keys `siakad::siakad.situs.*`.

| Page | View | Data |
|---|---|---|
| Home `/` | `pages/home` | `$pengumuman` (the 3 latest), `$prodi` (`kode, label, jenjang, nama, fakultas, akreditasi`), `$statistik` (`mahasiswa, dosen, prodi`) |
| Announcements `/pengumuman` | `pages/news` | `$items`, `$halaman` (`ke, dari, sebelum, berikut`) |
| Detail `/pengumuman/{id}` | `pages/news-detail` | `$item`, `$lainnya` (3 others) |
| Page `/halaman/{slug}` | `pages/page` | `$halaman` (`judul, isi, gambar, url, diperbarui`) |
| Contact `/kontak` | `pages/contact` | `$kontak` (`nama, alamat, telepon, email, website, whatsapp, whatsapp_url, jam, peta`; everything except `nama` may be `null`) |
| PMB `/pmb` | `pages/pmb` | `$gelombang` (`nama, angkatan, mulai, selesai, biaya, keterangan`; `null` when registration is closed; `biaya`/`keterangan` may be `null`), `$pilihan` (programme id => label), `$kelasProgram` (code => label), `$aksi` (the POST URL), `$cekStatus` (the status-check URL) |
| PMB status `/pmb/status` | `pages/pmb-status` | `$nomor`, `$tanggalLahir`, `$dicari` (bool), `$hasil` (`nomor, nama, status, status_label, gelombang, pilihan` (a list), `prodi_diterima, catatan, langkah`; or `null`), `$terdaftar` (the new number after registering, or `null`), `$aksi` (the GET URL), `$formulir` (the form URL) |

An announcement item: `id, judul, ringkas, isi` (plain text; show it with `white-space: pre-line`), `tanggal, tanggal_iso, url`,
`gambar` (a URL or `null`), `lampiran` (`['url', 'nama']` or `null`).
`$halaman['isi']` is already sanitised and is an `HtmlString`: print it with `{{ $halaman['isi'] }}` (it is not escaped).
`$kontak['peta']` only contains a Google Maps/OpenStreetMap embed URL that passed validation; show it in an `<iframe>`.
The `menu('header')` menu contains Home, the pages shown in the menu, Announcements, Contact. A page without a view in the theme uses the app's default view.
Only announcements marked "show on the public website" that have been published and have not ended are shown.

The PMB pages use the text keys `siakad::siakad.pmb.*`. The `pages/pmb` form must have: `method="post"`, `enctype="multipart/form-data"`,
`@csrf`, all field names as in the app's default view (`nama, nik, jenis_kelamin, tempat_lahir, tanggal_lahir, nama_ibu, email, telepon, alamat,
asal_sekolah, tahun_lulus, prodi1_id, prodi2_id, kelas_program, foto, ijazah, setuju`), the `old()` values, the `$errors` messages (a summary and per field),
and the honeypot input `situs_web` moved off-screen (`aria-hidden`, `tabindex="-1"`) as in the default view.
`$hasil['status']` is one of `baru, diverifikasi, diterima, ditolak`; show `catatan` with `white-space: pre-line`.
Keep the `data-pmb-*` attributes (`form, closed, wave, errors, status-form, registered, not-found, result`) so the tests keep working.

## License
AGPL-3.0-only. See `LICENSE`.
