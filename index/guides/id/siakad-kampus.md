# Panduan pengguna Siakad Kampus

Panduan ini untuk orang yang **memakai** Siakad Kampus sehari-hari: operator BAAK, kepala program studi
(kaprodi), dosen, mahasiswa, dan staf keuangan. Hal yang berlaku di semua app (masuk, 2FA, profil,
pengguna, peran & izin, pengaturan umum, theme, media, backup, update, kesehatan sistem) dibahas di
[Panduan umum admin](00-general-admin.md) dan tidak diulang di sini.

![Dasbor akademik](https://raw.githubusercontent.com/digitalku-apps/app-siakad-kampus/main/docs/screenshots/admin-dasbor.png)

## Daftar isi

1. [Pengantar](#1-pengantar)
2. [Peran bawaan](#2-peran-bawaan)
3. [Memulai](#3-memulai)
4. [Panduan per menu](#4-panduan-per-menu)
5. [Alur kerja utama](#5-alur-kerja-utama)
6. [Portal mahasiswa dan dosen](#6-portal-mahasiswa-dan-dosen)
7. [Situs publik](#7-situs-publik)
8. [Pengaturan khusus Siakad](#8-pengaturan-khusus-siakad)
9. [Notifikasi](#9-notifikasi)
10. [FAQ dan masalah umum](#10-faq-dan-masalah-umum)

---

## 1. Pengantar

Siakad Kampus adalah sistem informasi akademik untuk perguruan tinggi. Isinya:

- **Data master**: fakultas, program studi, semester, kurikulum, mata kuliah, ruang.
- **Orang**: dosen dan mahasiswa. Akun login dibuat otomatis (username NIM untuk mahasiswa,
  NIDN/NIDK/NUPTK/NIP untuk dosen).
- **Perkuliahan**: kelas kuliah, dosen pengampu, jadwal mingguan.
- **KRS** dengan persetujuan dosen wali, **presensi**, **nilai**, **KHS** dan **transkrip**.
- **Keuangan**: tarif, tagihan (massal/manual), unggah bukti transfer, verifikasi, kuitansi, dispensasi,
  laporan penerimaan, dan pembayaran online (bila modul pembayaran diaktifkan).
- **Fitur lanjutan**: kuesioner dosen (EDOM), penerimaan mahasiswa baru (PMB), wisuda & yudisium dengan
  cetak ijazah, alumni & tracer study, presensi mandiri (kode/QR).
- **Pelaporan Neo Feeder PDDikti** (lewat modul Neo Feeder).
- **Situs publik** kampus: beranda, pengumuman, halaman profil, kontak, formulir PMB.

Setiap orang hanya melihat menu dan data yang menjadi haknya. Mahasiswa hanya melihat datanya sendiri,
kaprodi hanya prodinya, dan seterusnya.

## 2. Peran bawaan

Siakad Kampus menambahkan lima peran: **BAAK**, **Kaprodi**, **Dosen**, **Mahasiswa**, **Keuangan**.
Peran **Super Admin** dan **Admin** berasal dari core.

| Peran | Bisa melakukan | Cakupan data |
|---|---|---|
| Super Admin | Semua fitur. | Semua |
| Admin | Semua fitur Siakad, kecuali halaman pribadi mahasiswa/dosen (KRS saya, Perwalian, dan sejenisnya). | Semua |
| BAAK | Semua data akademik: data master, dosen, mahasiswa, kelas & jadwal, KRS (boleh mengubah kapan saja), presensi, nilai (termasuk membuka kunci nilai), pengumuman, halaman situs, EDOM, PMB, wisuda, alumni. Juga Neo Feeder, impor data, dan presensi mandiri. Keuangan **hanya dilihat**. | Fakultas dan/atau prodi |
| Kaprodi | Melihat hampir semua data Siakad di prodinya (kecuali Ruang). Mengubah data prodi, mengelola mata kuliah, kurikulum, kelas & jadwal, mengubah data/status mahasiswa, mengelola pengumuman. Tidak bisa mengubah KRS, nilai, dosen, atau keuangan. | Prodi |
| Dosen | Kelas saya (presensi dan nilai kelas yang diampu), Perwalian (setujui/kembalikan KRS mahasiswa wali), hasil kuesioner dirinya, membuka presensi mandiri. | Data milik sendiri |
| Mahasiswa | KRS saya, Presensi saya, presensi mandiri, KHS, Transkrip, Tagihan saya, Kuesioner dosen, Wisuda, Tracer study (setelah lulus). | Data milik sendiri |
| Keuangan | Melihat prodi, semester, dan mahasiswa. Mengelola tarif, tagihan (buat, ubah, hapus, verifikasi pembayaran), dispensasi KRS, dan melihat Transaksi pembayaran online. | Fakultas dan/atau prodi |

**Cakupan data** diatur saat memberi peran ke pengguna (menu Pengguna, isian *Cakupan*). Kosongkan
cakupan agar tidak dibatasi. Contoh: kaprodi Informatika diberi cakupan prodi "S1 Informatika", maka
ia hanya melihat mahasiswa, kelas, KRS, dan nilai prodi itu. Cara mengatur pengguna dan peran ada di
[Panduan umum admin](00-general-admin.md) bagian *Pengguna* dan *Peran & izin*.

Peran **Dosen** dan **Mahasiswa** tidak perlu diberikan manual. Peran itu diberikan otomatis (dengan
cakupan "Data milik sendiri") saat data dosen/mahasiswa dibuat.

> Menu pribadi (kelompok **Akademik saya** dan **Mengajar**) hanya muncul untuk akun yang **terhubung**
> ke data mahasiswa atau dosen. Akun Super Admin biasa tidak melihatnya.

## 3. Memulai

### Saat instalasi

Penginstal Siakad punya langkah tambahan **Tahun akademik**: isi *Kode PT (PDDikti)*, *Nama perguruan
tinggi*, *Singkatan*, *Tahun akademik* (tahun awal, mis. 2026 untuk 2026/2027), dan *Semester*
(Ganjil/Genap). Semester ini langsung dibuat dan dijadikan **semester aktif**. Bila memilih data demo,
akun demo dihubungkan ke data contoh (dosen demo, mahasiswa demo, prodi demo). Lihat juga bagian
*Data demo* di [Panduan umum admin](00-general-admin.md).

### Urutan menyiapkan setelah instalasi

Banyak data saling bergantung, jadi isi dengan urutan berikut:

1. **Pengaturan → Kampus** dan **Pengaturan → Akademik** (lihat [bagian 8](#8-pengaturan-khusus-siakad)):
   identitas PT, batas SKS, skala nilai, komponen nilai, rekening transfer.
2. **Data master → Fakultas**.
3. **Data master → Program studi** (wajib memilih fakultas).
4. **Data master → Semester**: lengkapi tanggal semester aktif, terutama *KRS dibuka/ditutup* dan
   *Revisi KRS dibuka/ditutup*. Tanpa tanggal KRS, mahasiswa tidak bisa mengisi KRS.
5. **Data master → Ruang**.
6. **Data master → Mata kuliah** (per prodi, lengkap dengan SKS dan prasyarat).
7. **Data master → Kurikulum**, lalu **Atur mata kuliah** per semester.
8. **Akademik → Dosen** (atau impor dari Excel).
9. **Akademik → Mahasiswa** (atau impor): isi prodi, kurikulum, dan dosen wali.
10. **Keuangan → Tarif** (bila memakai fitur keuangan).
11. **Akademik → Kelas kuliah**: buat kelas, lalu tambahkan dosen pengampu dan jadwal.
12. Buat akun staf (BAAK, kaprodi, keuangan) di menu Pengguna dan atur cakupannya.

### Dasbor per peran

Dasbor menampilkan widget sesuai peran dan data yang terhubung ke akun:

| Pengguna | Isi dasbor |
|---|---|
| Staf dengan akses kelas (BAAK, kaprodi, admin) | Semester aktif; kartu *Mahasiswa aktif*, *Dosen aktif*, *Kelas semester ini*, *KRS menunggu persetujuan*; progres *KRS disetujui* dan *Nilai dikunci*; tabel *Mahasiswa per angkatan* dan *Mahasiswa per status*. |
| Staf dengan akses tagihan (keuangan, BAAK, kaprodi, admin) | Widget *Keuangan*: *Tagihan belum lunas*, *Sisa tagihan*, *Bukti bayar menunggu*, dan *Terbayar semester ini*. |
| Dosen | *Kelas yang saya ampu*, *KRS perwalian menunggu*, peringatan kelas yang nilainya belum dikunci dan pertemuan yang belum diisi presensinya, serta *Jadwal hari ini*. |
| Mahasiswa | NIM, prodi, semester; *KRS semester ini*, *IPK*, *SKS lulus*, *Sisa tagihan* (atau *Lunas*), *Jadwal hari ini*. |
| Semua pengguna | Widget *Pengumuman* dengan tautan *Lihat semua*. |

**Tips:** setiap halaman punya tombol **Bantuan** (ikon tanda tanya di bilah atas) yang menyorot bagian
penting halaman beserta penjelasannya.

## 4. Panduan per menu

Menu Siakad dikelompokkan sebagai berikut (yang tampil tergantung peran):

| Kelompok | Menu |
|---|---|
| Akademik saya | KRS saya, Presensi saya, Presensi mandiri, KHS, Transkrip, Tagihan saya, Kuesioner dosen, Wisuda, Tracer study |
| Mengajar | Kelas saya, Perwalian, Hasil kuesioner |
| Akademik | Mahasiswa, PMB, Dosen, Kelas kuliah, Jadwal, KRS mahasiswa, Pengumuman, Rekap EDOM, Wisuda & yudisium, Alumni & tracer study |
| Data master | Fakultas, Program studi, Semester, Kurikulum, Mata kuliah, Ruang, Pertanyaan EDOM, Gelombang PMB, Periode wisuda |
| Keuangan | Tagihan, Verifikasi pembayaran, Laporan penerimaan, Tarif, Dispensasi KRS |
| Pelaporan | Neo Feeder |
| Situs | Halaman situs |

Semua tabel memakai pola yang sama: kotak cari, filter, tombol **Ekspor**, dan menu aksi per baris
(**Ubah data**, **Hapus**, dan aksi khusus). Tambah/ubah data dibuka di panel kanan (drawer).

### 4.1 Data master

#### Fakultas
Isi *Kode*, *Singkatan*, *Nama fakultas*, dan *Aktif*. Tombol **Tambah fakultas**.
Fakultas yang masih punya program studi tidak bisa dihapus.

#### Program studi
Tombol **Tambah prodi**. Isian penting:

- *Kode prodi* (kode PDDikti, harus unik), *Fakultas*, *Jenjang* (D3, D4, S1, S2, S3, Profesi),
  *Gelar lulusan*, *Nama prodi*.
- *Akreditasi* dan *Akreditasi berlaku s.d.*
- *SKS minimal lulus* (bawaan 144): dipakai sebagai syarat wisuda.
- *Nilai lulus minimal* (bawaan C).
- *Skala nilai prodi* (opsional): kosongkan untuk memakai skala di Pengaturan → Akademik → Nilai.
  Formatnya per baris `huruf=nilai minimal=bobot`, mis. `A=85=4.00`.

Prodi yang masih punya mata kuliah, kurikulum, dosen, atau mahasiswa tidak bisa dihapus.

#### Semester
Tombol **Tambah semester**. Isi *Tahun akademik (awal)* dan *Jenis* (Ganjil, Genap, Pendek). Kode semester
dibentuk otomatis dari tahun + jenis (mis. `20261` = 2026/2027 Ganjil) dan tidak boleh kembar.

Bagian **Jadwal akademik**: *KRS dibuka*, *KRS ditutup*, *Revisi KRS dibuka*, *Revisi KRS ditutup*,
*UTS mulai*, *UAS mulai*, *Batas input nilai*. Tanggal "ditutup" tidak boleh sebelum tanggal "dibuka".

- Selalu ada **tepat satu semester aktif**. Pakai aksi baris **Jadikan aktif** untuk berpindah semester;
  semester aktif sebelumnya otomatis nonaktif.
- Semester aktif tidak bisa dihapus. Semester yang dipakai sebagai semester masuk mahasiswa atau oleh
  kelas kuliah juga tidak bisa dihapus.

> Saat ini hanya tanggal KRS dan revisi KRS yang memengaruhi sistem. *UTS mulai*, *UAS mulai*, dan
> *Batas input nilai* disimpan sebagai catatan jadwal, belum membatasi apa pun.

#### Ruang
Isi *Kode* (unik), *Kapasitas* (bawaan 40), *Nama ruang*, *Gedung*, *Aktif*. Ruang yang masih dipakai di
jadwal tidak bisa dihapus.

#### Mata kuliah
Tombol **Tambah mata kuliah**. Isian:

- *Program studi*, *Kode* (unik di prodi itu; prodi lain boleh memakai kode yang sama), *Nama mata kuliah*,
  *Jenis* (Wajib, Pilihan, Tugas akhir).
- SKS dirinci: *Tatap muka*, *Praktikum*, *Praktik lapangan*, *Simulasi* (masing-masing 0–24).
  Total SKS minimal 1.
- *Prasyarat*: mata kuliah prodi yang sama yang harus lulus lebih dulu, dan *Nilai minimal prasyarat*
  (bawaan C).
- *Deskripsi*, *Aktif*.

Mata kuliah yang sudah ada di kurikulum atau sudah dibuka sebagai kelas tidak bisa dihapus. Data mata
kuliah bisa diimpor dari Excel/CSV (tombol **Impor**, lihat [4.9](#49-impor-data-dari-excelcsv)).

#### Kurikulum
Tombol **Tambah kurikulum**: pilih *Program studi*, isi *Nama kurikulum*, *Tahun mulai*, *Aktif*.
Lalu buka aksi **Atur mata kuliah**:

1. Di kartu **Tambah mata kuliah ke kurikulum**, pilih semester (Semester 1, 2, dst.), tandai Wajib/Pilihan,
   centang satu atau beberapa mata kuliah, klik **Tambahkan**.
2. Mata kuliah tampil per semester. Pindahkan semesternya atau klik **Keluarkan dari kurikulum**.
3. Kartu ringkasan menampilkan jumlah mata kuliah, *Total SKS*, dan *SKS wajib*.

Paket semester di kurikulum dipakai sebagai batas SKS mahasiswa yang belum punya IPS (lihat [KRS](#krs)).
Kurikulum yang masih dipakai mahasiswa tidak bisa dihapus.

### 4.2 Dosen dan mahasiswa

#### Dosen
Tombol **Tambah dosen**. Isi *Nama*, *Gelar depan*, *Gelar belakang*, minimal satu dari **NIDN, NIDK,
NUPTK, atau NIP** (yang pertama terisi menjadi username), *Homebase* (prodi), *Jabatan fungsional*,
*Jenis kelamin*, *Telepon*, email, dan status (*Aktif*, *Tugas belajar*, *Cuti*, *Keluar*, *Pensiun*).

- Saat disimpan, akun login dibuat otomatis dan muncul jendela **Akun login** berisi *Kata sandi
  sementara*. Kata sandi ini **hanya ditampilkan sekali**; klik **Salin**, bagikan ke dosen, lalu
  **Selesai**. Dosen wajib mengganti kata sandi saat login pertama.
- Dosen berstatus *Keluar* atau *Pensiun* tidak bisa login.
- Aksi baris **Reset kata sandi** membuat kata sandi sementara baru.
- Kolom *Mhs. wali* menunjukkan jumlah mahasiswa perwalian.
- Dosen yang masih menjadi dosen wali atau pengampu kelas tidak bisa dihapus.

#### Mahasiswa
Tombol **Tambah mahasiswa**. Formulir punya empat tab:

| Tab | Isian |
|---|---|
| Akademik | NIM (wajib, unik; harus cocok dengan *Pola NIM* bila diatur), Nama, Program studi, Kurikulum (hanya kurikulum prodi itu), Angkatan, Semester masuk, Kelas (Reguler/Karyawan), Status masuk (Peserta didik baru/Pindahan), Jalur masuk, Jalur masuk (Feeder), Dosen wali |
| Biodata | NIK (16 digit), NISN (10 digit), tempat & tanggal lahir, jenis kelamin, agama, kewarganegaraan (kode negara 2 huruf, bawaan ID), telepon, email, alamat, kelurahan/desa, Kecamatan (wilayah Feeder) |
| Kelulusan | Nomor SK yudisium, Tanggal SK yudisium, Nomor ijazah |
| Orang tua | Nama ibu kandung (wajib untuk pelaporan PDDikti), NIK ibu, nama ayah, nama wali |

Pilihan *Jalur masuk (Feeder)* dan *Kecamatan (wilayah Feeder)* baru terisi setelah data referensi ditarik
di halaman Neo Feeder.

Aksi pada tabel mahasiswa:

- **Ubah status**: pilih status baru (*Aktif*, *Cuti*, *Non-aktif*, *Lulus*, *Mengundurkan diri*,
  *Dikeluarkan*, *Wafat*), *Tanggal berlaku*, dan *Keterangan* (mis. nomor SK). Mahasiswa berstatus
  mengundurkan diri, dikeluarkan, atau wafat otomatis tidak bisa login.
- **Kelompok UKT & potongan** (untuk staf keuangan): *Kelompok UKT*, *Jenis potongan* (Nominal/Persen),
  *Nilai potongan*, *Keterangan potongan* (mis. "Beasiswa Prestasi").
- **Transkrip**: membuka transkrip mahasiswa.
- **Reset kata sandi**.
- Aksi massal **Buat kata sandi & unduh daftar akun**: centang beberapa mahasiswa, lalu unduh CSV berisi
  username dan kata sandi sementara. Berkas ini hanya bisa diunduh sekali; simpan dengan aman dan hapus
  setelah dibagikan. Mahasiswa yang statusnya tidak bisa login dilewati.

Mahasiswa yang sudah punya KRS tidak bisa dihapus; ubah statusnya saja.

### 4.3 Perkuliahan

#### Kelas kuliah
Tombol **Tambah kelas**: pilih *Semester* (bawaan semester aktif), *Program studi*, *Mata kuliah*, isi
*Kelas* (nama kelas, mis. A, B, Pagi; bawaan A), *Kuota* (kosong = tanpa batas), *Bahasa pengantar*.
Nama kelas tidak boleh kembar untuk mata kuliah dan semester yang sama.

Aksi baris:

- **Dosen & jadwal**: halaman detail kelas.
  - Kartu dosen: pilih dosen dan *Rencana pertemuan* (1–32), klik **Tambah**. **Lepas dosen** untuk
    melepasnya.
  - Kartu jadwal: pilih *Hari*, *Jam mulai*, *Jam selesai*, ruang (boleh *Tanpa ruang*), klik
    **Tambah jadwal**. Jam selesai harus setelah jam mulai.
  - Jadwal yang **bentrok** (ruang yang sama sedang dipakai kelas lain, dosen pengampu sedang mengajar di
    kelas lain, atau bertumpuk dengan jadwal kelas itu sendiri) **ditolak** dan daftar bentroknya
    ditampilkan di kartu *Jadwal bentrok*.
- **Presensi** dan **Nilai**: membuka halaman presensi/nilai kelas (lihat 4.4 dan 4.5).
- **Ubah data**, **Hapus** (kelas yang sudah diambil di KRS tidak bisa dihapus).

Tombol di atas tabel:

- **Salin dari tahun lalu**: menyalin kelas, dosen pengampu, dan jadwal dari semester yang **sama jenisnya
  tahun lalu** ke semester yang sedang dipilih di filter (atau semester aktif bila filter kosong). Kelas
  yang sudah ada dilewati.
- **Impor**: impor kelas beserta dosen dan jadwal dari Excel/CSV, dan (khusus pengguna dengan hak
  mengubah nilai) **Impor nilai lama…** untuk migrasi nilai dari sistem lama.

#### Jadwal
Tampilan jadwal mingguan per hari. Saring per *Semester*, *Program studi*, *Dosen*, atau *Ruang*. Klik nama
kelas untuk membuka detailnya. Tombol **Cetak** mencetak jadwal sesuai saringan.

![Jadwal kuliah](https://raw.githubusercontent.com/digitalku-apps/app-siakad-kampus/main/docs/screenshots/admin-jadwal.png)

#### KRS

Status KRS: **Belum mengisi**, **Draf**, **Diajukan**, **Disetujui**, **Dikembalikan**.

**Menu KRS mahasiswa** (staf) menampilkan semua KRS dalam cakupan, dengan filter *Semester*, *Program studi*,
dan *Status*, kolom SKS diambil/batas, dan aksi **Buka**.

![KRS mahasiswa](https://raw.githubusercontent.com/digitalku-apps/app-siakad-kampus/main/docs/screenshots/admin-krs.png)

**Aturan KRS** (diperiksa sistem setiap kali mengambil kelas atau mengajukan):

| Aturan | Pesan bila dilanggar |
|---|---|
| Hanya mahasiswa berstatus **Aktif** | "Hanya mahasiswa berstatus aktif yang bisa mengisi KRS." |
| Hanya kelas prodi sendiri di semester aktif | "Kelas ini tidak ditawarkan untuk Anda di semester ini." |
| Satu mata kuliah sekali per semester | "… sudah diambil di semester ini." |
| Kuota kelas belum penuh | "Kuota kelas … sudah penuh." |
| Total SKS tidak melebihi batas | "Jumlah SKS (…) melebihi batas … SKS." |
| Prasyarat sudah lulus dengan nilai minimal | "Prasyarat belum terpenuhi: …" |
| Jadwal tidak bentrok dengan kelas lain di KRS | "Jadwal bentrok dengan …" |
| (Opsional) UKT/SPP semester itu lunas, atau punya dispensasi yang berlaku | "KRS belum bisa diajukan: tagihan UKT/SPP semester ini belum lunas …" |

**Batas SKS** ditentukan saat KRS pertama kali dibuka mahasiswa:

1. Bila mahasiswa sudah punya IPS semester sebelumnya: dari tabel *Batas SKS menurut IPS*
   (bawaan: IPS ≥ 3,00 → 24 SKS; ≥ 2,50 → 21; ≥ 2,00 → 18; di bawahnya → 15).
2. Bila belum punya IPS: jumlah SKS paket kurikulum untuk semester ke-n mahasiswa itu.
3. Bila tidak punya kurikulum/paket: *Batas SKS tanpa IPS dan tanpa paket kurikulum* (bawaan 20).

**Periode**: mahasiswa hanya bisa mengubah KRS di antara tanggal *KRS dibuka–ditutup* atau *Revisi KRS
dibuka–ditutup*. Di luar itu muncul pesan "Di luar periode KRS … hubungi BAAK bila perlu". **BAAK bisa
mengubah KRS kapan saja**, termasuk mengajukan atau menarik pengajuan atas nama mahasiswa.

### 4.4 Presensi

Presensi diisi per kelas oleh dosen pengampu (menu **Kelas saya** → **Isi presensi**) atau oleh BAAK (menu
**Kelas kuliah** → aksi **Presensi**). Kaprodi hanya melihat.

1. Klik **Buka pertemuan**. Isi *Pertemuan ke* (1–32, tidak boleh kembar), *Jenis* (Kuliah, UTS, UAS),
   *Tanggal*, *Topik / materi* (wajib), dan *Berita acara* (opsional).
2. Semua peserta otomatis ditandai **Hadir**. Ubah yang tidak hadir menjadi *Izin* (I), *Sakit* (S), atau
   *Alpa* (A). Tombol **Semua hadir** mengembalikan semuanya ke hadir.
3. Klik **Simpan**.
4. **Hapus pertemuan** menghapus pertemuan beserta presensinya.

Peserta kelas = mahasiswa yang KRS-nya **sudah disetujui**.

**Rekap kehadiran**: persentase = jumlah hadir ÷ jumlah pertemuan berjenis *Kuliah* yang sudah dibuka
(UTS/UAS tidak dihitung; izin dan sakit tidak dihitung hadir). Mahasiswa di bawah *Kehadiran minimal ikut UAS*
(bawaan 75%) ditandai "Belum memenuhi syarat UAS".

**Presensi mandiri** (kode/QR): di pertemuan yang dipilih, dosen klik **Buka presensi mandiri**, atur
*Lama (menit)*, *Kode berganti berkala*, dan *Batasi lokasi* bila perlu. Kode dan QR tampil (ada tombol
**Layar penuh**). Mahasiswa membuka menu **Presensi mandiri**, memasukkan *Kode presensi* atau memindai QR,
lalu klik **Saya hadir**. Saat dosen klik **Tutup presensi** (atau waktunya habis), peserta yang belum
presensi menjadi **alpa**, kecuali yang sudah ditandai izin/sakit atau diberi keterangan.

### 4.5 Nilai

Halaman nilai kelas dibuka dari **Kelas saya** (dosen) atau **Kelas kuliah** → aksi **Nilai** (BAAK,
kaprodi lihat saja).

1. **Komponen nilai**: komponen dibuat otomatis dari pengaturan (bawaan Kehadiran 10% dari presensi,
   Tugas 20%, UTS 30%, UAS 40%). Klik **Ubah komponen** untuk mengubah nama/bobot, **Tambah komponen**,
   lalu simpan. Total bobot harus 100%. Komponen *Dari presensi* terisi otomatis dari persentase kehadiran.
   Komponen **tidak bisa diubah setelah nilai mulai diisi**.
2. **Lembar nilai**: isi nilai tiap komponen (0–100). *Nilai akhir* dan *Huruf* dihitung otomatis memakai
   skala prodi (atau skala bawaan). Mahasiswa dengan kehadiran di bawah batas diberi tanda peringatan.
3. Klik **Simpan draf**. Nilai draf **belum terlihat** oleh mahasiswa.
4. Klik **Kunci & publikasi** bila semua peserta sudah punya nilai akhir. Setelah dikunci, dosen tidak bisa
   mengubah lagi dan nilai tampil di KHS mahasiswa.
5. Koreksi setelah dikunci hanya oleh BAAK: kartu **Koreksi nilai (BAAK)**, isi *Alasan buka kunci*
   (wajib, tercatat di log audit), klik **Buka kunci**.

Semua perubahan nilai (sebelum/sesudah) tercatat di log audit.

### 4.6 Keuangan

#### Tarif
Tombol **Tambah tarif**. Isi *Program studi*, *Jenis* (UKT/SPP, Daftar ulang, Praktikum, Lain-lain),
*Nama tarif* (tampil sebagai item tagihan, mis. "UKT Kelompok III"), *Angkatan* dan *Kelompok UKT*
(kosongkan untuk semua), *Nominal*, *Aktif*. Bila ada beberapa tarif yang cocok, sistem memakai yang
**paling spesifik** (prodi + angkatan + kelompok UKT).

#### Tagihan
Halaman **Tagihan** menampilkan tagihan dalam cakupan prodi Anda, dengan status *Belum bayar*, *Sebagian*,
*Lunas*, *Batal*. Aksi **Buka** menampilkan rincian.

![Tagihan mahasiswa](https://raw.githubusercontent.com/digitalku-apps/app-siakad-kampus/main/docs/screenshots/admin-tagihan.png)

**Tagihan massal** (tombol di atas tabel):

1. Isi **Kriteria**: semester, jenis tagihan, prodi (atau *Semua prodi dalam cakupan*), jatuh tempo.
2. Klik **Pratinjau**. Setiap mahasiswa **aktif** diberi label *Akan ditagih*, *Sudah ditagih*, atau
   *Tanpa tarif*. Potongan/beasiswa mahasiswa diterapkan otomatis.
3. Klik **Buat … tagihan** dan konfirmasi. Mahasiswa yang sudah punya tagihan jenis itu di semester itu
   atau tidak punya tarif dilewati.

**Tagihan manual** (satu mahasiswa): pilih mahasiswa, semester, jenis, isi *Item tagihan* satu per baris
dengan format `nama=nominal` (mis. `Praktikum jaringan=250000`), centang *Terapkan potongan/beasiswa
mahasiswa* bila perlu, *Jatuh tempo*, *Catatan*.

Di halaman rincian tagihan, staf keuangan bisa:

- **Catat pembayaran tunai**: isi jumlah dan tanggal, klik **Catat**. Pembayaran langsung diterima.
- Melihat **Bukti transfer**, lalu **Terima** atau **Tolak** (alasan penolakan wajib).
- Mencetak **Kuitansi** untuk pembayaran yang diterima.
- **Batalkan tagihan** dengan *Alasan pembatalan*. Hanya bisa bila belum ada pembayaran (diterima maupun
  menunggu).

Pembayaran boleh dicicil, tetapi jumlahnya tidak boleh melebihi sisa tagihan.

#### Verifikasi pembayaran
Daftar bukti transfer yang menunggu diperiksa. Klik **Buka** untuk ke rincian tagihan, lalu **Terima** atau
**Tolak**.

#### Laporan penerimaan
Total uang yang diterima pada periode terpilih (*Dari tanggal*–*Sampai tanggal*), jumlah transaksi, dan
rincian per prodi, jenis tagihan, dan metode bayar. Tabelnya bisa diekspor.

#### Dispensasi KRS
Izin mengajukan KRS walau UKT/SPP semester belum lunas. Tombol **Tambah dispensasi**: pilih *Mahasiswa*,
*Semester*, isi *Alasan* dan *Berlaku sampai* (bawaan 30 hari; berlaku sampai akhir hari itu). Satu
mahasiswa hanya bisa punya satu dispensasi per semester. Dispensasi hanya berpengaruh bila syarat
*UKT/SPP lunas* diaktifkan di Pengaturan → Akademik → KRS.

#### Pembayaran online
Bila modul pembayaran (Midtrans) diaktifkan di **Pengaturan → Pembayaran**, mahasiswa melihat tombol
**Bayar online** di rincian tagihan (virtual account, e-wallet/QRIS, atau kartu). Tagihan otomatis lunas
setelah pembayaran dikonfirmasi. Staf keuangan memantaunya di menu **Transaksi pembayaran**.

### 4.7 Pengumuman

Menu **Akademik → Pengumuman** (BAAK, kaprodi, admin). Tombol **Buat pengumuman**:

- *Judul*, *Isi* (wajib).
- Sasaran: *Program studi* (kosong = semua prodi), *Angkatan* (khusus mahasiswa), *Untuk* (Semua,
  Mahasiswa, Dosen). Semua isian sasaran yang diisi harus cocok. Pengguna yang cakupannya terbatas
  (mis. kaprodi) wajib memilih salah satu prodinya.
- *Terbit* (tanggal & jam): notifikasi dikirim saat waktu terbit tiba. *Tampil sampai* (kosong = terus).
- *Tampilkan di situs publik*: juga muncul di situs kampus.
- *Gambar* (JPG/PNG/WEBP/GIF, maks 2 MB) dan *Lampiran* (PDF, Office, gambar, ZIP, maks 10 MB). Lampiran
  hanya bisa diunduh penerima pengumuman, atau siapa saja bila tampil di situs publik.

Pengumuman tampil di widget dasbor penerima dan di halaman **Pengumuman** (tautan *Lihat semua*).

### 4.8 Fitur lanjutan

#### Kuesioner dosen (EDOM)
- **Pertanyaan EDOM** (Data master): sudah berisi 8 pertanyaan contoh (Pedagogik, Profesional,
  Kepribadian, Sosial, Penilaian). Tambah dengan **Tambah pertanyaan**: *Pertanyaan*, *Kelompok*,
  *Urutan*, *Aktif*. Pertanyaan nonaktif tidak ditanyakan lagi, hasil lama tetap ada.
- Buka pengisian di **Pengaturan → Akademik → Kuesioner dosen (EDOM)**.
- **Rekap EDOM** (staf) dan **Hasil kuesioner** (dosen, hanya kelasnya): rata-rata per kelas × dosen
  (skala 1–5), jumlah responden, dan **Rincian** per pertanyaan beserta saran. Hasil hanya tampil bila
  jumlah responden mencapai batas minimal; di bawahnya tertulis "Responden belum cukup".

#### PMB (penerimaan mahasiswa baru)
1. **Gelombang PMB** (Data master) → **Tambah gelombang**: *Gelombang* (nama), *Angkatan*,
   *Mulai pendaftaran*, *Akhir pendaftaran*, *Biaya pendaftaran (Rp)* (kosong/0 = gratis), *Keterangan*
   (tampil di formulir publik), *Aktif*. Formulir publik hanya terbuka bila ada gelombang aktif yang
   tanggalnya mencakup hari ini. Gelombang yang sudah punya pendaftar tidak bisa dihapus; nonaktifkan saja.
2. Calon mahasiswa mendaftar di situs (lihat [bagian 7](#7-situs-publik)) dan mendapat nomor pendaftaran
   (mis. `PMB2027-0001`).
3. Menu **PMB** menampilkan pendaftar sesuai cakupan prodi (dilihat dari pilihan 1). Tombol **Lihat formulir**
   membuka formulir publik. Klik **Buka** untuk memeriksa data dan berkas (pas foto, ijazah/SKL; tersimpan
   privat).
4. Klik **Tandai terverifikasi** setelah berkas diperiksa.
5. Keputusan: pilih *Terima di program studi* (harus salah satu pilihan pendaftar), isi *Catatan*
   (opsional, dikirim ke pendaftar), klik **Terima**, atau klik **Tolak**. Pendaftar diberi tahu lewat email.
6. Untuk pendaftar diterima, klik **Jadikan mahasiswa**. NIM disarankan otomatis (angkatan + kode prodi +
   nomor urut) dan boleh diubah sesuai pola NIM. Sistem membuat data mahasiswa (status aktif) beserta akun
   login, lalu menampilkan kata sandi sementara sekali.

Status pendaftar: *Baru*, *Terverifikasi*, *Diterima*, *Tidak diterima*. Kaprodi hanya bisa melihat.

#### Wisuda & yudisium
1. **Periode wisuda** (Data master) → **Tambah periode**: *Periode*, *Tanggal wisuda*, *Tempat*,
   *Pendaftaran mulai*, *Pendaftaran selesai*, *Keterangan*, *Aktif*.
2. Mahasiswa mendaftar dari menu **Wisuda** (lihat [bagian 6](#6-portal-mahasiswa-dan-dosen)).
3. Di **Wisuda & yudisium**, aksi **Putuskan**: pilih **Setujui** atau **Tolak**, isi *Catatan* (tampil ke
   mahasiswa).
4. Tombol **Yudisium**: isi *Nomor SK yudisium* dan *Tanggal yudisium*. Semua peserta berstatus Disetujui
   pada periode itu (dalam cakupan Anda) yang belum yudisium diberi SK, IPK dan predikat final, dan status
   mahasiswanya menjadi **Lulus**.
5. Aksi **Nomor ijazah** untuk peserta yang sudah yudisium, lalu **Cetak ijazah**. Tombol **Cetak daftar**
   berisi *Daftar peserta wisuda* dan *Cetak ijazah semua lulusan* per periode.

Predikat dihitung dari IPK: di atas 3,50 *Dengan pujian*; 3,01–3,50 *Sangat memuaskan*; 2,76–3,00
*Memuaskan*. Peserta yang sudah yudisium tidak bisa diubah atau dihapus.

#### Alumni & tracer study
Menu **Alumni & tracer study** menampilkan lulusan (status Lulus) dalam cakupan, apakah sudah mengisi
tracer, dan indikator: *Tingkat respons*, *Terserap* (bekerja, wiraswasta, atau studi lanjut),
*Rata-rata waktu tunggu*, dan *Bidang sesuai*. Saring yang belum mengisi untuk dihubungi; ekspor untuk
laporan.

### 4.9 Impor data dari Excel/CSV

Tersedia di halaman **Dosen**, **Mahasiswa**, **Mata kuliah**, dan **Kelas kuliah** untuk pengguna dengan
izin impor (bawaan: BAAK dan admin). Klik **Impor**, lalu:

1. **Unduh template Excel** atau **Unduh template CSV**.
2. Isi template sesuai petunjuk kolom (kode prodi, NIDN dosen wali, format jadwal, dan sebagainya).
3. Pilih **Impor dari berkas…**, unggah, periksa pratinjau, lalu jalankan.

Catatan penting:

- Mahasiswa dicocokkan lewat NIM, dosen lewat NIDN/NIDK/NUPTK/NIP, mata kuliah lewat prodi + kode, kelas lewat
  semester + kode MK + nama kelas. Baris yang sudah ada diperbarui.
- Akun login dibuat otomatis. Tanpa kolom kata sandi, kata sandi awal dibuat acak; setelah impor, centang
  barisnya di tabel lalu pilih **Buat kata sandi & unduh daftar akun**.
- Format jadwal kelas: `Senin 07:30-09:10 R101; Rabu 10:00-11:40`. Jadwal yang bentrok ditolak. Saat
  memperbarui kelas, dosen dan jadwal hanya ditambah.
- **Impor nilai lama…** hanya untuk semester **sebelum** semester aktif (migrasi dari sistem lama). Untuk tiap
  semester dibuat KRS berstatus disetujui dan kelas dengan nilai terkunci, yang masuk ke KHS, transkrip, dan
  IPK.

Langkah umum impor dijelaskan di [Panduan umum admin](00-general-admin.md) bagian *Impor & ekspor*.

### 4.10 Neo Feeder (Pelaporan)

Menu **Pelaporan → Neo Feeder** (BAAK, admin) mengirim data ke Neo Feeder PDDikti.

1. Atur koneksi di **Pengaturan → Neo Feeder**: *Alamat Neo Feeder*, *Username*, *Password* (kartu Koneksi),
   *ID wilayah bawaan* (Pemetaan), dan sinkron otomatis (Jadwal: *Nonaktif*, *Harian*, *Mingguan*).
2. Di halaman Neo Feeder, klik **Uji koneksi**.
3. Klik **Tarik data referensi** (agama, wilayah, jalur masuk, dan lain-lain) agar formulir mahasiswa punya
   pilihan wilayah dan jalur masuk Feeder.
4. Pilih semester dan data yang dikirim. Urutannya: Program studi → Mata kuliah → Dosen → Mahasiswa → Kelas
   kuliah → Dosen pengajar kelas → Peserta kelas (KRS disetujui) → Nilai perkuliahan (yang sudah dipublikasi)
   → Aktivitas kuliah mahasiswa (AKM) → Mahasiswa lulus/keluar.
5. Jalankan **Uji kering** dulu: memeriksa kelengkapan data tanpa mengirim. Perbaiki data yang galat
   (mis. "Data belum lengkap: …").
6. **Periksa selisih** membandingkan data aplikasi dengan data di Feeder tanpa mengubah apa pun.
7. Klik **Mulai sinkron**. Proses berjalan di latar; lihat **Riwayat sinkron** dan **Log per baris**.
   Baris galat bisa diulang dengan **Ulang galat**.

> Halaman Neo Feeder sendiri menampilkan catatan bahwa modul ini baru diuji dengan respons Feeder tiruan.
> Selalu jalankan uji kering dan cek hasilnya di Feeder sebelum sinkron penuh.

Prodi dicocokkan lewat kode PDDikti dan dosen lewat NIDN, jadi pastikan keduanya benar.

### 4.11 Halaman situs

Menu **Situs → Halaman situs**: halaman statis situs publik (profil, visi-misi, sejarah, dan lain-lain).
Tombol **Tambah halaman**: *Judul*, *Alamat (slug)* (kosong = dibuat dari judul; mis. `visi-misi` →
`/halaman/visi-misi`), *Urutan di menu*, *Isi* (editor teks), *Gambar sampul*, *Tampil di menu*, *Terbit*.
Matikan *Terbit* untuk menyimpan sebagai draf. Tombol **Lihat situs** membuka situs di tab baru.

Setelah instalasi sudah ada halaman **Profil** berisi kerangka Sejarah/Visi/Misi berstatus **draf**. Lengkapi
isinya lalu nyalakan *Terbit*.

## 5. Alur kerja utama

### 5.1 Siklus satu semester

| Langkah | Siapa | Menu |
|---|---|---|
| 1. Buat semester, isi tanggal KRS & revisi, **Jadikan aktif** | BAAK | Data master → Semester |
| 2. Buka kelas (atau **Salin dari tahun lalu**), atur dosen & jadwal | BAAK/kaprodi | Akademik → Kelas kuliah |
| 3. Buat tagihan UKT/SPP massal | Keuangan | Keuangan → Tagihan → Tagihan massal |
| 4. Mahasiswa membayar; keuangan memverifikasi | Mahasiswa, keuangan | Tagihan saya; Verifikasi pembayaran |
| 5. Mahasiswa mengisi dan mengajukan KRS | Mahasiswa | Akademik saya → KRS saya |
| 6. Dosen wali menyetujui atau mengembalikan | Dosen | Mengajar → Perwalian |
| 7. Batal-tambah pada periode revisi | Mahasiswa, dosen wali | KRS saya → Ubah (batal-tambah) |
| 8. Presensi tiap pertemuan | Dosen | Mengajar → Kelas saya → Isi presensi |
| 9. (Opsional) Buka EDOM | BAAK | Pengaturan → Akademik → EDOM |
| 10. Isi nilai, **Kunci & publikasi** | Dosen | Kelas saya → Nilai |
| 11. Mahasiswa melihat KHS & transkrip | Mahasiswa | KHS, Transkrip |
| 12. Kirim ke Neo Feeder | BAAK | Pelaporan → Neo Feeder |

Pantau progres di dasbor (*KRS disetujui* dan *Nilai dikunci*). Bila syarat lunas aktif, langkah 3–4
harus selesai sebelum langkah 5, kecuali mahasiswa diberi dispensasi.

### 5.2 Alur KRS secara rinci

1. Mahasiswa membuka **KRS saya**; KRS draf dibuat otomatis beserta batas SKS-nya.
2. Di kartu **Kelas ditawarkan**, klik **Ambil** pada kelas yang dipilih. Kelas masuk ke **Kelas yang diambil**;
   klik ikon silang untuk membatalkannya.
3. Klik **Ajukan** dan konfirmasi. Dosen wali menerima notifikasi.
   - Bila *Wajib persetujuan dosen wali* dimatikan, KRS langsung **Disetujui**.
4. Sebelum diputuskan, mahasiswa bisa klik **Tarik pengajuan** untuk kembali ke draf.
5. Dosen wali membuka KRS (dari **Perwalian** → **Buka**). Kartu **Persetujuan dosen wali** menampilkan IPK,
   SKS sudah dinilai, dan semester ke-. Isi *Catatan* (wajib bila mengembalikan), lalu **Setujui** atau
   **Kembalikan**. Di halaman Perwalian juga tersedia **Setujui yang dipilih** untuk menyetujui banyak KRS
   sekaligus.
6. KRS dikembalikan bisa diperbaiki dan diajukan lagi. KRS disetujui bisa dicetak (**Cetak KRS**).
7. Pada periode revisi, mahasiswa bisa klik **Ubah (batal-tambah)** di KRS yang sudah disetujui. KRS kembali
   menjadi draf dan harus diajukan serta disetujui ulang.

![Tampilan ponsel](https://raw.githubusercontent.com/digitalku-apps/app-siakad-kampus/main/docs/screenshots/mobile.png)

### 5.3 PMB sampai menjadi mahasiswa

Buat gelombang → calon mendaftar di situs → **Tandai terverifikasi** → **Terima**/**Tolak** (email
otomatis) → **Jadikan mahasiswa** (NIM + akun) → lengkapi data mahasiswa (kurikulum, dosen wali) di menu
Mahasiswa → mahasiswa baru bisa mengisi KRS.

### 5.4 Wisuda

Buat periode wisuda → mahasiswa memenuhi syarat lalu **Daftar wisuda** → staf **Putuskan** (Setujui) →
**Yudisium** (status menjadi Lulus) → isi **Nomor ijazah** → **Cetak ijazah** → lulusan mengisi
**Tracer study** → pantau di **Alumni & tracer study**. Isi juga Nomor SK yudisium/ijazah di data mahasiswa
sebelum mengirim data lulusan ke Feeder (yudisium mengisi SK otomatis).

### 5.5 Pelaporan Feeder

Tarik referensi → lengkapi data wajib (nama ibu kandung, NIK, wilayah, jalur masuk Feeder, kode prodi,
NIDN) → uji kering → perbaiki galat → periksa selisih → mulai sinkron → ulang galat.

## 6. Portal mahasiswa dan dosen

### 6.1 Mahasiswa

Login dengan **NIM** dan kata sandi sementara dari kampus, lalu ganti kata sandi. Menu **Akademik saya**:

| Menu | Isi |
|---|---|
| KRS saya | Status KRS, *SKS diambil / batas*, *IPS lalu*, dosen wali, catatan dosen wali; ambil kelas, ajukan, tarik pengajuan, batal-tambah, **Cetak KRS** (setelah disetujui). |
| Presensi saya | Kehadiran per kelas (H/I/S/A per pertemuan) dan persentase; merah bila di bawah batas. Tampil setelah KRS disetujui. |
| Presensi mandiri | Masukkan kode dari dosen atau pindai QR, klik **Saya hadir**. |
| KHS | Pilih semester; mata kuliah, huruf, bobot, *IPS*, *IPK*, *SKS lulus*. Nilai hanya tampil setelah dosen mengunci; sebelumnya tertulis *Belum dipublikasi*. Tombol **Cetak**. |
| Transkrip | Semua mata kuliah yang sudah dinilai (baris merah = belum lulus), IPK, SKS lulus. Tombol **Cetak**. |
| Tagihan saya | Daftar tagihan dan sisa yang belum dibayar. Buka tagihan untuk melihat rincian, rekening tujuan, dan **Bayar dengan transfer**: isi jumlah (boleh dicicil), *Tanggal transfer*, unggah *Bukti transfer* (JPG, PNG, atau PDF, maks 4 MB), klik **Kirim bukti**. Atau **Bayar online** bila tersedia. |
| Kuesioner dosen | Satu baris per dosen per kelas di KRS semester aktif. Klik **Isi kuesioner**, pilih nilai 1–5 untuk tiap pertanyaan, isi *Saran untuk dosen* (opsional), **Kirim**. Setiap kuesioner hanya bisa diisi sekali dan jawabannya anonim. |
| Wisuda | Daftar *Syarat kelulusan* (status aktif, SKS lulus, IPK, dan bila diwajibkan tidak ada tagihan belum lunas) beserta nilai Anda. Bila semua terpenuhi dan periode dibuka, isi *Judul tugas akhir/skripsi* lalu **Daftar wisuda**. |
| Tracer study | Hanya untuk lulusan. Isi status saat ini, pekerjaan/usaha atau studi lanjut, kontak & saran, lalu **Kirim**. Bisa **Perbarui** kapan saja. |

Pengumuman untuk Anda tampil di dasbor dan halaman Pengumuman.

### 6.2 Dosen

Login dengan NIDN (atau NIDK/NUPTK/NIP yang terdaftar). Menu **Mengajar**:

| Menu | Isi |
|---|---|
| Kelas saya | Kelas yang Anda ampu di semester aktif (pertemuan/rencana, jumlah peserta). Dari sini buka **Isi presensi** dan **Nilai**. |
| Perwalian | Mahasiswa wali Anda; saring per semester dan status KRS; centang KRS yang diajukan lalu **Setujui yang dipilih**, **Buka** satu KRS, atau lihat **Transkrip** mahasiswa wali. |
| Hasil kuesioner | Rata-rata penilaian mahasiswa untuk kelas Anda dan saran tanpa nama, hanya bila responden cukup. |

Bila muncul pesan "Akun Anda tidak terhubung ke data dosen", minta BAAK memeriksa data dosen Anda.

## 7. Situs publik

![Situs kampus](https://raw.githubusercontent.com/digitalku-apps/app-siakad-kampus/main/docs/screenshots/home.png)

Halaman yang tersedia:

| Alamat | Isi |
|---|---|
| `/` (Beranda) | 3 pengumuman publik terbaru, daftar program studi beserta akreditasi, angka kampus (mahasiswa aktif, dosen, program studi), ajakan masuk SIAKAD. |
| `/pengumuman` | Daftar pengumuman bertanda *Tampilkan di situs publik* yang sudah terbit dan belum berakhir, dengan halaman. |
| `/pengumuman/{nomor}` | Detail pengumuman, gambar, **Unduh lampiran**, dan pengumuman lainnya. |
| `/halaman/{slug}` | Halaman statis yang sudah terbit. |
| `/kontak` | Alamat, telepon, email, situs web (dari Pengaturan → Umum → Identitas), jam layanan, WhatsApp, dan peta (dari Pengaturan → Kampus → Kontak situs). |
| `/pmb` | Formulir pendaftaran mahasiswa baru. Bila tidak ada gelombang terbuka, tertulis "Pendaftaran sedang ditutup". |
| `/pmb/status` | Cek status pendaftaran dengan nomor pendaftaran dan tanggal lahir. |

Menu utama situs berisi Beranda, halaman yang ditandai *Tampil di menu*, Pengumuman, Kontak, dan **PMB**
(hanya saat ada gelombang terbuka).

**Formulir PMB** meminta: data diri (nama lengkap, NIK opsional, jenis kelamin, tempat & tanggal lahir,
nama ibu kandung), kontak (email, nomor HP/WhatsApp, alamat), sekolah asal (asal sekolah, tahun lulus),
pilihan program studi (Pilihan 1 wajib, Pilihan 2 opsional dan harus berbeda, kelas), berkas (pas foto
JPG/PNG/WebP maks 2 MB, ijazah/SKL PDF/JPG/PNG maks 5 MB, keduanya opsional), dan centang pernyataan.
Setelah mendaftar, nomor pendaftaran tampil dan dikirim ke email. Untuk mencegah penyalahgunaan, jumlah
pendaftaran dan cek status dari satu perangkat dibatasi; bila muncul "Terlalu banyak percobaan", tunggu
beberapa menit.

**Pilihan theme** (ganti di Pengaturan → Tampilan → Theme, lihat [Panduan umum admin](00-general-admin.md)
bagian *Theme & tampilan situs*):

| Theme | Tampilan | Opsi theme |
|---|---|---|
| Klasik Akademik (`classic`) | Formal: biru tua dan emas, judul serif, bar utilitas atas, pengumuman bertanggal, breadcrumb dan sidebar di halaman dalam. | Judul hero, Slogan hero, Gaya hero (biru tua/terang), Tampilkan angka kampus, Tampilkan bar pengumuman, Teks pengumuman |
| Modern (`modern`) | Hero bergradasi, header transparan, angka kampus bergaya bento, kartu pengumuman bergambar, kartu program studi, ajakan masuk SIAKAD. | Judul hero, Subjudul hero, Tampilkan angka kampus, Tampilkan ajakan masuk SIAKAD, Judul ajakan masuk, Teks ajakan masuk |
| Minimal (`minimal`) | Editorial tenang: judul serif besar, latar putih gading, garis tipis, pengumuman seperti daftar majalah dengan tanggal di margin. | Judul halaman depan, Label kecil di atas judul, Tampilkan angka kampus, Tampilkan program studi, Huruf awal besar pada artikel |
| Portal (`portal`) | Tampilan portal berita: bar utilitas atas, pengumuman utama dengan kolom samping, pita angka kampus berlatar gelap, daftar pengumuman bertanggal, kisi program studi. Hijau hutan dan emas. | Judul hero, Subjudul hero, Tampilkan angka kampus, Tampilkan ajakan masuk SIAKAD, Judul ajakan masuk, Teks ajakan masuk, Pakai warna brand institusi |
| Executive (`executive`) | Tampilan korporat: hero gelap berhuruf besar, strip angka kampus melayang, daftar program studi yang rapi, kisi pengumuman. Arang, ungu, dan tosca. | Judul hero, Subjudul hero, Tampilkan angka kampus, Tampilkan ajakan masuk SIAKAD, Judul ajakan masuk, Teks ajakan masuk, Pakai warna brand institusi |
| Admission (`admission`) | Berfokus pada PMB: hero hangat dengan tombol PMB, pencari program studi (filter jenjang dan kata kunci), kartu angka kampus, footer bersudut bulat. Mawar dan amber. | Judul hero, Subjudul hero, Tampilkan angka kampus, Tampilkan ajakan masuk SIAKAD, Judul ajakan masuk, Teks ajakan masuk, Pakai warna brand institusi |

Ketiganya mendukung tulisan kanan-ke-kiri (bahasa Arab). Bila kampus sudah punya situs sendiri, atur
*Mode situs publik* di Pengaturan → Tampilan → Situs publik (nonaktif atau alihkan ke situs kampus).

## 8. Pengaturan khusus Siakad

### 8.1 Pengaturan → Kampus

| Kartu | Isian | Arti |
|---|---|---|
| Identitas perguruan tinggi | Kode PT (PDDikti), Nama perguruan tinggi, Singkatan | Dipakai di kop KRS, KHS, transkrip, dan sinkron Feeder. Kode PT 6 digit, mis. 041001. |
| Kontak situs | Jam layanan, Nomor WhatsApp, Peta (tautan sematan) | Tampil di halaman Kontak situs publik. Untuk peta: di Google Maps pilih Bagikan → Sematkan peta, salin alamat di dalam `src="…"` (harus https). OpenStreetMap juga bisa. |
| Ijazah | Kota penerbitan; Jabatan, Nama, NIP/NIDN penanda tangan 1 (bawaan jabatan "Rektor"); penanda tangan 2 (opsional) | Dipakai saat mencetak ijazah. |

### 8.2 Pengaturan → Akademik

| Kartu | Isian | Bawaan | Arti |
|---|---|---|---|
| Mahasiswa | Pola NIM (opsional) | kosong | Ekspresi reguler untuk memvalidasi NIM, mis. `[0-9]{10}`. Berlaku di formulir mahasiswa dan saat **Jadikan mahasiswa** dari PMB. |
| Perkuliahan | Jumlah pertemuan bawaan | 16 | Termasuk UTS dan UAS; dipakai sebagai rencana pertemuan dosen pengampu. |
| | Kehadiran minimal ikut UAS (%) | 75 | Di bawah batas ini mahasiswa ditandai tidak memenuhi syarat UAS. |
| Nilai | Skala nilai bawaan | A=85=4.00 … E=0=0.00 | Per baris `huruf=nilai minimal=bobot`. Huruf unik, baris terendah minimal 0, bobot maks 4. Prodi bisa punya skala sendiri. |
| | Komponen nilai bawaan | Kehadiran=10=presensi, Tugas=20, UTS=30, UAS=40 | Per baris `nama=bobot`; tambahkan `=presensi` agar terisi dari kehadiran. Total harus 100. Dipakai saat kelas pertama kali membuka halaman nilai. |
| | Mata kuliah diulang | Nilai terbaik | Nilai yang dipakai di transkrip dan IPK bila mata kuliah diambil lebih dari sekali (*Nilai terbaik* atau *Nilai terakhir*). |
| | IPS/IPK hanya dari mata kuliah lulus | nonaktif | Bila aktif, mata kuliah di bawah nilai lulus prodi tidak dihitung dalam IPS/IPK. |
| Wisuda | IPK minimal | 2,00 | Syarat mendaftar wisuda (selain SKS minimal lulus prodi dan status aktif). |
| | Wajib lunas semua tagihan | aktif | Mahasiswa dengan tagihan belum lunas tidak bisa mendaftar wisuda. |
| Kuesioner dosen (EDOM) | Buka pengisian kuesioner | nonaktif | Membuka kuesioner untuk semester aktif. |
| | Wajib isi sebelum melihat KHS | nonaktif | KHS semester aktif (dan nilai semester itu di transkrip) disembunyikan sampai semua kuesioner diisi. Hanya berlaku bila pengisian dibuka. |
| | Minimal responden agar hasil tampil | 3 | Menjaga kerahasiaan: kelas dengan responden lebih sedikit tidak ditampilkan hasilnya. |
| KRS | Wajib persetujuan dosen wali | aktif | Bila dimatikan, KRS yang diajukan langsung disetujui. |
| | Syarat KRS: UKT/SPP lunas | nonaktif | Bila aktif, KRS baru bisa diajukan setelah tagihan UKT/SPP semester itu lunas atau ada dispensasi yang berlaku. Mahasiswa tanpa tagihan UKT/SPP tidak terhalang. |
| | Batas SKS menurut IPS | 3.00=24, 2.50=21, 2.00=18, 0=15 | Satu baris per tingkat: `IPS minimal=maks SKS`. |
| | Batas SKS tanpa IPS dan tanpa paket kurikulum | 20 | Untuk mahasiswa baru yang belum punya kurikulum. |
| Keuangan | Rekening tujuan transfer | kosong | Ditampilkan ke mahasiswa saat membayar (nama bank, nomor rekening, atas nama). |
| | Jatuh tempo bawaan (hari) | 30 | Jarak jatuh tempo dari tanggal tagihan dibuat. |

Kategori **Kampus** bisa dibuka pengguna yang boleh mengubah program studi; kategori **Akademik** bisa
dibuka pengguna yang boleh mengubah data mahasiswa. Dengan peran bawaan, ini berarti admin, BAAK, dan
kaprodi.

Kategori dari modul terkait: **Neo Feeder** (koneksi, pemetaan, jadwal), **Pembayaran** (Midtrans), dan
**Presensi mandiri** (bawaan lama sesi, pergantian kode, pembatasan lokasi dan radius).

## 9. Notifikasi

| Notifikasi | Penerima | Kapan |
|---|---|---|
| KRS mahasiswa perwalian diajukan | Dosen wali | Mahasiswa mengajukan KRS (bila persetujuan wali aktif). Tautan ke halaman Perwalian. |
| KRS saya disetujui / dikembalikan | Mahasiswa | Dosen wali (atau BAAK) menyetujui atau mengembalikan KRS, beserta catatannya. |
| Pengumuman kampus | Mahasiswa dan dosen sasaran yang akunnya aktif | Waktu terbit pengumuman tiba. Pengecekan berjalan otomatis tiap 5 menit lewat penjadwal; pengumuman yang sudah berakhir tidak dikirim. |
| Email PMB | Pendaftar (ke email yang diisi) | Saat mendaftar (nomor pendaftaran), saat diterima, dan saat ditolak. |

Tiga notifikasi pertama tampil di ikon lonceng dan bisa juga dikirim lewat email. Setiap pengguna bisa memilih
salurannya di *Pengaturan notifikasi* (lihat [Panduan umum admin](00-general-admin.md) bagian *Notifikasi*).
Notifikasi pengumuman terjadwal dan sinkron Feeder terjadwal membutuhkan penjadwal (cron) server berjalan.

Tidak ada notifikasi otomatis untuk tagihan baru, verifikasi pembayaran, presensi, nilai, atau wisuda;
informasikan lewat pengumuman bila perlu.

## 10. FAQ dan masalah umum

**Mahasiswa tidak melihat menu KRS saya / KHS.**
Menu pribadi hanya muncul bila akun terhubung ke data mahasiswa. Akun dibuat otomatis saat data mahasiswa
disimpan; gunakan akun dengan username NIM tersebut, bukan akun lain.

**Mahasiswa lupa kata sandi atau belum menerima kata sandi.**
BAAK membuka Akademik → Mahasiswa, aksi **Reset kata sandi**, lalu memberikan kata sandi sementara yang
tampil. Untuk banyak mahasiswa, centang lalu **Buat kata sandi & unduh daftar akun**.

**"Di luar periode KRS".**
Tanggal hari ini di luar *KRS dibuka–ditutup* dan *Revisi KRS dibuka–ditutup* semester aktif. Perbaiki
tanggalnya di Data master → Semester, atau minta BAAK mengubah KRS.

**"Hanya mahasiswa berstatus aktif yang bisa mengisi KRS."**
Status mahasiswa cuti/non-aktif. Ubah lewat aksi **Ubah status** bila memang sudah aktif kembali.

**"Belum ada kelas dibuka untuk prodi Anda di semester ini."**
Belum ada kelas kuliah untuk prodi mahasiswa di semester aktif. BAAK/kaprodi perlu membuat kelas, atau
semester aktifnya belum benar.

**Batas SKS mahasiswa tidak berubah setelah pengaturan diubah.**
Batas SKS dihitung saat KRS pertama kali dibuat. Atur tabel batas SKS sebelum periode KRS dimulai.

**Dosen wali tidak menerima KRS mahasiswanya.**
Pastikan kolom *Dosen wali* di data mahasiswa terisi dan akun dosen terhubung (dosen bisa melihat menu
Perwalian).

**"KRS belum bisa diajukan: tagihan UKT/SPP semester ini belum lunas".**
Syarat lunas aktif. Mahasiswa melunasi tagihan, atau keuangan menambahkan **Dispensasi KRS** yang masih berlaku.

**Nilai tidak muncul di KHS.**
Nilai baru tampil setelah dosen klik **Kunci & publikasi**. Bila EDOM wajib aktif, mahasiswa harus mengisi
semua kuesioner dulu.

**"Nilai belum lengkap untuk: …" saat mengunci.**
Masih ada peserta tanpa nilai akhir. Lengkapi semua komponen lalu simpan.

**Dosen salah memasukkan nilai setelah dikunci.**
Hubungi BAAK untuk **Buka kunci** dengan alasan. Setelah dikoreksi, dosen mengunci lagi.

**"Komponen tidak bisa diubah karena nilai sudah mulai diisi".**
Komponen hanya bisa diubah sebelum nilai pertama diisi. Kosongkan nilai yang sudah diisi lalu simpan bila
memang perlu mengubah komponen.

**Jadwal tidak bisa ditambahkan karena bentrok.**
Lihat kartu *Jadwal bentrok*: ganti ruang, jam, atau dosen.

**Data tidak bisa dihapus.**
Data yang masih dipakai (mis. prodi yang punya mahasiswa, mahasiswa yang punya KRS, kelas yang sudah diambil)
dilindungi. Nonaktifkan atau ubah statusnya saja.

**Tagihan tidak bisa dibatalkan.**
Tagihan yang sudah punya pembayaran (diterima atau menunggu verifikasi) tidak bisa dibatalkan.

**"Jumlah melebihi sisa tagihan".**
Jumlah pembayaran dibatasi sisa tagihan dikurangi pembayaran yang masih menunggu verifikasi.

**Tagihan massal melewati banyak mahasiswa.**
Mahasiswa dilewati bila sudah punya tagihan jenis yang sama di semester itu, tidak punya tarif yang cocok
(cek prodi, angkatan, kelompok UKT, dan status *Aktif* tarif), atau statusnya bukan aktif.

**Mahasiswa tidak bisa mendaftar wisuda.**
Lihat daftar *Syarat kelulusan* di menu Wisuda: status harus aktif, SKS lulus cukup, IPK cukup, dan (bila
diwajibkan) tidak ada tagihan belum lunas. Periode wisuda juga harus aktif dan tanggal pendaftarannya
mencakup hari ini.

**Formulir PMB tertutup.**
Pastikan ada gelombang dengan *Aktif* menyala dan tanggal mulai–akhir pendaftaran mencakup hari ini.

**Pendaftar PMB tidak menerima email.**
Periksa pengaturan email server (lihat Panduan umum admin) dan kebenaran alamat email pendaftar. Pendaftar
tetap bisa mengecek status di `/pmb/status`.

**Pilihan wilayah/jalur masuk Feeder kosong.**
Klik **Tarik data referensi** di halaman Neo Feeder terlebih dulu.

**Halaman Profil tidak tampil di situs.**
Halaman bawaan masih draf. Buka Situs → Halaman situs, ubah, nyalakan *Terbit*.

**Mahasiswa melihat "Pengisian kuesioner belum dibuka".**
Nyalakan *Buka pengisian kuesioner* di Pengaturan → Akademik → Kuesioner dosen (EDOM).
