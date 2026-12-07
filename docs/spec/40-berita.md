# 40 — Portal Berita

Status: draf · 2026-12-07 (keputusan default §15 — belum dikonfirmasi pemilik)

App: `apps/app-berita`. Portal berita/media online untuk redaksi kecil–menengah: penulisan dengan alur redaksi,
rubrik, tag, iklan, komentar termoderasi, statistik baca, SEO berita (Google News, RSS).
Gratis, single-tenant, rilis zip siap pasang (sama seperti Siakad & E-commerce).
Memakai semua fitur core + modul Fase 2 (installer, updater, backup, media, import-export, seo, api).

---

## 1. Lingkup MVP (1.0)

| Area | Isi |
|---|---|
| Konten | artikel tipe `standar`, `foto` (galeri), `video` (embed YouTube/Vimeo); judul, slug, judul SEO, ringkasan, isi (Tiptap), gambar utama + keterangan & kredit foto, dateline (lokasi), sumber, rubrik, tag, topik, penulis & editor |
| Redaksi | status `draf` → `review` → `terjadwal`/`terbit` → `arsip`; kirim ke editor, kembalikan dengan catatan, jadwal terbit, riwayat revisi + pulihkan, kunci sunting (satu penyunting aktif) |
| Penanda | headline (slider beranda), breaking news (ticker), pilihan editor, artikel disematkan per rubrik |
| Taksonomi | rubrik bertingkat (warna, urutan, tampil di menu), tag, topik/liputan khusus (halaman sendiri + gambar sampul) |
| Penulis | profil penulis dari user admin (nama tampil, foto, bio, media sosial), halaman penulis; byline tamu (nama bebas) untuk kiriman luar |
| Komentar | bawaan, tanpa akun pembaca (nama + email), moderasi (tahan/terbit/spam), honeypot + batas laju, balasan 1 tingkat, buka/tutup per artikel, tutup otomatis setelah N hari |
| Iklan | slot tetap (header, sidebar, dalam artikel, bawah artikel, popup/sticky bawah opsional); banner gambar + tautan atau kode HTML (hanya super-admin); periode tayang, prioritas, hitung tayang & klik |
| Statistik | jumlah baca per artikel (unik per pengunjung/hari, bot diabaikan), terpopuler hari/minggu/bulan, dasbor redaksi (produksi per penulis, artikel terbaca) |
| Frontend | beranda, rubrik, tag, topik, penulis, detail artikel (bagikan, baca juga, terkait), pencarian, indeks per tanggal, halaman statis (tentang, redaksi, pedoman media siber, kontak), RSS |
| SEO | meta/OG/Twitter per artikel, JSON-LD `NewsArticle` + `BreadcrumbList`, sitemap + **Google News sitemap** (48 jam terakhir), RSS per rubrik, canonical, `max-image-preview:large` |
| Laporan | artikel per penulis/rubrik per periode, terpopuler, iklan (tayang, klik, CTR); ekspor (module-import-export) |
| Frontend theme | 3 theme bawaan (`portal`, `magazine`, `minimal`) di `themes/theme-berita/`; kontrak data di README theme |
| Installer | identitas media (nama, tagline, alamat redaksi, kontak), pilihan theme, data demo |

Di luar MVP: akun pembaca & langganan/paywall, newsletter, AMP, push notification, konten multi-bahasa
(terjemahan artikel), live blog/live report, polling, kiriman artikel dari pembaca (UGC), integrasi media sosial
otomatis (auto-post), podcast.

## 2. Struktur kode

Sama dengan app lain: kode domain di dalam app (`app/News/...`, namespace `App\News\...`), per area
`Artikel`, `Taksonomi`, `Redaksi`, `Penulis`, `Komentar`, `Iklan`, `Statistik`, `Halaman`, `Situs`, `Laporan`,
`Install`, `Support`.

- Tabel: prefix `news_` (mis. `news_articles`, `news_categories`, `news_comments`, `news_ads`).
- Permission: `news.{resource}.{action}`, mis. `news.articles.publish`, `news.comments.moderate`.
- Route admin `/admin/news/*` (nama `dk.news.admin.*`); frontend lewat theme (§11).
- Bahasa: `app/News/lang/{id,en,ar}/news.php`, kunci sama persis di ketiga bahasa.

## 3. Peran

| Role | Ringkas |
|---|---|
| `super-admin`, `admin` | dari core |
| `pemimpin-redaksi` | semua konten & penanda, terbitkan, rubrik/tag/topik, iklan, komentar, laporan, pengaturan berita |
| `editor` | sunting & terbitkan semua artikel, penanda, tag/topik, moderasi komentar |
| `penulis` | buat & sunting artikel **sendiri**, kirim ke review; terbitkan sendiri hanya bila diizinkan setting |
| `kontributor` | buat draf sendiri & kirim ke review; tidak bisa terbitkan / sunting setelah terbit |
| `iklan` | kelola iklan & lihat laporan iklan |

Kepemilikan lewat izin: tanpa `news.artikel.semua`, pengguna hanya melihat & menyunting artikel miliknya (`author_id`).

## 4. Artikel

- Kolom utama: tipe, judul, slug (unik, bisa diubah; slug lama dialihkan 301), judul SEO, ringkasan, isi (HTML
  tersanitasi core), gambar utama (module-media) + keterangan + kredit, galeri (tipe foto), URL video (tipe video),
  dateline, sumber (teks + URL), rubrik utama + rubrik tambahan, tag, topik, penulis (user) atau byline tamu,
  editor, `diterbitkan_at`, `diperbarui_at` tampil, komentar dibuka, penanda (headline, breaking, pilihan),
  `noindex` opsional.
- URL publik: `/{rubrik}/{slug}` atau `/berita/{yyyy}/{mm}/{dd}/{slug}` (pilih di setting; default `/{rubrik}/{slug}`),
  pengalihan 301 jika rubrik/slug berubah.
- Isi: sisipan "Baca juga" (pilih artikel), embed (YouTube, X/Twitter, Instagram) lewat blok aman (iframe
  whitelist), gambar dari media.
- Revisi: tiap simpan membuat revisi (maks. N per artikel, default 30); bandingkan & pulihkan.
- Kunci sunting: saat artikel dibuka orang lain dalam 2 menit terakhir, tampil peringatan + ambil alih.
- Terjadwal: bukan status tersimpan — artikel `terbit` dengan `diterbitkan_at` di masa depan; tayang otomatis saat waktunya tiba
  (query publik `status = terbit AND diterbitkan_at <= now`), tanpa bergantung pada cron.

## 5. Alur redaksi

| Dari → ke | Siapa |
|---|---|
| draf → review | pemilik (penulis/kontributor) |
| review → draf (kembalikan + catatan) | editor, pemimpin-redaksi |
| draf/review → terbit / terjadwal | editor, pemimpin-redaksi; penulis bila `news.redaksi.terbit_sendiri` |
| terbit → arsip / draf (tarik) | editor, pemimpin-redaksi |
| hapus (soft delete, sampah 30 hari) | pemilik untuk draf; editor ke atas untuk semua |

Catatan redaksi per artikel (internal, tidak tampil publik). Audit core mencatat perubahan status.

## 6. Taksonomi & penulis

- **Rubrik**: nama, slug, induk (2 tingkat), deskripsi, warna, urutan, tampil di menu, aktif.
- **Tag**: nama, slug; digabung (merge) & dibersihkan (tanpa artikel).
- **Topik**: judul, slug, deskripsi, gambar sampul, aktif, urutan; artikel bisa masuk banyak topik.
- **Profil penulis**: 1–1 dengan user admin (`news_authors`): nama tampil, slug, foto, bio, tautan sosial,
  tampil di halaman redaksi.

## 7. Komentar

- Form: nama, email (tidak ditampilkan), isi; balasan 1 tingkat; teks polos (tanpa HTML, tautan dibuat tidak aktif
  atau `rel="nofollow ugc"`).
- Mode setting: `nonaktif` | `moderasi` (default: semua ditahan dulu) | `langsung` (terbit, kecuali kata terlarang).
- Antispam: honeypot, batas laju per IP, daftar kata terlarang, tandai spam, blokir email/IP.
- Moderasi massal (setujui, spam, hapus); notifikasi moderator untuk komentar baru.
- Data pribadi: email & IP disimpan untuk moderasi; dihapus otomatis untuk komentar spam > 30 hari.

## 8. Iklan

- Slot tetap yang dikenal theme: `header`, `sidebar`, `dalam_artikel` (setelah paragraf ke-N), `bawah_artikel`,
  `beranda_tengah`, `sticky_bawah`.
- Iklan: nama, slot, tipe `gambar` (gambar desktop + mobile, tautan, buka tab baru) atau `kode` (HTML/JS mentah —
  hanya super-admin, karena bisa memuat skrip), mulai/selesai, prioritas, aktif.
- Banyak iklan pada satu slot → bergiliran (acak berbobot prioritas).
- Hitung tayang (agregat per hari) dan klik (lewat `/iklan/{id}/klik` lalu dialihkan; `rel="sponsored"`).

## 9. Statistik baca

- Penghitung per artikel lewat request ringan setelah halaman dimuat (tidak menghambat cache halaman);
  unik per pengunjung per hari (cookie/hash IP+UA, tanpa menyimpan IP mentah); user-agent bot diabaikan.
- Agregat harian `news_article_views (article_id, tanggal, jumlah)` + total di artikel.
- Terpopuler: dihitung dari agregat 1/7/30 hari, di-cache.
- Jumlah baca tampil di publik opsional (setting).

## 10. Halaman statis

- Halaman: judul, slug, isi (Tiptap), layout theme (spec 05), tampil di menu footer, aktif.
- Installer membuat: Tentang Kami, Redaksi (daftar penulis otomatis), Pedoman Media Siber, Kontak (form kirim email
  ke redaksi dengan honeypot + batas laju), Kebijakan Privasi.

## 11. Frontend & theme

- Paket `themes/theme-berita/` berisi `portal` (padat, banyak rubrik — ala portal nasional), `magazine`
  (gambar besar, tipografi editorial), `minimal` (bersih, satu kolom, cepat). Presentation-only (spec 05).
- Halaman: beranda (headline, breaking ticker, terbaru, blok per rubrik, populer, pilihan editor, topik), rubrik,
  tag, topik, penulis, detail artikel, pencarian, indeks tanggal, halaman statis, kontak.
- Theme menerima data siap pakai (view model) — tidak query sendiri; kontrak di README theme.
- Tampilan cepat: gambar `loading="lazy"` + ukuran WebP dari module-media, cache halaman publik untuk tamu
  (dibersihkan saat artikel berubah).
- Footer atribusi dari core (tidak dihapus/dikaburkan).

## 12. Notifikasi

- Editor/pemimpin-redaksi: artikel dikirim ke review; komentar baru menunggu moderasi (ringkasan, bukan per komentar).
- Penulis: artikel diterbitkan, dikembalikan (dengan catatan), dijadwalkan.
- Email (SMTP core) + notifikasi in-app core.

## 13. Settings → Berita

Identitas media (nama, tagline, alamat redaksi, telepon, email, nama untuk Google News), format URL artikel,
jumlah artikel per halaman, penulis boleh terbitkan sendiri, komentar (mode, tutup setelah N hari, kata terlarang),
tampilkan jumlah baca, batas revisi, posisi iklan dalam artikel (paragraf ke-N), tombol bagikan yang tampil.

## 14. Installer & data demo

Langkah installer: identitas media + pilihan theme, data demo (rubrik, tag, topik, 3 penulis, ± 30 artikel
dengan gambar buatan GD, komentar, iklan contoh, halaman statis) yang bisa dihapus (spec 07).

## 15. Keputusan default (perlu konfirmasi)

1. Kode domain di app (`App\News`, tabel `news_`, permission `news.*`), bukan modul.
2. Konten artikel **satu bahasa** (bahasa default situs); antarmuka tetap id/en/ar. Terjemahan artikel di luar MVP.
3. Komentar **bawaan** dengan moderasi, tanpa akun pembaca (tanpa Disqus/layanan pihak ketiga).
4. Iklan **bawaan** (banner gambar + kode HTML khusus super-admin).
5. Peran redaksi: `pemimpin-redaksi`, `editor`, `penulis`, `kontributor`, `iklan`.
6. RSS + Google News sitemap termasuk MVP; AMP di luar MVP.
7. Theme bawaan: `portal`, `magazine`, `minimal`.
8. URL artikel default `/{rubrik}/{slug}`.

## 16. Urutan pengerjaan

1. Skeleton `apps/app-berita` (salin pola app-ecommerce: core, modul, CI matrix, split) + role & settings.
2. Taksonomi (rubrik, tag, topik) + profil penulis.
3. Artikel (editor, media, galeri/video, revisi, kunci sunting, jadwal) + alur redaksi & notifikasi.
4. Frontend fallback (beranda, rubrik, tag, topik, penulis, artikel, cari, indeks) + halaman statis & kontak
   + SEO (meta, JSON-LD, sitemap, Google News sitemap, RSS).
5. Statistik baca + terpopuler + dasbor redaksi.
6. Komentar + moderasi.
7. Iklan.
8. Laporan.
9. Theme `portal`/`magazine`/`minimal` + installer & data demo.
10. Rilis `app-berita-v1.0.0`.
