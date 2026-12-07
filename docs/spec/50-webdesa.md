# 50 — Web Desa

Status: draf · 2026-12-07 (keputusan default §16 — belum dikonfirmasi pemilik)

App: `apps/app-webdesa`. Situs resmi pemerintah desa/kelurahan: profil & informasi publik (kabar desa, pemerintahan,
potensi & UMKM, galeri, agenda, transparansi APBDes, statistik) plus layanan warga (pengajuan surat online,
pengaduan) dengan data penduduk minimal untuk verifikasi.
Gratis, single-tenant (satu desa per instalasi), rilis zip siap pasang (sama seperti app lain).
Memakai semua fitur core + modul Fase 2 (installer, updater, backup, media, import-export, seo, api).

---

## 1. Lingkup MVP (1.0)

| Area | Isi |
|---|---|
| Profil desa | identitas (nama desa, kecamatan, kabupaten, provinsi, kode desa Kemendagri, kode pos), sejarah, visi & misi, geografis (luas, batas wilayah, peta embed), wilayah administratif (dusun/RW/RT), logo & foto kantor |
| Pemerintahan | perangkat desa (nama, jabatan, foto, NIP/NIPD opsional, urutan, masa jabatan), BPD & lembaga desa (LPM, PKK, Karang Taruna, dll.) dengan pengurus, struktur organisasi |
| Kabar desa | artikel (judul, slug, isi Tiptap, gambar, kategori, status draf/terbit, jadwal terbit), pengumuman (dengan masa tayang, bisa disematkan), agenda kegiatan (tanggal, waktu, lokasi) |
| Potensi & UMKM | potensi desa (wisata, pertanian, dll. — judul, kategori, foto, isi, lokasi), lapak UMKM warga (produk, harga, foto, pemilik, tombol WhatsApp — tanpa transaksi) |
| Galeri | album foto (dari module-media) dan video (embed YouTube) |
| Transparansi | APBDes per tahun (pendapatan, belanja per bidang, pembiayaan; anggaran vs realisasi) dengan infografis; dokumen publik (Perdes, RPJMDes, RKPDes, laporan, SK — unggah PDF, kategori, tahun) |
| Statistik | statistik penduduk agregat (jumlah, jenis kelamin, kelompok umur, dusun, pendidikan, pekerjaan, agama, status perkawinan) dihitung otomatis dari data penduduk — **tanpa** data pribadi di publik; bisa disembunyikan per kategori |
| Penduduk | data minimal untuk layanan: NIK (terenkripsi), No. KK, nama, jenis kelamin, tempat & tanggal lahir, alamat (dusun/RW/RT), agama, pendidikan, pekerjaan, status perkawinan, status hidup/pindah; impor dari Excel (module-import-export) |
| Layanan surat | jenis surat dengan templat (placeholder data penduduk & isian tambahan), pengajuan online oleh warga (verifikasi NIK + tanggal lahir), alur diajukan → diproses → selesai/ditolak, nomor surat otomatis, PDF berkop + tanda tangan kepala desa + kode QR verifikasi, cek keaslian surat publik, pembuatan surat langsung di kantor |
| Pengaduan | form publik (nama, kontak, kategori, isi, foto), kode tiket untuk cek status, balasan petugas, tampil publik opsional (identitas disamarkan), notifikasi petugas |
| Frontend | beranda, profil, pemerintahan, kabar/pengumuman/agenda, potensi, UMKM, galeri, transparansi, statistik, layanan (ajukan & cek surat, pengaduan), halaman statis, kontak |
| SEO | meta/OG per halaman, JSON-LD `GovernmentOrganization` + `NewsArticle`, sitemap, RSS kabar desa |
| Frontend theme | 3 theme bawaan (`asri`, `modern`, `minimal`) di `themes/theme-webdesa/`; kontrak data di README theme |
| Installer | identitas desa, kepala desa, pilihan theme, data demo |

Di luar MVP: kependudukan lengkap (mutasi lahir/mati/pindah/datang, riwayat KK), akun warga, bantuan sosial,
keuangan desa (SISKEUDES), peta GIS interaktif, integrasi Dapodik/Prodeskel/SIAK, tanda tangan elektronik
tersertifikasi (BSrE), antrean layanan, SMS/WhatsApp gateway, multi-desa.

## 2. Struktur kode

Sama dengan app lain: kode domain di dalam app (`app/Desa/...`, namespace `App\Desa\...`), per area
`Profil`, `Pemerintahan`, `Kabar`, `Potensi`, `Galeri`, `Transparansi`, `Penduduk`, `Statistik`, `Surat`,
`Pengaduan`, `Halaman`, `Situs`, `Install`, `Support`.

- Tabel: prefix `desa_` (mis. `desa_penduduk`, `desa_surat`, `desa_pengaduan`, `desa_apbdes`).
- Permission: `desa.{resource}.{action}`, mis. `desa.surat.proses`, `desa.penduduk.view`.
- Route admin `/admin/desa/*` (nama `dk.desa.admin.*`); frontend lewat theme (§12).
- Bahasa: `app/Desa/lang/{id,en,ar}/desa.php`, kunci sama persis di ketiga bahasa.

## 3. Peran

| Role | Ringkas |
|---|---|
| `super-admin`, `admin` | dari core |
| `kepala-desa` | melihat semua, menyetujui & menandatangani surat, laporan; tidak wajib mengelola konten |
| `sekretaris` | semua fitur desa (konten, pemerintahan, transparansi, penduduk, surat, pengaduan, pengaturan desa) |
| `operator` | konten situs (kabar, pengumuman, agenda, potensi, UMKM, galeri, dokumen), profil & pemerintahan |
| `pelayanan` | penduduk (lihat/ubah), surat (proses), pengaduan (tanggapi) |
| `penulis` | kabar desa milik sendiri (draf; terbit bila diizinkan setting) |

Data penduduk hanya bisa dilihat pemegang `desa.penduduk.view`; ekspor penduduk dengan izin terpisah
(`desa.penduduk.export`) dan dicatat audit.

## 4. Profil & pemerintahan

- Profil: satu set data (settings card "Profil desa") + halaman sejarah, visi-misi, geografis (isi Tiptap).
- Wilayah: dusun → RW → RT (nama, ketua); dipakai alamat penduduk dan statistik per dusun.
- Perangkat desa: nama, jabatan, foto, NIP/NIPD, pendidikan, mulai/selesai menjabat, urutan, aktif; satu
  ditandai **kepala desa** (dipakai di tanda tangan surat).
- Lembaga: nama, singkatan, deskripsi, logo, pengurus (nama, jabatan, foto).

## 5. Kabar, pengumuman, agenda

- Artikel: judul, slug (unik; slug lama dialihkan 301), ringkasan, isi (HTML tersanitasi core), gambar utama +
  keterangan, kategori (satu tingkat), status `draf`/`terbit` (+ `diterbitkan_at` masa depan = terjadwal), penulis.
- Pengumuman: judul, isi, mulai/selesai tayang, disematkan (tampil di beranda/ticker), lampiran opsional.
- Agenda: judul, deskripsi, mulai/selesai (tanggal-waktu), lokasi, penyelenggara; agenda lewat tetap tampil di arsip.

## 6. Potensi & UMKM

- Potensi: judul, slug, kategori (wisata, pertanian, peternakan, perikanan, kerajinan, lainnya — bisa ditambah),
  ringkasan, isi, galeri foto, lokasi (teks + tautan peta), aktif.
- UMKM: nama usaha, pemilik, kategori, deskripsi, foto, nomor WhatsApp, alamat, produk (nama, harga, foto);
  tampil di katalog publik, tombol "Pesan via WhatsApp" — tanpa keranjang/pembayaran.

## 7. Galeri

- Album: judul, deskripsi, sampul, foto (module-media, urutkan, keterangan), tanggal kegiatan.
- Video: judul, URL YouTube/Vimeo (embed aman, sama seperti app-berita).

## 8. Transparansi

- APBDes per tahun anggaran: baris `pendapatan`/`belanja`/`pembiayaan` dengan kelompok/bidang, uraian, anggaran,
  realisasi; status `rancangan`/`ditetapkan`/`perubahan`; impor dari Excel.
- Publik: ringkasan (total pendapatan, belanja, surplus/defisit, % realisasi), grafik per bidang (Chart.js), tabel
  rinci, pilih tahun.
- Dokumen publik: judul, kategori (Perdes, Perkades, RPJMDes, RKPDes, APBDes, LPPD, SK, lainnya), tahun, nomor,
  berkas PDF, tanggal terbit; unduhan dihitung.

## 9. Penduduk

- Kolom §1. NIK disimpan **terenkripsi** (cast `encrypted`) + kolom hash HMAC untuk pencarian & keunikan;
  tampil tersamar (`3201********0001`) kecuali saat dibuka pemegang izin.
- Impor Excel/CSV (validasi NIK 16 digit, KK 16 digit, tanggal lahir), ekspor dengan izin khusus.
- Status: `hidup`, `meninggal`, `pindah` (tanpa riwayat mutasi di MVP); hanya `hidup` yang dihitung di statistik
  dan bisa mengajukan surat.
- Pencarian dan filter (dusun, RT, jenis kelamin, umur); halaman detail dengan riwayat surat.

## 10. Layanan surat

- Jenis surat: nama, kode (untuk nomor), templat isi (Tiptap) dengan placeholder `{nama}`, `{nik}`, `{ttl}`,
  `{alamat}`, `{pekerjaan}`, … dan isian tambahan per jenis (mis. keperluan, nama usaha), syarat (teks),
  bisa diajukan online (ya/tidak), perlu persetujuan kepala desa (ya/tidak), aktif.
  Bawaan: Surat Keterangan Domisili, Keterangan Usaha, Keterangan Tidak Mampu, Pengantar SKCK,
  Keterangan Kelahiran, Keterangan Kematian, Pengantar Nikah (N1), Keterangan Umum.
- Pengajuan online: warga memasukkan NIK + tanggal lahir (dicocokkan dengan data penduduk hidup), memilih jenis,
  mengisi isian & lampiran; honeypot + batas laju; mendapat kode pelacakan. Tidak ada data pribadi yang
  ditampilkan sebelum NIK & tanggal lahir cocok.
- Alur: `diajukan` → `diproses` (petugas cek, bisa ubah isian) → [`menunggu_ttd` bila perlu persetujuan] →
  `selesai` (nomor diberikan, PDF dibuat) / `ditolak` (alasan). Cek status publik via kode (tanpa data pribadi
  selain nama jenis surat & status).
- Nomor surat: format di setting, mis. `{kode}/{urut}/{bulan_romawi}/{tahun}`, urut per tahun per jenis atau global.
- PDF: kop desa (logo, nama, alamat), isi templat terisi, tanggal, jabatan + nama kepala desa (atau a.n./plh.),
  gambar tanda tangan & stempel opsional, kode QR ke `/surat/cek/{kode}` yang menampilkan keaslian (jenis, nomor,
  tanggal, nama tersamar). Surat selesai bisa diunduh warga lewat kode pelacakan + tanggal lahir.
- Surat langsung (warga datang ke kantor): petugas memilih penduduk & jenis → langsung `selesai`.
- Arsip surat keluar dengan filter & ekspor; audit core mencatat perubahan status.

## 11. Pengaduan

- Form publik: nama, kontak (telepon/email), kategori (infrastruktur, pelayanan, keamanan, sosial, lainnya),
  judul, isi, foto (maks. 3), tampilkan publik (ya/tidak); honeypot + batas laju; kode tiket.
- Status `baru` → `diproses` → `selesai`/`ditolak`; tanggapan petugas (tampil ke pelapor via kode tiket).
- Daftar publik (opsional per pengaduan dan setting): judul, isi, tanggapan, status — nama disamarkan, kontak tidak tampil.
- Notifikasi ringkasan ke petugas (`pelayanan`, `sekretaris`) untuk pengaduan & pengajuan surat baru.

## 12. Frontend & theme

- Paket `themes/theme-webdesa/` berisi `asri` (hijau, ramah, nuansa desa — banner foto besar, ikon layanan),
  `modern` (bersih, kartu, gradasi warna brand), `minimal` (ringan, teks dulu, cepat di ponsel murah).
  Presentation-only (spec 05).
- Halaman: beranda (sambutan kepala desa, pengumuman, kabar terbaru, agenda, statistik singkat, potensi, layanan
  cepat, galeri), profil (sejarah, visi-misi, geografis, wilayah), pemerintahan, lembaga, kabar (daftar/kategori/detail),
  pengumuman, agenda, potensi, UMKM, galeri, transparansi (APBDes, dokumen), statistik, layanan (ajukan surat, cek
  status, cek keaslian, pengaduan), halaman statis, kontak.
- Theme menerima data siap pakai (view model) — tidak query sendiri; kontrak di README theme.
- Footer atribusi dari core (tidak dihapus/dikaburkan).

## 13. Notifikasi

- Petugas: pengajuan surat baru, pengaduan baru (ringkasan, maks. sejam sekali); kepala desa: surat menunggu tanda tangan.
- Warga: tanpa akun — status dicek lewat kode; email opsional bila warga mengisi email (surat selesai/ditolak,
  pengaduan ditanggapi).
- Email (SMTP core) + notifikasi in-app core.

## 14. Settings → Desa

Profil desa (nama, jenis desa/kelurahan, kecamatan, kabupaten, provinsi, kode desa, kode pos, alamat kantor, telepon,
email, jam layanan, peta embed), sambutan kepala desa, layanan (pengajuan surat online aktif, format nomor surat,
urut nomor per jenis/global, tanda tangan & stempel), pengaduan (aktif, tampil publik), statistik (kategori yang tampil),
kabar (per halaman, penulis boleh terbitkan sendiri).

## 15. Installer & data demo

Langkah installer: identitas desa (nama, kecamatan, kabupaten, provinsi), kepala desa, pilihan theme, data demo
(wilayah 3 dusun, perangkat desa, lembaga, ± 15 kabar, pengumuman, agenda, potensi, UMKM, galeri, APBDes 2 tahun,
dokumen, ± 200 penduduk fiktif dengan NIK fiktif, beberapa surat & pengaduan) yang bisa dihapus (spec 07).

## 16. Keputusan default (perlu konfirmasi)

1. Cakupan: **situs profil + layanan** (surat online, pengaduan) dengan data penduduk minimal; kependudukan lengkap
   (mutasi, KK, bansos) di luar MVP.
2. Kode domain di app (`App\Desa`, tabel `desa_`, permission `desa.*`), bukan modul.
3. Statistik penduduk dihitung otomatis dari data penduduk (agregat saja di publik).
4. Warga tanpa akun: pengajuan surat diverifikasi NIK + tanggal lahir, dilacak dengan kode.
5. NIK terenkripsi + hash untuk pencarian; tampil tersamar.
6. Tanda tangan surat: gambar tanda tangan + kode QR verifikasi (bukan TTE tersertifikasi).
7. Peran: `kepala-desa`, `sekretaris`, `operator`, `pelayanan`, `penulis`.
8. Theme bawaan: `asri`, `modern`, `minimal`.
9. Konten satu bahasa (bahasa default situs); antarmuka id/en/ar.

## 17. Urutan pengerjaan

Setiap tahap 2–8 mencakup admin **dan** halaman publik fallback (`resources/views/frontend`) untuk area itu.

1. Skeleton `apps/app-webdesa` (salin pola app-berita: core, modul, CI matrix, split) + role & settings + beranda.
2. Profil desa, wilayah, perangkat & lembaga.
3. Kabar, pengumuman, agenda (+ RSS).
4. Potensi, UMKM, galeri.
5. Transparansi (APBDes + dokumen publik).
6. Penduduk (+ impor/ekspor) + statistik.
7. Layanan surat (jenis & templat, pengajuan online, alur, nomor, PDF + QR, cek keaslian).
8. Pengaduan.
9. Halaman statis & kontak + SEO (meta, JSON-LD, sitemap).
10. Laporan & dasbor desa.
11. Theme `asri`/`modern`/`minimal` + installer & data demo.
12. Rilis `app-webdesa-v1.0.0`.
