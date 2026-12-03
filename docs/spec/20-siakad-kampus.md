# 20 — Siakad Kampus (MVP)

Status: disepakati · 2026-12-02

App: `apps/app-siakad-kampus`. Memakai semua fitur core + modul Fase 2.
Integrasi Neo Feeder PDDikti ada di `module-feeder` (spec 21, menyusul).

---

## 1. Lingkup MVP

| Area | Isi |
|---|---|
| Master akademik | fakultas, prodi, tahun akademik & semester, kurikulum, mata kuliah, ruang |
| Orang | dosen, mahasiswa (biodata, status, angkatan, dosen wali) |
| Perkuliahan | kelas kuliah + dosen pengampu, jadwal (cek bentrok) |
| KRS | pengisian, batas SKS, prasyarat, kuota, persetujuan dosen wali, cetak |
| Presensi | per pertemuan, berita acara, rekap, syarat ikut UAS |
| Nilai | komponen & bobot, skala huruf, kunci nilai, KHS, transkrip, IPS/IPK |
| Keuangan | jenis & tarif tagihan, tagihan per semester, pembayaran manual + verifikasi, syarat KRS lunas |
| Portal | dasbor per peran (mahasiswa, dosen, kaprodi, BAAK, keuangan) |
| Installer | identitas perguruan tinggi, tahun akademik awal, data demo |
| Frontend | 3 theme bawaan (`classic`, `modern`, `minimal`): beranda profil kampus (angka, prodi, pengumuman terbaru), daftar + detail pengumuman publik (`/pengumuman`, dengan gambar & lampiran), halaman statis (`/halaman/{slug}`, dikelola di Situs → Halaman situs; draf "Profil" disiapkan), Kontak (`/kontak`, dari identitas + Kampus → Kontak situs); kontrak data di README theme; situs publik bisa dimatikan/dialihkan (spec 05) |

Di luar MVP (Fase berikutnya): PMB/pendaftaran online, wisuda & yudisium lengkap, kuesioner EDOM,
payment gateway (`module-payment`), e-learning, alumni/tracer study, cetak ijazah.

## 2. Struktur kode

Kode domain Siakad tinggal **di dalam app** (`app/Siakad/...`, namespace `App\Siakad\...`),
dipecah per area (`Akademik`, `Orang`, `Perkuliahan`, `Krs`, `Presensi`, `Nilai`, `Keuangan`), masing-masing
mendaftarkan permission, menu, settings dan widget lewat registry core (seperti modul).
Alasan: tidak dipakai app lain; `module-feeder` tetap paket terpisah dan hanya bergantung pada
kontrak (interface) yang disediakan app.

- Tabel: prefix `sia_` (mis. `sia_mahasiswa`), terpisah dari `dk_*` milik core.
- Permission: `siakad.{resource}.{action}`, mis. `siakad.nilai.update`, `siakad.krs.approve`.

## 3. Peran & cakupan data

| Role | Cakupan (scope) | Ringkas |
|---|---|---|
| `super-admin`, `admin` | semua | dari core |
| `baak` | semua / `fakultas` / `prodi` | master akademik, kelas, jadwal, periode KRS, buka kunci nilai, status mahasiswa |
| `kaprodi` | `prodi` | kurikulum, kelas & dosen pengampu prodinya, pantau KRS & nilai, setujui buka kunci nilai |
| `dosen` | `self` (kelas yang diampu, mahasiswa perwalian) | presensi, nilai, persetujuan KRS |
| `mahasiswa` | `self` | KRS, jadwal, presensi, KHS, transkrip, tagihan |
| `keuangan` | semua / `prodi` | tarif, tagihan, verifikasi pembayaran, dispensasi |

- Scope `fakultas` meluas ke `prodi` (hierarki, spec 03).
- Akun user dosen/mahasiswa dibuat otomatis saat data dibuat/diimpor (username = NIDN/NIP atau NIM),
  password awal acak dikirim ke email / dicetak; wajib ganti saat login pertama.
- Satu orang bisa punya beberapa role (mis. dosen + kaprodi).

## 4. Master akademik

**Perguruan tinggi** (Settings → Kampus): kode PT PDDikti, nama, singkatan, alamat, rektor, logo (dari Branding).

**Fakultas**: kode, nama (id/en), dekan.

**Prodi**: kode prodi PDDikti, nama (id/en), fakultas, jenjang (D3, D4, S1, S2, S3, Profesi),
akreditasi + tanggal, kaprodi, gelar lulusan, SKS minimal lulus, skala nilai (§9).

**Tahun akademik & semester**
- Kode format PDDikti: `20251` = 2025/2026 Ganjil, `20252` = Genap, `20253` = Pendek.
- Tepat satu semester **aktif**; tanggal mulai/selesai, tanggal UTS/UAS, periode KRS & revisi (§7).

**Kurikulum** per prodi: nama (mis. "Kurikulum 2024"), tahun mulai, aktif; isi = daftar mata kuliah +
semester paket + wajib/pilihan.

**Mata kuliah**: kode, nama (id/en), prodi, SKS (tatap muka, praktikum, praktik lapangan, simulasi → total),
jenis (wajib / pilihan / tugas akhir), prasyarat (MK lain + nilai minimal), deskripsi.

**Ruang**: kode, nama, gedung, kapasitas.

## 5. Dosen & mahasiswa

**Dosen**: NIDN / NIDK / NUPTK, NIP (opsional), nama + gelar depan/belakang, prodi homebase,
jabatan fungsional, status (aktif, tugas belajar, cuti, keluar, pensiun), kontak, foto (media).

**Mahasiswa**
- NIM, nama, prodi, angkatan (tahun + semester masuk), kelas program (reguler / karyawan / …),
  jalur masuk, status masuk (baru / pindahan), dosen wali.
- Biodata (kebutuhan Feeder): NIK, NISN, tempat & tanggal lahir, jenis kelamin, agama, kewarganegaraan,
  alamat + wilayah, telepon, email, nama & NIK ibu kandung (wajib Feeder), ayah, wali.
- Status: aktif, cuti, non-aktif, lulus, mengundurkan diri, dikeluarkan (DO), wafat. Riwayat status disimpan.
- Status per semester (Aktivitas Kuliah Mahasiswa): status, IPS, IPK, SKS semester, SKS total — dihitung otomatis
  saat nilai dikunci, bisa dikoreksi BAAK.
- Format NIM: input bebas (unik) dengan validasi pola opsional di settings.

Impor dosen & mahasiswa memakai `module-import-export` (template Excel/CSV, tombol Impor di halaman Mahasiswa/Dosen): kunci NIM / NIDN-NIDK-NUPTK-NIP, prodi lewat kode atau nama dalam cakupan, akun login dibuat otomatis (kata sandi dari berkas atau acak, wajib diganti). Mode tambah + perbarui hanya bagi yang punya izin ubah.
Untuk migrasi dari sistem lama juga ada impor **mata kuliah** (kunci prodi + kode; cukup kolom SKS total), **kelas** (kunci semester + kode MK + nama kelas; dosen pengampu dan jadwal `Senin 07:30-09:10 R101; Rabu …` dalam satu baris, bentrok ruang/dosen ditolak, saat memperbarui hanya menambah), dan **nilai lama** (NIM + semester + kode MK + huruf/angka; hanya semester sebelum semester aktif; dibuatkan KRS disetujui dan kelas bernilai terkunci agar masuk KHS/transkrip/IPK). Tombolnya di halaman Mata kuliah dan Kelas. Izin impor BAAK di instalasi lama ditambahkan lewat migrasi.

## 6. Kelas kuliah & jadwal

- Kelas kuliah = mata kuliah × semester × nama kelas (A, B, …); prodi; kuota; dosen pengampu
  (bisa lebih dari satu, dengan rencana jumlah pertemuan masing-masing); bahasa pengantar.
- Jadwal: hari, jam mulai–selesai, ruang (satu kelas bisa beberapa slot).
- Cek bentrok saat menyimpan: ruang sama di jam yang sama, dosen sama di jam yang sama.
- Salin kelas & jadwal dari semester yang sama tahun lalu (tombol).
- Tampilan jadwal: tabel + kalender mingguan; cetak PDF per prodi / dosen / mahasiswa.

## 7. KRS

**Periode** (per semester): KRS (buka–tutup), revisi / batal-tambah (buka–tutup). Di luar periode hanya BAAK
yang bisa mengubah.

**Aturan**
- Batas SKS dari IPS semester sebelumnya (tabel bisa diatur di Settings → Akademik). Bawaan:

  | IPS | Maks SKS |
  |---|---|
  | ≥ 3,00 | 24 |
  | 2,50 – 2,99 | 21 |
  | 2,00 – 2,49 | 18 |
  | < 2,00 | 15 |

  Semester 1 (dan mahasiswa tanpa IPS): paket semester dari kurikulum.
- Prasyarat terpenuhi (sudah lulus MK prasyarat dengan nilai minimal).
- Kuota kelas belum penuh; tidak bentrok jadwal; tidak mengambil MK yang sama dua kali di satu semester.
- Mengulang MK yang sudah lulus diizinkan (perbaikan nilai).
- Syarat keuangan (opsional, Settings → Akademik): tagihan semester lunas atau ada dispensasi (§10).
- Status mahasiswa harus aktif (cuti → tidak bisa KRS).

**Alur**: draf → diajukan → **disetujui** / dikembalikan (dengan catatan) oleh dosen wali.
Mahasiswa bisa menarik pengajuan selama belum disetujui. Notifikasi in-app + email di tiap langkah.
Dosen wali melihat ringkasan (IPK, SKS, riwayat) sebelum menyetujui; setujui massal tersedia.

Cetak **KRS** (PDF, kop surat) setelah disetujui.

## 8. Presensi

- Pertemuan per kelas: bawaan 16 (14 kuliah + UTS + UAS), bisa diatur per prodi.
- Dosen membuka pertemuan: tanggal, topik/materi (berita acara), lalu isi status tiap mahasiswa:
  hadir / izin / sakit / alpa (bawaan semua hadir, ubah yang tidak).
- Presensi mandiri mahasiswa (kode/QR yang dibuka dosen): setelah MVP.
- Rekap per mahasiswa & per kelas; persentase kehadiran.
- Syarat ikut UAS: kehadiran minimal (bawaan 75%, Settings → Akademik); daftar yang tidak memenuhi tampil di kelas.

## 9. Nilai

**Komponen & bobot** per kelas: bawaan dari prodi (mis. kehadiran 10%, tugas 20%, UTS 30%, UAS 40%), dosen
boleh mengubah sebelum nilai diisi; total wajib 100%.

**Skala** (per prodi, bawaan):

| Huruf | Nilai akhir ≥ | Bobot |
|---|---|---|
| A | 85 | 4,00 |
| A- | 80 | 3,70 |
| B+ | 75 | 3,30 |
| B | 70 | 3,00 |
| B- | 65 | 2,70 |
| C+ | 60 | 2,30 |
| C | 55 | 2,00 |
| D | 40 | 1,00 |
| E | 0 | 0,00 |

Nilai lulus minimal (bawaan C) per prodi.

**Alur**: dosen mengisi komponen (atau impor Excel dari template kelas) → nilai akhir & huruf dihitung →
**Kunci & kirim**. Setelah dikunci dosen tidak bisa mengubah; buka kunci oleh BAAK (opsional persetujuan kaprodi),
dengan alasan. Semua perubahan nilai tercatat di audit log (sebelum/sesudah).
Batas waktu input nilai per semester (pengingat ke dosen yang belum mengunci).

**Rekap**
- IPS = Σ(bobot × SKS) / Σ SKS semester itu.
- IPK = atas semua MK yang pernah diambil, MK diulang memakai nilai **terbaik**.
- **KHS** per semester dan **transkrip** (sementara / akhir) — tampil di portal, cetak PDF dengan kop surat,
  tanda tangan (nama pejabat dari settings) dan kode verifikasi (QR ke halaman cek keaslian publik).

## 10. Keuangan

- **Jenis tagihan**: UKT/SPP (per semester), daftar ulang, praktikum, lain-lain.
- **Tarif**: per prodi + angkatan (+ kelompok UKT, mis. I–VIII); mahasiswa bisa diberi kelompok UKT
  atau potongan/beasiswa (nominal atau %).
- **Buat tagihan** massal per semester (pratinjau jumlah & total sebelum dibuat); tagihan manual per mahasiswa.
- Tagihan: nomor, mahasiswa, semester, item, total, jatuh tempo, status (belum bayar / sebagian / lunas / batal).
- **Pembayaran MVP**: mahasiswa unggah bukti transfer (rekening tujuan di settings) → keuangan verifikasi
  (terima / tolak + alasan). Keuangan juga bisa mencatat pembayaran tunai/langsung. Cicilan diizinkan.
  Payment gateway menyusul lewat `module-payment`.
- **Dispensasi**: izin KRS walau belum lunas, per mahasiswa per semester, dengan alasan dan batas tanggal.
- Kuitansi PDF; laporan penerimaan per periode/prodi; ekspor Excel.

## 11. Portal & dasbor

| Peran | Dasbor |
|---|---|
| Mahasiswa | status semester, KRS (tombol isi/lihat), jadwal hari ini, IPK & SKS, tagihan belum lunas, pengumuman |
| Dosen | kelas hari ini, presensi belum diisi, nilai belum dikunci, KRS perwalian menunggu |
| Kaprodi | statistik mahasiswa aktif/cuti per angkatan, progres KRS & nilai prodi |
| BAAK | progres KRS & nilai semua prodi, mahasiswa per status, periode berjalan |
| Keuangan | tagihan vs terbayar semester ini, pembayaran menunggu verifikasi |

Pengumuman: dibuat BAAK/kaprodi, target (semua / prodi / angkatan / peran; filter yang diisi harus cocok semua), tampil di dasbor + halaman Pengumuman + notifikasi saat waktu terbit tiba (terjadwal lewat `siakad:pengumuman-kirim`, tiap 5 menit). Kaprodi wajib memilih prodinya. Opsi "tampil di situs publik" untuk theme frontend.

Semua halaman memakai UI kit core (tabel, filter, drawer kanan, ekspor), responsif untuk ponsel
(mahasiswa banyak memakai ponsel).

## 12. Settings → Akademik

Semester aktif; tabel batas SKS; syarat KRS lunas (on/off); persetujuan dosen wali wajib (on/off);
kehadiran minimal UAS; jumlah pertemuan bawaan; bobot komponen nilai bawaan; aturan MK diulang;
penandatangan KHS/transkrip (jabatan + nama); pola NIM.

## 13. Installer & data demo

Langkah tambahan app (setelah langkah core):
1. Identitas perguruan tinggi (kode PT, nama, singkatan).
2. Tahun akademik & semester awal.
3. Data demo (opsional): 2 fakultas, 4 prodi, kurikulum, 40 MK, 10 dosen, 200 mahasiswa, kelas + jadwal,
   KRS, nilai semester lalu, tagihan — dengan akun demo per peran.

## 14. Feeder (ringkas, detail di spec 21)

`module-feeder`: koneksi ke Neo Feeder (URL, user, password terenkripsi), tarik data referensi
(wilayah, agama, jenjang, dll), kirim data: mahasiswa, dosen pengajar, kelas kuliah, peserta kelas (KRS),
nilai, aktivitas kuliah mahasiswa, mahasiswa lulus/keluar. Status sinkron per record + log galat.
App menyiapkan kolom yang dibutuhkan Feeder sejak awal (ID Feeder per record).

## 15. Keputusan (disepakati 2026-12-02)

1. Kode domain di dalam app (`App\Siakad\...`), bukan paket terpisah.
2. Akun dosen/mahasiswa dibuat otomatis, username = NIDN/NIM, wajib ganti password saat login pertama.
3. NIM input bebas (unik) + validasi pola opsional di settings.
4. MK yang sudah lulus boleh diulang; IPK memakai nilai terbaik.
5. Presensi mandiri (QR) setelah MVP.
6. Tarif UKT per prodi + angkatan + kelompok UKT, plus potongan/beasiswa.
7. Skala nilai bawaan A, A-, B+, B, B-, C+, C, D, E (bisa diubah per prodi).
