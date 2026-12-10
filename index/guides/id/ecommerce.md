# Panduan Toko Online (e-commerce + kasir)

Panduan ini untuk **pemilik toko, manajer, staf gudang, kasir, layanan pelanggan**, dan **pembeli**
yang memakai app **Toko Online** (`app-ecommerce`). Fitur umum admin (masuk, 2FA, profil, pengguna,
peran & izin, pengaturan umum, theme, media, backup, update, kesehatan sistem) **tidak diulang di sini**.
Lihat [Panduan umum admin](00-general-admin.md).

![Dasbor penjualan](https://raw.githubusercontent.com/digitalku-apps/app-ecommerce/main/docs/screenshots/admin-dasbor.png)

## Daftar isi

1. [Pengantar](#1-pengantar)
2. [Peran bawaan](#2-peran-bawaan)
3. [Memulai](#3-memulai)
4. [Panduan per menu](#4-panduan-per-menu)
5. [Alur kerja utama](#5-alur-kerja-utama)
6. [Sisi pembeli di situs](#6-sisi-pembeli-di-situs)
7. [Pengaturan khusus toko](#7-pengaturan-khusus-toko)
8. [Notifikasi](#8-notifikasi)
9. [FAQ & masalah umum](#9-faq--masalah-umum)

---

## 1. Pengantar

Toko Online menggabungkan **toko online** (situs tempat pembeli memesan) dan **kasir** (POS, untuk
penjualan langsung di toko fisik). Keduanya memakai **katalog dan stok yang sama**, jadi barang yang
terjual di kasir langsung mengurangi stok yang tampil di situs, begitu pula sebaliknya.

Hal yang bisa dilakukan:

- Mengelola katalog: kategori bertingkat, merek, atribut (mis. Warna, Ukuran), produk sederhana,
  produk bervariasi, dan produk digital (file unduhan).
- Mengelola stok per varian, lengkap dengan riwayat setiap perubahan.
- Menerima pesanan online dengan **transfer bank** (pembeli mengunggah bukti), **bayar di tempat (COD)**,
  atau **pembayaran online** (VA, QRIS, e-wallet, kartu lewat Midtrans).
- Menghitung ongkir (tarif toko per wilayah/berat, ambil di toko, atau kurir lewat Biteship).
- Kupon promo, pajak (mis. PPN), invoice PDF.
- Kasir layar penuh: shift, scan barcode, diskon, pembayaran campuran, struk thermal, retur.
- Laporan penjualan, produk, kategori, kupon, kas per shift, dan stok, bisa diekspor ke Excel.

Menu toko di admin terbagi dalam tiga grup:

| Grup menu | Isi |
|---|---|
| **Penjualan** | Kasir, Pesanan, Kupon, Pelanggan |
| **Katalog** | Produk, Kategori, Merek, Atribut, Stok, Riwayat stok |
| **Laporan toko** | Laporan |

Dua menu lain berasal dari modul pendukung: **Transaksi pembayaran** (modul Pembayaran/Midtrans) dan
**Tarif pengiriman** (modul Pengiriman). Menu hanya tampil bila peran Anda punya izinnya.

---

## 2. Peran bawaan

App menambahkan empat peran. Peran `super-admin` dan `admin` dari core memiliki semua izin toko.
Peran bisa diubah atau ditambah di menu Peran (lihat [Panduan umum admin](00-general-admin.md)).

| Peran | Yang bisa dilakukan |
|---|---|
| **Manajer toko** | Semua fitur toko: katalog (tambah/ubah/hapus/ekspor), stok, pesanan (termasuk membatalkan & menandai dikembalikan), kupon, pelanggan (termasuk menonaktifkan), kasir (termasuk diskon tanpa batas dan retur), laporan & ekspor, serta **Pengaturan → Toko**. |
| **Staf gudang** | Melihat produk & kategori; melihat dan mengubah stok (masuk, keluar, penyesuaian) serta mengekspornya; melihat pesanan dan mengubah statusnya (proses, kirim, isi resi, catatan internal). Tidak bisa membatalkan pesanan. |
| **Kasir** | Memakai layar Kasir (buka/tutup shift, jual, kas masuk/keluar); melihat produk, stok, dan pesanan. Diskon dibatasi persentase di pengaturan. Tidak bisa melakukan retur. |
| **Layanan pelanggan** | Melihat produk, stok, pelanggan, dan pesanan; mengubah status pesanan, memeriksa bukti transfer, mengisi catatan internal. Tidak bisa membatalkan pesanan dan tidak bisa menonaktifkan akun pelanggan. |

Catatan penting dari aturan izin:

- **Membatalkan** pesanan dan menandai **Dikembalikan** butuh izin "batalkan pesanan" (bawaan: manajer, admin).
- **Retur di kasir** butuh izin retur kasir (bawaan: manajer, admin).
- **Diskon kasir tanpa batas** butuh izin diskon kasir (bawaan: manajer, admin); peran lain dibatasi
  **Batas diskon kasir (%)**.
- Siapa pun yang boleh mengubah pesanan (termasuk staf gudang dan layanan pelanggan) dapat
  **menerima/menolak bukti transfer**. Bila Anda ingin hanya manajer yang memverifikasi pembayaran,
  sesuaikan izin peran tersebut.
- Menu **Transaksi pembayaran**, **Tarif pengiriman**, serta **Pengaturan → Pembayaran** dan
  **Pengaturan → Pengiriman** secara bawaan hanya untuk admin. Manajer toko tidak mendapatkannya
  otomatis; tambahkan izinnya di menu Peran bila perlu.
- **Pelanggan** (pembeli) bukan pengguna admin. Mereka punya akun sendiri di situs dan tidak bisa masuk ke admin.

---

## 3. Memulai

### Saat instalasi

Installer menampilkan dua langkah khusus toko:

1. **Toko**: Telepon toko, Email toko, Nomor WhatsApp, Rekening transfer, dan **Tampilan etalase**
   (Klasik, Modern, Minimal, Atelier, Voltage, Pasar, Bloom, atau Nest). Semua bisa diubah lagi di Pengaturan.
2. **Alamat pengiriman**: alamat asal paket untuk menghitung ongkir kurir. Boleh dilewati dan diisi
   nanti di **Pengaturan → Pengiriman**.

Installer juga menawarkan **data demo** (produk contoh dengan varian, kategori, merek, kupon `DEMO10`,
pelanggan dan pesanan contoh). Cocok untuk belajar; hapus sebelum toko dibuka (lihat bagian data demo
di [Panduan umum admin](00-general-admin.md)).

### Urutan menyiapkan setelah instalasi

| No | Langkah | Di mana |
|---|---|---|
| 1 | Nama, alamat, telepon, email toko | Pengaturan → Umum → Identitas |
| 2 | Logo (juga dipakai di invoice & struk) | Pengaturan → Branding |
| 3 | WhatsApp & jam buka | Pengaturan → Toko → Kontak toko |
| 4 | Metode bayar: rekening transfer, COD, pembayaran online | Pengaturan → Toko → Pembayaran (dan Pengaturan → Pembayaran untuk Midtrans) |
| 5 | Batas waktu bayar, checkout tamu, pendaftaran pelanggan, format nomor | Pengaturan → Toko → Pesanan & checkout |
| 6 | Pajak (bila toko memungut PPN) | Pengaturan → Toko → Pajak |
| 7 | Alamat asal kirim, ambil di toko, Biteship | Pengaturan → Pengiriman |
| 8 | Tarif ongkir per wilayah/berat | Menu **Tarif pengiriman** |
| 9 | Kategori | Katalog → Kategori |
| 10 | Merek (opsional) | Katalog → Merek |
| 11 | Atribut varian (bila ada produk bervariasi) | Katalog → Atribut |
| 12 | Produk, varian, gambar | Katalog → Produk |
| 13 | Stok awal & penyesuaian | Katalog → Stok |
| 14 | Batas stok menipis | Pengaturan → Toko → Stok |
| 15 | Struk & batas diskon kasir (bila memakai kasir) | Pengaturan → Toko → Kasir |
| 16 | Akun staf dan perannya | Menu Pengguna (lihat panduan umum) |

> Penting: modul **Pengiriman** aktif secara bawaan. Selama modul ini aktif, ongkir di checkout diambil dari
> menu **Tarif pengiriman** (sudah ada tarif awal "Reguler" Rp15.000/kg untuk semua wilayah, estimasi 2-5 hari),
> pilihan ambil di toko, dan Biteship. Card **Pengaturan → Toko → Pengiriman** (tarif tetap) hanya dipakai bila
> modul Pengiriman dinonaktifkan.

> Pesanan yang tidak dibayar dibatalkan otomatis oleh tugas terjadwal (setiap 5 menit). Pastikan cron/penjadwal
> server sudah berjalan (lihat bagian Sistem di [Panduan umum admin](00-general-admin.md)).

---

## 4. Panduan per menu

### 4.1 Dasbor

Dasbor admin menampilkan tiga widget toko (sesuai izin):

- **Penjualan toko**: Omzet hari ini (dan jumlah transaksi), perbandingan Kemarin, serta jumlah pesanan online
  **Menunggu bayar**, **Bukti transfer** yang belum diperiksa, **Perlu diproses** (status Dibayar), dan
  **Perlu dikirim** (status Diproses).
- **Omzet 14 hari**: grafik omzet harian.
- **Stok menipis (n)**: lima varian dengan stok terendah; bila tidak ada, tertulis "Semua stok aman."

### 4.2 Kategori

**Fungsi:** mengelompokkan produk. Kategori bisa bertingkat (punya induk).

Menambah kategori:

1. Buka **Katalog → Kategori**, klik **Tambah kategori**.
2. Isi **Nama**. Bila ini sub-kategori, pilih **Kategori induk**.
3. **Slug (alamat)** boleh dikosongkan, akan dibuat dari nama.
4. Isi **Deskripsi**, **Gambar**, **Urutan**, dan **Aktif** bila perlu, lalu simpan.

Aturan:

- Kategori yang **masih punya sub-kategori** atau **masih dipakai produk** tidak bisa dihapus.
- Kategori nonaktif tidak ditampilkan di situs.

### 4.3 Merek

**Fungsi:** merek produk (opsional), bisa dipakai pembeli untuk menyaring katalog.

1. **Katalog → Merek → Tambah merek**.
2. Isi **Nama**, **Slug (alamat)** (boleh kosong), dan **Logo**, lalu simpan.

Merek yang masih dipakai produk tidak bisa dihapus.

### 4.4 Atribut

**Fungsi:** sumbu varian seperti Warna atau Ukuran beserta nilainya. Wajib dibuat dulu sebelum mengatur
produk bervariasi.

1. **Katalog → Atribut → Tambah atribut**.
2. Isi **Nama** (mis. Ukuran). **Kode** boleh dikosongkan.
3. Isi **Nilai**, **satu nilai per baris** (mis. S, M, L, XL), atur **Urutan**, lalu simpan.

Aturan:

- Nilai yang **masih dipakai varian** tidak bisa dihapus dari daftar.
- Atribut yang masih dipakai produk tidak bisa dihapus.

### 4.5 Produk & varian

![Kelola produk](https://raw.githubusercontent.com/digitalku-apps/app-ecommerce/main/docs/screenshots/admin-produk.png)

**Fungsi:** katalog yang dipakai toko online dan kasir. Tiga tipe produk:

| Tipe | Kapan dipakai |
|---|---|
| **Sederhana** | Satu harga dan satu stok. |
| **Bervariasi** | Beberapa varian (mis. warna × ukuran), masing-masing punya SKU, harga, dan stok sendiri. |
| **Digital** | File atau tautan yang diunduh pembeli setelah membayar. Stok tidak dihitung. |

**Menambah produk sederhana atau digital**

1. Buka **Katalog → Produk**, klik **Tambah produk**.
2. Pilih **Tipe**.
3. Isi **Nama produk**, **Kategori** (boleh lebih dari satu), **Merek**.
4. Isi **SKU** (boleh kosong, dibuat dari nama), **Harga**. Untuk produk sederhana isi juga **Berat (gram)**
   (untuk ongkir) dan **Stok awal**.
5. Isi **Ringkasan**, **Deskripsi**, **Gambar utama** (JPG/PNG/WebP, maks. 3 MB).
6. Pilih **Status**: **Draf** (belum tampil), **Terbit** (tampil di situs), atau **Arsip**.
   Aktifkan **Produk unggulan** agar ditonjolkan di beranda.
7. Simpan. Anda langsung dibawa ke halaman produk.

**Menambah produk bervariasi**

1. Buat produk dengan Tipe **Bervariasi** (langkah di atas; kolom SKU/harga/stok tidak muncul).
2. Di halaman produk, card **Atur varian**: centang nilai atribut yang dijual (mis. Merah, Biru; S, M, L).
3. Klik **Buat / perbarui varian**. Satu varian dibuat untuk setiap kombinasi.
4. Di card **Varian**, klik **Ubah data** pada setiap varian untuk mengisi **SKU**, **Barcode**, **Harga**,
   **Harga coret**, **Harga modal**, **Berat (gram)**, dimensi, **Kelola stok**, **Tetap bisa dipesan saat habis**, dan **Aktif**.
5. Isi stok tiap varian dengan tombol **Ubah stok** (lihat 4.6).

Aturan varian:

- Maksimal **200 kombinasi** per produk.
- Varian baru menyalin harga dari varian pertama yang sudah ada. Pada pembuatan pertama harganya **Rp0**,
  jadi selalu periksa harga setelah membuat varian.
- Kombinasi yang tidak lagi dicentang akan **dihapus**, atau **dinonaktifkan** bila varian itu sudah punya riwayat stok.
- **Harga coret** harus lebih tinggi dari harga. **Harga modal** hanya untuk laporan, tidak tampil ke pembeli.
- **Barcode** dipakai untuk scan di kasir. SKU dan barcode harus unik.
- Matikan **Kelola stok** untuk barang yang stoknya tidak dihitung (tampil "∞"). **Tetap bisa dipesan saat habis**
  membuat stok boleh minus (pre-order).

**Halaman produk** juga berisi:

- Ringkasan harga, stok, jumlah **Varian aktif**, dan status.
- **Galeri**: unggah hingga 12 gambar tambahan, **Jadikan utama**, atau **Hapus**.
- **File unduhan** (khusus produk digital): unggah **File** (disimpan privat, maks. 50 MB) **atau** isi
  **tautan**, lalu **Batas unduh** (kosong = tanpa batas) dan **Masa berlaku (hari)** (kosong = selamanya).
  Batas unduh dikalikan jumlah yang dibeli; masa berlaku dihitung sejak pesanan dibayar.
- **Perubahan stok terakhir** (10 terakhir) dengan tautan ke Riwayat stok.
- Tombol **Ubah produk** di kanan atas untuk mengubah nama, slug, kategori, deskripsi, gambar, dan status.

Tips:

- Di daftar produk, gunakan filter **Status**, **Tipe**, **Kategori**, dan **Merek**.
- Produk yang dihapus tidak hilang dari pesanan lama; pesanan menyimpan salinan nama, SKU, dan harga.

### 4.6 Stok

![Stok per varian](https://raw.githubusercontent.com/digitalku-apps/app-ecommerce/main/docs/screenshots/admin-stok.png)

**Fungsi:** melihat dan mengubah stok setiap varian. Stok **hanya berubah lewat pencatatan**, tidak bisa
diketik langsung, sehingga setiap perubahan punya jejak.

Kolom **Kondisi**: **Habis** (stok 0 atau kurang), **Menipis** (sama dengan atau di bawah batas stok menipis),
**Aman**, atau **Tidak dikelola**.

Mengubah stok:

1. Buka **Katalog → Stok**. Saring dengan **Kondisi**, **Kategori**, atau **Aktif** bila perlu.
2. Klik **Ubah stok** pada baris varian.
3. Pilih **Jenis**:
   - **Masuk**: barang datang, isi **Jumlah**.
   - **Keluar**: barang rusak/hilang/dipakai, isi **Jumlah**.
   - **Penyesuaian** (stok opname): isi **Jumlah fisik** hasil hitung di gudang. Sistem mencatat selisihnya.
4. Isi **Catatan** (mis. nomor surat jalan), lalu simpan.

Aturan:

- Stok tidak bisa dikurangi di bawah nol, kecuali varian diizinkan **Tetap bisa dipesan saat habis**
  (pesan: "Stok … tidak cukup").
- Pesanan online **langsung memesan stok** saat dibuat. Stok kembali bila pesanan dibatalkan, kedaluwarsa,
  atau dikembalikan.
- Notifikasi stok menipis dikirim **sekali**, saat stok turun melewati batas (lihat bagian 8).

### 4.7 Riwayat stok

**Katalog → Riwayat stok** menampilkan semua perubahan stok: **Waktu**, SKU, produk, **Jenis**
(Stok awal, Masuk, Keluar, Penyesuaian, Penjualan, Retur, Pesanan batal), **Jumlah**, **Stok setelah**,
**Catatan**, dan **Oleh**. Riwayat **tidak bisa diubah atau dihapus**. Saring dengan Jenis, SKU, atau tanggal;
ekspor bila punya izin ekspor stok.

### 4.8 Pesanan

**Fungsi:** semua pesanan, baik dari toko online maupun kasir, terbaru di atas.

Daftar pesanan bisa disaring menurut **Status**, **Kanal** (Toko online / Kasir), **Pembayaran**, tanggal,
dan **Bukti menunggu** (ada transfer yang perlu diperiksa). Klik nomor atau **Buka** untuk melihat detail.

**Status pesanan**

| Status | Arti | Bisa diubah ke |
|---|---|---|
| Menunggu pembayaran | Pesanan dibuat, belum lunas. Stok sudah dipesan. | Dibayar, Dibatalkan (Kedaluwarsa hanya oleh sistem) |
| Dibayar | Pembayaran diterima. | Diproses, Dibatalkan, Selesai (hanya pesanan tanpa pengiriman) |
| Diproses | Sedang disiapkan/dikemas. | Dikirim, Dibatalkan, Selesai (hanya pesanan tanpa pengiriman) |
| Dikirim | Paket sudah diserahkan ke kurir. | Selesai, Dikembalikan |
| Selesai | Pesanan tuntas. | Dikembalikan |
| Dibatalkan / Kedaluwarsa / Dikembalikan | Status akhir. Stok dikembalikan. | — |

Aturan status:

- Hanya status berikutnya yang sah yang muncul di pilihan **Status baru**.
- Pesanan yang dikirim ke alamat harus melewati **Dikirim** sebelum **Selesai**. Pesanan **ambil di toko**
  dan pesanan berisi produk digital saja tidak perlu dikirim.
- Mengubah ke **Dikirim** pada pesanan yang punya alamat **wajib mengisi Nomor resi**.
- Pesanan yang hanya berisi produk digital otomatis menjadi **Selesai** begitu dibayar.
- Pesanan **COD** langsung berstatus **Diproses** saat dibuat; dianggap lunas ketika ditandai **Selesai**.
- **Dibatalkan** dan **Dikembalikan** mengembalikan stok; pembatalan/kedaluwarsa juga mengembalikan jatah kupon.
  Pengembalian uang ke pembeli dilakukan **manual** di luar sistem.

**Halaman detail pesanan** berisi:

- Ringkasan **Status**, **Total**, **Dibayar**, **Pembayaran**.
- **Rincian** barang, ongkos kirim, diskon (dengan kode kupon), pajak, total.
- **Bukti transfer** (pesanan transfer), **Status pembayaran online** (pesanan online), atau card **Kasir**
  (transaksi kasir, dengan tautan **Cetak struk**).
- **Riwayat** setiap perubahan status, siapa pelakunya (pembeli, admin, sistem), dan catatannya.
- **Ubah status**, **Pembeli** (tautan ke data pelanggan bila terdaftar), **Pengiriman** (alamat, berat, resi,
  pelacakan), dan **Catatan internal**.
- Tombol **Unduh invoice (PDF)** di kanan atas.

**Memverifikasi bukti transfer**

1. Saring **Bukti menunggu** di daftar pesanan, lalu buka pesanannya.
2. Di card **Bukti transfer**, klik **Lihat bukti** untuk mengunduh foto/PDF.
3. Cocokkan dengan **mutasi rekening**: nama pengirim, jumlah, tanggal. Bila jumlah tidak sama dengan
   tagihan, muncul tanda **Berbeda dari tagihan**.
4. Klik **Terima** (konfirmasi) bila sesuai. Pesanan menjadi **Dibayar**.
5. Bila tidak sesuai, isi **Alasan penolakan** lalu klik **Tolak**. Pembeli mendapat email dan bisa mengunggah ulang.

**Mengirim pesanan dan mengisi resi**

1. Buka pesanan berstatus **Dibayar**, pilih **Status baru: Diproses**, klik **Simpan status**.
2. Setelah paket siap, pilih **Dikirim**, isi **Nomor resi**, lalu **Simpan status**.
3. Bila memakai Biteship dan kurirnya mendukung, tombol **Buat resi otomatis** muncul di card Pengiriman.
   Tombol ini memesan pengiriman ke kurir (biaya ditagihkan oleh penyedia pengiriman) dan mengisi resi.
4. Bila resi bisa dilacak, card Pengiriman menampilkan **Lacak kiriman**.
5. Setelah paket diterima, ubah ke **Selesai**.

Tips:

- **Catatan untuk pembeli** saat mengubah status ikut dikirim di email pemberitahuan.
- **Catatan internal** hanya terlihat oleh staf; resi juga bisa disimpan/dikoreksi dari card ini.

### 4.9 Pelanggan

**Fungsi:** daftar akun pembeli yang terdaftar di situs.

- Kolom: Nama, Email, Telepon, status verifikasi email, Status (Aktif/Nonaktif), jumlah Alamat,
  Login terakhir, Terdaftar. Saring menurut status dan verifikasi.
- **Buka** menampilkan ringkasan **Jumlah pesanan**, **Total belanja**, **Rata-rata belanja**, **Pesanan terakhir**
  (dihitung dari pesanan yang sudah dibayar, termasuk kasir), 20 pesanan terbaru, alamat, wishlist, dan unduhan.
- **Nonaktifkan** memblokir login pelanggan; pesanan dan data lain tetap tersimpan. **Aktifkan** membukanya lagi.
- Ekspor daftar pelanggan bila punya izin ekspor. Gunakan untuk pemasaran hanya sesuai izin pelanggan.

### 4.10 Kupon

**Fungsi:** kode promo untuk potongan harga atau gratis ongkir. Satu kupon per pesanan, hanya di toko online
(kasir tidak memakai kupon).

1. **Penjualan → Kupon → Kupon baru**.
2. Isi **Kode kupon** (huruf, angka, `-`, `_`; disimpan huruf besar) dan **Keterangan** (tampil ke pembeli).
3. Pilih **Jenis**:
   - **Persen**: isi **Nilai** 1–100; batasi dengan **Maksimal potongan** bila perlu.
   - **Nominal**: isi **Nilai** dalam rupiah.
   - **Gratis ongkir**: menanggung ongkir; **Maksimal potongan** = batas ongkir yang ditanggung.
4. Opsional: **Minimal belanja**, **Hanya produk**, **Hanya kategori** (termasuk subkategori),
   **Kecuali produk**, **Kecuali kategori**, **Batas pemakaian total**, **Batas per pelanggan**,
   **Mulai berlaku**, **Berakhir**.
5. Pastikan **Aktif** menyala, lalu simpan.

Aturan:

- Minimal belanja dihitung **hanya dari produk yang berlaku**.
- Batas per pelanggan dihitung per akun, atau per email untuk tamu.
- Pesanan batal/kedaluwarsa mengembalikan jatah pemakaian.
- Kupon gratis ongkir hanya untuk pesanan yang dikirim (bukan ambil di toko).
- Kupon yang **sudah dipakai** tidak bisa dihapus; nonaktifkan saja.
- Kolom Status: **Aktif**, **Nonaktif**, **Terjadwal** (belum mulai), **Berakhir**.

### 4.11 Pajak

Pajak diatur di **Pengaturan → Toko → Pajak** (lihat bagian 7). Satu tarif berlaku untuk semua produk,
di toko online maupun kasir. Setiap pesanan menyimpan tarif saat dibuat, jadi mengubah tarif tidak mengubah
pesanan lama. Baris pajak tampil di checkout, invoice, struk, dan detail pesanan, mis. "PPN 11% (termasuk)".

### 4.12 Kasir

**Fungsi:** layar penuh untuk penjualan langsung, dioptimalkan untuk keyboard, scanner barcode, dan layar sentuh.
Buka dari menu **Penjualan → Kasir**. Tombol panah di kiri atas (**Kembali ke admin**) kembali ke halaman Pesanan.

**Membuka shift**

1. Hitung uang di laci sebagai modal.
2. Isi **Kas awal**, klik **Buka shift**. Setiap pengguna hanya bisa punya satu shift terbuka.

**Melakukan transaksi**

1. Scan barcode atau ketik nama/SKU di kolom cari lalu tekan **Enter**. Barcode/SKU yang persis langsung masuk
   keranjang; bila hasil pencarian hanya satu, juga langsung masuk. Atau klik kartu produk di hasil pencarian.
2. Ubah jumlah dengan tombol − / + atau ketik angkanya; klik ✕ untuk menghapus baris.
3. Opsional: isi **Diskon** per baris dan/atau **Diskon total** (rupiah).
4. Opsional: cari pelanggan terdaftar (nama/email/telepon). Tanpa pelanggan, transaksi atas nama "Pelanggan umum".
5. Isi pembayaran: pilih metode (**Tunai**, **QRIS**, **Transfer bank**, **Kartu debit/kredit**) dan jumlahnya.
   **Uang pas** mengisi tunai sebesar total. **+ Metode lain** menambah baris untuk pembayaran campuran.
   Untuk non-tunai bisa diisi **Referensi** (mis. nomor approval).
6. Periksa **Kembalian** (atau **Kurang** bila belum cukup), isi catatan bila perlu, klik **Bayar (F9)**.
7. Jendela struk terbuka dan dialog cetak muncul otomatis.

Pintasan: **F2** = cari, **Enter** = tambah, **F9** = bayar.

Aturan:

- Pembayaran non-tunai tidak boleh melebihi total; **kembalian hanya dari tunai**.
- Diskon (baris + total) dibatasi **Batas diskon kasir (%)** dari subtotal, kecuali peran dengan izin diskon bebas.
- Pembayaran QRIS/kartu/transfer di kasir **hanya dicatat**, tidak diproses lewat gateway.
- Transaksi kasir tercatat sebagai pesanan kanal **Kasir** berstatus **Selesai**, bernomor sesuai format kasir
  (bawaan `POS/{Ymd}/{urut}`), dan langsung mengurangi stok.

**Riwayat & cetak ulang struk:** tombol **Riwayat** menampilkan 30 transaksi terakhir shift ini dengan tautan **Cetak**.
Struk juga bisa dicetak ulang dari detail pesanan (card Kasir → **Cetak struk**).

**Kas masuk/keluar:** tombol **Kas**, pilih **Kas masuk**, **Kas keluar**, atau **Setor kas**, isi **Jumlah** dan
**Catatan**, klik **Simpan**. Kas keluar dan setor tidak boleh melebihi kas yang seharusnya ada di laci.

**Retur** (bila punya izin retur):

1. Klik **Retur**, ketik nomor transaksi (POS/...), klik **Cari**.
2. Isi jumlah yang diretur per barang (maksimal sisa yang belum diretur).
3. Pilih metode pengembalian uang dan isi **Alasan retur**, klik **Simpan retur**.

Aturan retur: hanya untuk transaksi kasir berstatus Selesai; stok kembali; nilai retur dihitung proporsional
(termasuk diskon); retur tunai keluar dari laci shift Anda (harus cukup). Bila semua barang diretur, transaksi
menjadi **Dikembalikan**.

**Menutup shift**

1. Klik **Tutup shift**. Tampil ringkasan: Kas awal, Transaksi, total per metode, Kembalian, gerak kas, dan **Kas seharusnya**.
2. Hitung uang di laci, isi **Kas fisik dihitung**, tambahkan catatan bila ada selisih.
3. Klik **Tutup shift** dan konfirmasi. Sistem menampilkan **Selisih kas**. Penjualan berikutnya perlu shift baru.

### 4.13 Laporan

**Fungsi:** **Laporan toko → Laporan** berisi enam tab: **Penjualan**, **Produk**, **Kategori**, **Kupon**,
**Kas per shift**, **Stok**.

1. Pilih periode dengan **Dari**/**Sampai** atau tombol cepat **Hari ini**, **7 hari**, **30 hari**, **Bulan ini**, **Bulan lalu**.
2. Pilih **Kanal**: Semua kanal, Toko online, atau Kasir.
3. Buka tab yang diinginkan. **Ekspor XLSX** mengunduh tab yang sedang dibuka (butuh izin ekspor laporan).

Cara hitung:

- Dihitung dari pesanan yang sudah dibayar (Dibayar sampai Selesai) menurut **tanggal pesanan**.
  Pesanan batal, kedaluwarsa, belum dibayar, dan yang dikembalikan penuh tidak dihitung.
- **Omzet bersih** = omzet − retur kasir.
- Tab Produk: produk terlaris menurut omzet setelah retur. Tab Kategori: produk di beberapa kategori dihitung di setiap kategorinya.
- Tab Kas per shift: shift yang dibuka pada periode itu beserta selisih kas.
- Tab Stok: kondisi stok **saat ini** dan nilai stok berdasarkan harga modal.
- Periode bawaan 30 hari terakhir, maksimal satu tahun.

### 4.14 Transaksi pembayaran (modul Pembayaran)

**Fungsi:** daftar semua pembayaran online lewat Midtrans: Waktu, Order ID, Jenis (pesanan toko tampil sebagai
"Pesanan toko"), Jumlah, Status (Menunggu, Lunas, Kedaluwarsa, Gagal, dan lain-lain), Metode.

- Buka detail untuk melihat rincian, riwayat status, dan notifikasi terakhir dari Midtrans.
- **Cek ulang status** menanyakan status terbaru ke Midtrans dan menerapkannya. Begitu lunas, pesanan otomatis
  menjadi **Dibayar**.
- Kunci dan mode Midtrans diatur di **Pengaturan → Pembayaran** (bagian 7).

### 4.15 Tarif pengiriman (modul Pengiriman)

**Fungsi:** tarif toko sendiri per wilayah dan berat, dipakai selama modul Pengiriman aktif.

1. Buka menu **Tarif pengiriman**, klik **Tambah tarif**.
2. Isi **Nama layanan** (tampil ke pembeli, mis. "Reguler") dan **Kode layanan** (huruf kecil/angka/tanda hubung).
3. Pilih **Provinsi** dan **Kabupaten/kota** (kosongkan untuk semua wilayah atau seluruh provinsi).
4. Isi **Biaya tetap**, **Biaya per kg** (berat dibulatkan ke atas per kg, minimal 1 kg), **Gratis mulai belanja**
   (kosongkan bila tidak ada), **Estimasi**, **Urutan**, dan **Aktif**.

Aturan: tarif dengan **kode sama** dianggap satu layanan untuk zona berbeda; untuk satu kode, yang dipakai adalah
zona **paling spesifik** yang cocok (kota → provinsi → semua wilayah). Contoh: kode `reguler` untuk semua wilayah
Rp20.000/kg, plus kode `reguler` khusus kota Anda Rp8.000/kg.

---

## 5. Alur kerja utama

### 5.1 Pesanan online dengan transfer manual

1. Pembeli checkout memilih **Transfer bank**. Pesanan dibuat dengan status **Menunggu pembayaran**,
   stok dipesan, pembeli menerima email berisi daftar rekening dan batas waktu bayar.
2. Staf menerima notifikasi **Pesanan baru masuk**.
3. Pembeli transfer, lalu di halaman pesanan mengisi form **Unggah bukti transfer** dan klik **Kirim bukti**.
4. Staf menerima notifikasi **Bukti transfer masuk**, memeriksa mutasi rekening, lalu **Terima** atau **Tolak** (4.8).
5. Setelah **Dibayar**: ubah ke **Diproses** → **Dikirim** (isi resi) → **Selesai**. Pembeli mendapat email di setiap perubahan.
6. Bila pembeli tidak membayar sampai batas waktu, pesanan otomatis menjadi **Kedaluwarsa** dan stok dilepas.
   Pesanan yang buktinya **masih diperiksa** tidak dikedaluwarsakan.

### 5.2 Pesanan online dengan pembayaran online (Midtrans)

1. Pembeli memilih **Bayar online (VA, QRIS, e-wallet, kartu)** lalu **Buat pesanan**; ia langsung diarahkan ke halaman Midtrans.
2. Bila halaman pembayaran gagal dibuka, pembeli kembali ke halaman pesanan dan bisa menekan **Bayar sekarang** nanti.
3. Setelah lunas, status otomatis menjadi **Dibayar** dan staf menerima notifikasi **Pembayaran online masuk**.
4. Lanjutkan seperti alur transfer: Diproses → Dikirim → Selesai.
5. Bila uang masuk **setelah** pesanan kedaluwarsa/dibatalkan, sistem mencatatnya di riwayat pesanan dan
   memberi tahu staf ("perlu ditindaklanjuti"). Kembalikan dana atau proses manual.

### 5.3 Pesanan COD dan ambil di toko

- **COD**: pesanan langsung **Diproses**; kirim (Dikirim + resi) lalu **Selesai** saat uang diterima.
- **Ambil di toko**: tanpa ongkir dan tanpa alamat. Setelah dibayar, ubah ke **Diproses**, lalu **Selesai** saat diambil.

### 5.4 Penjualan di kasir

Buka shift → scan barang → diskon (bila perlu) → bayar → cetak struk → ulangi → tutup shift dengan hitung kas (4.12).

### 5.5 Retur

- **Transaksi kasir**: lakukan dari layar Kasir → **Retur** (4.12). Stok kembali dan uang keluar tercatat di shift.
- **Pesanan online**: manajer mengubah status menjadi **Dikembalikan** (dari Dikirim atau Selesai). Stok kembali otomatis;
  pengembalian uang ke pembeli dilakukan manual. Untuk pesanan yang belum dikirim, gunakan **Dibatalkan**.

### 5.6 Stok menipis

1. Saat stok varian turun ke batas **Batas stok menipis** atau di bawahnya, staf yang mengelola stok menerima
   notifikasi **Stok menipis** (atau "Stok habis").
2. Widget **Stok menipis** di dasbor menampilkan daftarnya; di **Katalog → Stok**, saring **Kondisi: Menipis/Habis**.
3. Setelah barang datang, catat **Ubah stok → Masuk**.

---

## 6. Sisi pembeli di situs

![Beranda toko (theme Classic)](https://raw.githubusercontent.com/digitalku-apps/app-ecommerce/main/docs/screenshots/home.png)

### 6.1 Menjelajah produk

- **Beranda**: produk unggulan, produk terbaru, kategori.
- **Produk** (katalog): cari, **Urutkan** (Terbaru, Harga terendah, Harga tertinggi, Nama A–Z), dan **Filter**
  merek, harga Min/Maks, **Hanya yang tersedia**.
- Halaman kategori menampilkan produk di kategori itu.

![Katalog dengan filter](https://raw.githubusercontent.com/digitalku-apps/app-ecommerce/main/docs/screenshots/katalog.png)

- Halaman produk: galeri, harga (dan harga coret), **Pilih varian**, **Jumlah**, **Tambah ke keranjang**,
  **Simpan ke wishlist**, deskripsi, produk terkait.

![Halaman produk](https://raw.githubusercontent.com/digitalku-apps/app-ecommerce/main/docs/screenshots/produk.png)

### 6.2 Daftar dan masuk

1. Klik **Daftar**, isi Nama lengkap, Email, Nomor HP, Password, centang persetujuan syarat & ketentuan.
2. Buka email dan klik **Verifikasi email**. Halaman akun, wishlist, dan unduhan baru bisa dibuka setelah email terverifikasi.
3. Masuk lewat **Masuk**. Lupa password: **Lupa password** → **Kirim tautan** → buat password baru.

Catatan:

- Pendaftaran bisa dimatikan toko (Pengaturan → Toko → Pesanan & checkout).
- Setelah email diverifikasi, pesanan lama yang dibuat sebagai tamu dengan email yang sama otomatis masuk ke akun.
- Isi keranjang sebagai tamu digabung ke akun saat masuk.
- Di **Akun saya** pembeli bisa mengubah profil (mengubah email perlu verifikasi ulang), **Ganti password**,
  mengelola alamat (maksimal 20, satu **Alamat utama**), dan **Hapus akun**.

### 6.3 Keranjang dan checkout

1. Di **Keranjang**, ubah jumlah lalu **Perbarui keranjang**, atau **Hapus** barang. Klik **Lanjut ke checkout**.
2. Isi **Data pembeli** (nama, email untuk tamu, nomor HP).
3. **Pengiriman**: isi **Alamat pengiriman** (atau pilih alamat tersimpan), tekan **Hitung ongkir** untuk melihat
   pilihan kurir dan tarif, lalu pilih salah satu. Pilihan ambil di toko tidak butuh alamat.
4. **Kupon**: ketik kode lalu **Pakai**; **Lepas** untuk membatalkan.
5. Pilih **Pembayaran**: Transfer bank, Bayar di tempat (COD), atau Bayar online (yang tersedia sesuai pengaturan toko).
6. Isi **Catatan untuk penjual** bila perlu, periksa **Ringkasan pesanan**, klik **Buat pesanan**.
7. Halaman pesanan terbuka. **Simpan alamat halaman ini**: siapa pun yang punya tautannya dapat melihat pesanan.

Bila checkout tamu dimatikan, pembeli diminta masuk atau daftar dulu. Harga, ongkir, diskon, dan pajak dihitung
ulang oleh sistem saat pesanan dibuat.

### 6.4 Halaman pesanan dan cek pesanan

Halaman pesanan menampilkan status, rincian, riwayat, resi & pelacakan, serta tombol sesuai keadaan:

- **Cara bayar** dan form **Unggah bukti transfer** (pesanan transfer yang menunggu pembayaran). Bukti berupa foto/PDF
  maks. 4 MB; bukti berikutnya baru bisa dikirim setelah bukti sebelumnya diperiksa.
- **Bayar sekarang** (pesanan online yang belum lunas dan belum lewat batas waktu).
- **Batalkan pesanan**: hanya selama status masih **Menunggu pembayaran**.
- **Unduh invoice (PDF)**.
- Daftar **Unduhan** untuk produk digital yang sudah dibayar.

Kehilangan tautan? Buka **Cek pesanan**, isi **Nomor pesanan** dan email yang dipakai saat memesan.
Pembeli yang punya akun juga bisa membuka **Akun saya → Pesanan**.

### 6.5 Wishlist dan unduhan

- **Wishlist**: klik **Simpan ke wishlist** di halaman produk; lihat di **Akun saya → Wishlist**. Hanya untuk pembeli yang masuk.
- **Unduhan**: **Akun saya → Unduhan** (atau halaman pesanan) berisi tombol **Unduh** dengan sisa kuota dan masa berlaku.
  Status bisa **Batas unduh habis**, **Masa unduh berakhir**, atau **Tidak tersedia** (pesanan belum dibayar,
  dibatalkan, atau file sudah dihapus).

### 6.6 Pilihan tampilan (theme)

Ada tiga theme, bisa dipilih saat instalasi atau diganti kapan saja di **Pengaturan → Tampilan**:

| Theme | Gaya |
|---|---|
| **Klasik** (`classic`) | Toko serba ada: bar atas gelap, kolom cari besar, bar kategori berwarna brand, kartu berbingkai. |
| **Modern** (`modern`) | Header lengket, hero bergradasi warna brand, kontrol membulat, kartu dengan bayangan lembut. |
| **Minimal** (`minimal`) | Hitam-putih dan lapang, nama toko di tengah, garis tipis, tipografi besar. |
| **Atelier** (`atelier`) | Fashion: nama toko di tengah, judul serif raksasa bersanding satu produk potret, kategori sebagai indeks tipografis, foto tegak tanpa bingkai. Porselen, aubergine, oxblood. |
| **Voltage** (`voltage`) | Teknologi dan gadget: header gelap dengan kolom cari lebar, hero menyorot satu produk di atas kertas grid, kategori sebagai bilah filter, kartu bergaya lembar spesifikasi. Grafit, biru sinyal, amber. |
| **Pasar** (`pasar`) | Makanan dan kebutuhan harian: hero hijau bergaya stiker, kategori lingkaran foto, harga di label kuning pada tiap foto. Hijau daun, cabai, kunyit. |
| **Bloom** (`bloom`) | Kecantikan dan perawatan kulit: pastel lembut, produk unggulan dalam bingkai lengkung, kategori pil berwarna, kartu berbentuk lengkung dengan teks di tengah. Plum, murbei, sage. |
| **Nest** (`nest`) | Rumah dan furnitur: hero ruang pamer dengan label ala galeri, kategori ubin ruangan, kartu lanskap dengan deskripsi singkat. Beton, kenari, kuningan. |

Opsi yang sama di semua theme: **Judul hero**, **Slogan hero**, **Gambar hero** (rasio 4:3 disarankan),
**Tampilkan keunggulan toko**, **Tampilkan bar pengumuman**, dan **Teks pengumuman**. Semua theme mendukung tampilan ponsel.

![Tampilan ponsel](https://raw.githubusercontent.com/digitalku-apps/app-ecommerce/main/docs/screenshots/mobile.png)

---

## 7. Pengaturan khusus toko

### 7.1 Pengaturan → Toko

Butuh izin "Pengaturan toko" (bawaan: manajer toko, admin).

| Card | Isian | Arti |
|---|---|---|
| **Kontak toko** | Nomor WhatsApp, Jam buka | WhatsApp untuk tombol **Chat WhatsApp** di situs (mis. +6281234567890). Jam buka satu baris per hari/rentang. Nama, alamat, telepon, email diambil dari Umum → Identitas. |
| **Pesanan & checkout** | Batas waktu bayar (jam) | Bawaan 24 (1–720). Pesanan belum dibayar setelah batas ini dibatalkan otomatis (Kedaluwarsa) dan stoknya dilepas. |
| | Izinkan checkout tamu | Bawaan aktif. Pembeli bisa memesan tanpa akun. |
| | Izinkan pelanggan mendaftar | Bawaan aktif. Pembeli bisa membuat akun sendiri (dengan verifikasi email). |
| | Format nomor pesanan | Bawaan `INV/{Ymd}/{urut}`. `{Ymd}` = tanggal, `{urut}` = nomor urut harian (wajib ada). |
| **Pembayaran** | Rekening transfer | Satu rekening per baris, mis. "BCA 1234567890 a.n. Toko Contoh". **Kosongkan untuk mematikan transfer manual.** |
| | Bayar di tempat (COD) | Bawaan mati. Pesanan COD langsung diproses. |
| | Pembayaran online | Bawaan aktif, tetapi hanya muncul di checkout bila modul Pembayaran aktif dan Midtrans sudah diatur. |
| **Pajak** | Kenakan pajak, Nama pajak, Tarif (%) | Bawaan mati; nama "PPN", tarif 11 (boleh desimal). |
| | Harga produk sudah termasuk pajak | Aktif: pajak ditampilkan tanpa menambah total. Nonaktif: pajak ditambahkan di atas harga. |
| | Ongkir ikut dikenai pajak | Bila aktif, ongkir (setelah potongan) masuk dasar pajak. |
| **Kasir** | Format nomor transaksi kasir | Bawaan `POS/{Ymd}/{urut}`. |
| | Batas diskon kasir (%) | Bawaan 10, dari subtotal. Peran dengan izin diskon bebas tidak dibatasi. |
| | Lebar kertas struk | 58 mm atau 80 mm. |
| | Logo di struk | Memakai logo dokumen dari Branding. |
| | Teks atas struk, Teks bawah struk | Mis. alamat, ucapan terima kasih, kebijakan retur. |
| **Pengiriman** | Kirim ke alamat (tarif tetap), Tarif tetap (Rp), Gratis ongkir mulai (Rp), Ambil di toko | **Hanya dipakai bila modul Pengiriman tidak aktif.** Tarif tetap per pesanan (bawaan Rp15.000); gratis ongkir 0 = tidak ada. |
| **Stok** | Batas stok menipis | Bawaan 5. Varian dengan stok sama dengan atau di bawah angka ini ditandai menipis. |

### 7.2 Pengaturan → Pembayaran (Midtrans)

Card **Midtrans**: **Aktifkan pembayaran online**, **Mode** (Sandbox untuk uji coba, Production untuk uang sungguhan),
**Merchant ID**, **Client key**, **Server key**, **Batas waktu bayar (jam)**, dan **Metode pembayaran yang diizinkan**
(kosong = semua metode yang aktif di akun Midtrans).

- Kunci diambil dari dashboard Midtrans dan **diisi di Pengaturan**; server key disimpan terenkripsi dan tidak ditampilkan lagi.
- Salin **URL notifikasi** yang tampil di card ke dashboard Midtrans agar status pembayaran diperbarui otomatis.
- Samakan batas waktu bayar Midtrans dengan **Batas waktu bayar (jam)** di Pesanan & checkout agar tidak membingungkan pembeli.

### 7.3 Pengaturan → Pengiriman

| Card | Isian |
|---|---|
| **Alamat asal** | Nama pengirim, Telepon pengirim, Alamat, Provinsi, Kabupaten/kota, Kecamatan, Kode pos (5 digit, wajib untuk Biteship). |
| **Tarif toko** | **Tawarkan ambil di toko** (tanpa ongkir dan alamat) dan **Nama pilihan ambil di toko**. Tarif per zona diatur di menu **Tarif pengiriman**. |
| **Biteship** | **Aktifkan Biteship**, **API key** (diisi di Pengaturan, disimpan terenkripsi; kunci uji = mode sandbox), **Kurir yang ditampilkan** (kode dipisah koma, bawaan jne,jnt,sicepat,anteraja,pos). |
| **Umum** | **Tambahan ongkir kurir (Rp)**: ditambahkan ke setiap tarif kurir Biteship (bukan tarif toko), mis. biaya kemasan. |

### 7.4 Pengaturan terkait lainnya

- **Umum → Identitas**: nama, alamat, telepon, email toko (tampil di situs, invoice, struk).
- **Branding**: logo dan warna brand (dipakai theme, invoice, struk).
- **Tampilan**: theme toko dan opsinya (6.6).
- **Email**: SMTP agar email ke pembeli dan staf terkirim.

---

## 8. Notifikasi

### 8.1 Untuk staf (di aplikasi dan/atau email)

| Jenis | Kapan | Penerima (bawaan) |
|---|---|---|
| **Pesanan baru masuk** | Pesanan online dibuat | Pengguna yang boleh mengubah pesanan: admin, manajer toko, staf gudang, layanan pelanggan |
| **Bukti transfer masuk** | Pembeli mengunggah bukti | Sama seperti di atas |
| **Pembayaran online masuk** | Midtrans melaporkan lunas (termasuk peringatan bila terlambat) | Sama seperti di atas |
| **Stok menipis** | Stok varian turun melewati batas menipis (judul "Stok habis" bila sudah habis) | Pengguna yang boleh mengubah stok: admin, manajer toko, staf gudang |

Kanal pengiriman (lonceng di aplikasi atau email) mengikuti pengaturan notifikasi; lihat
[Panduan umum admin](00-general-admin.md).

### 8.2 Untuk pembeli (email)

- **Pesanan :nomor diterima**: saat pesanan dibuat, berisi daftar barang, total, dan (untuk transfer) rekening serta batas waktu.
- **Pesanan :nomor: (status)**: setiap status berubah (Dibayar, Diproses, Dikirim dengan nomor resi, Selesai,
  Dibatalkan, Kedaluwarsa, Dikembalikan), termasuk catatan dari staf.
- Pemberitahuan **bukti transfer ditolak** beserta alasannya.
- **Verifikasi email akun** dan **Reset password akun**.

Email pesanan hanya untuk pesanan toko online yang punya email; transaksi kasir tidak mengirim email.

---

## 9. FAQ & masalah umum

**Pembeli melihat "Metode pembayaran belum tersedia. Hubungi toko."**
Tidak ada metode aktif. Isi **Rekening transfer**, atau nyalakan **COD**, atau aktifkan Midtrans
(Pengaturan → Pembayaran) dan **Pembayaran online** di Pengaturan → Toko → Pembayaran.

**Pilihan "Bayar online" tidak muncul.**
Pastikan modul Pembayaran aktif, **Aktifkan pembayaran online** menyala, server key sudah diisi, dan
**Pembayaran online** di card Toko → Pembayaran menyala.

**Ongkir tidak muncul atau muncul "Pilih metode pengiriman yang tersedia."**
Pembeli harus mengisi alamat lalu menekan **Hitung ongkir**. Periksa menu **Tarif pengiriman**: ada tarif aktif
untuk wilayah itu (atau untuk semua wilayah)? Aktifkan juga ambil di toko atau Biteship bila perlu.

**Saya mengubah tarif di Pengaturan → Toko → Pengiriman tetapi checkout tidak berubah.**
Card itu hanya berlaku bila modul Pengiriman dinonaktifkan. Selama modul aktif, ubah tarif di menu **Tarif pengiriman**.

**Pesanan tidak pernah kedaluwarsa otomatis.**
Tugas terjadwal belum berjalan. Pastikan cron server memanggil penjadwal (lihat panduan umum, bagian Sistem).
Pesanan dengan bukti transfer yang masih diperiksa memang ditahan sampai diperiksa.

**Email ke pembeli tidak terkirim.**
Periksa Pengaturan → Email (SMTP). Kegagalan email tidak membatalkan pesanan.

**Pembeli kehilangan tautan pesanan.**
Arahkan ke **Cek pesanan** dengan nomor pesanan dan email.

**Pelanggan tidak bisa masuk.**
Akun mungkin **Nonaktif** (aktifkan di menu Pelanggan), atau email/password salah. Pelanggan yang belum
verifikasi bisa masuk, tetapi diarahkan ke halaman verifikasi; minta ia klik **Kirim ulang tautan**.

**Kategori, merek, atribut, atau kupon tidak bisa dihapus.**
Masih dipakai produk/sub-kategori/varian, atau kupon sudah pernah dipakai. Untuk kupon, nonaktifkan saja.

**Setelah "Buat / perbarui varian" harga varian Rp0.**
Varian baru menyalin harga varian pertama; pada pembuatan pertama belum ada acuan. Isi harga lewat **Ubah data** per varian.

**Kasir: "Diskon melebihi batas …%".**
Diskon total (baris + total) melewati **Batas diskon kasir (%)**. Minta manajer memproses, atau ubah batasnya.

**Kasir: "Kas di laci tidak cukup."**
Kas keluar, setor, atau retur tunai melebihi kas seharusnya. Gunakan metode non-tunai untuk retur atau periksa catatan kas.

**Kasir: struk tidak muncul.**
Browser memblokir jendela pop-up. Izinkan pop-up untuk alamat admin, atau cetak dari **Riwayat → Cetak**.

**"Stok … tidak cukup (tersisa …)".**
Stok varian kurang. Tambah stok (**Masuk**) atau aktifkan **Tetap bisa dipesan saat habis** untuk pre-order.

**Pembeli tidak bisa mengunduh produk digital.**
Pesanan harus sudah dibayar. Periksa juga **File unduhan** di halaman produk (file atau tautan terisi),
batas unduh, dan masa berlaku.

**Ada notifikasi pembayaran online "perlu ditindaklanjuti".**
Uang masuk setelah pesanan kedaluwarsa/dibatalkan. Hubungi pembeli: kembalikan dana lewat Midtrans/rekening, atau
buat pesanan baru secara manual.
