# Theme Web Desa

Theme frontend untuk [Digitalku Web Desa](https://github.com/digitalku-apps/app-webdesa).
Satu folder = satu theme. Kontrak theme: `docs/spec/05-branding-theme.md` di monorepo, data desa: `docs/spec/50-webdesa.md` §12.

| Theme | Keterangan |
|---|---|
| `asri` | Hijau dan ramah: banner foto kantor desa besar, ikon layanan cepat, kartu kabar bergambar, kolom pengumuman & agenda di samping |
| `modern` | Biru dan tegas: header gelap, banner terbagi (judul di samping foto), angka penduduk tepat di bawah banner, kartu layanan kotak |
| `minimal` | Mengutamakan teks: tanpa foto banner, kabar berupa daftar judul tanpa gambar, sedikit garis, ringan di sinyal lemah |

Aturan singkat: tanpa PHP (hanya Blade, CSS, JS, gambar), tanpa `@php`. CSS biasa tanpa build step, hanya properti logis (RTL).
Helper yang boleh dipakai: `setting()`, `theme_option()`, `asset_theme()`, `theme_layout()`, `menu()`, `__()`, dan komponen `<x-dk::...>`.
Layout wajib memanggil `<x-dk::theme.head />` di `<head>` dan `<x-dk::theme.body />` sebelum `</body>`, dan footer wajib memuat `<x-dk::credit />`.

Opsi theme (Pengaturan → Tampilan): `hero_judul`, `hero_gambar` (asri, modern; kosong = foto kantor dari Profil desa), `footer_tentang`.

## Halaman yang tidak dibuat theme

Theme cukup menyediakan `pages/home`, `pages/kabar-list`, dan `pages/kabar`. Halaman lain yang tidak ada di theme memakai view cadangan app
(`resources/views/frontend/pages/*` di app-webdesa) di dalam layout theme. View cadangan memakai elemen HTML biasa dan kelas
`fb-meta`, `fb-grid`, `fb-nav`, serta atribut `data-*` pada formulir (`data-form-surat`, `data-form-pengaduan`, `data-form-kontak`,
`data-form-verifikasi`), jadi beri gaya pada itu di CSS theme. Untuk mengganti halaman cadangan, salin view-nya ke `views/pages/` theme.

## Kontrak data (app-webdesa)

Theme tidak pernah membaca database. Semua view theme menerima `$desa`:

| Kunci | Isi |
|---|---|
| `nama`, `jenis` (`desa`/`kelurahan`), `jenis_label` | Nama dan jenis wilayah |
| `kecamatan`, `kabupaten`, `provinsi`, `kode_pos` | Masing-masing teks atau `null` |
| `wilayah` | "Kecamatan X, Kabupaten Y, Provinsi Z" atau `null` |
| `kontak` | `alamat, telepon, email, jam_layanan` (masing-masing atau `null`) |
| `kepala_desa` | `nama, jabatan, foto, nip, pendidikan, kepala_desa` atau `null` |
| `tautan` | URL sesuai bahasa aktif: `beranda, profil, pemerintahan, lembaga, kabar, pengumuman, agenda, rss, potensi, umkm, galeri, transparansi, dokumen, statistik, layanan, pengaduan, kontak` |
| `menu` | Menu utama: list `label, url` (termasuk halaman statis yang tampil di menu) |
| `pengumuman_sematan` | Pengumuman disematkan yang sedang tayang: list `judul, url` |

Teks memakai kunci `desa::desa.situs.*` dan `desa::desa.statistik.*`.

**Kartu kabar**: `id, judul, url, ringkasan, gambar` (URL atau `null`), `kategori` (`nama, url` atau `null`), `penulis` (nama atau `null`),
`waktu` (ISO 8601), `waktu_label`. **Halaman** (paginasi): `ke, dari, total, sebelum, berikut`.

| Halaman | View | Data |
|---|---|---|
| Beranda `/` | `pages/home` | `$sambutan` (HtmlString atau `null`), `$foto_kantor` (URL atau `null`), `$kabar` (list kartu), `$pengumuman` (list `id, judul, isi, mulai, selesai, disematkan, lampiran`), `$agenda` (list `judul, deskripsi, mulai, mulai_iso, selesai, lokasi, penyelenggara, hari, bulan`), `$statistik` (`penduduk, kk, laki, perempuan, url` atau `null`), `$potensi` (list `judul, url, ringkasan, gambar, kategori`), `$galeri` (list `url, keterangan, album, album_url`), `$layanan` (list `kunci, label, url, ikon`) |
| Daftar kabar, kategori | `pages/kabar-list` | `$judul`, `$kabar` (list kartu), `$kategori` (list `nama, url`), `$halaman`, `$paginator` |
| Kabar | `pages/kabar` | `$kabar` (kartu + `isi` (HtmlString, sudah disanitasi), `gambar_keterangan`), `$terkait` (list kartu), `$pratinjau` (bool) |
| Halaman statis | `pages/halaman` | `$halaman` (`judul, isi`), `$layout` |
| Lainnya | `pages/{profil, pemerintahan, lembaga, lembaga-detail, pengumuman, agenda, potensi-list, potensi, umkm-list, umkm, galeri, album, transparansi, dokumen, statistik, layanan, surat-ajukan, surat-terkirim, surat-status, surat-cek, pengaduan, pengaduan-form, pengaduan-terkirim, pengaduan-status, kontak}` | Lihat view cadangan dengan nama sama di app-webdesa; datanya sama persis. |

Data pribadi warga tidak pernah dikirim ke theme: statistik hanya agregat, nama pada cek surat dan daftar pengaduan sudah disamarkan.
