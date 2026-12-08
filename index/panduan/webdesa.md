# Panduan pengguna Web Desa

Panduan memakai app **Web Desa** untuk perangkat desa (kepala desa, sekretaris, operator situs, petugas
pelayanan, penulis kabar) dan warga yang memakai situs desa.

Fitur yang sama di semua app, yaitu masuk, 2FA, profil akun, pengguna, peran & izin, pengaturan umum, theme,
media, impor & ekspor, backup, update, dan kesehatan sistem, ada di [Panduan umum admin](00-umum-admin.md).
Panduan ini tidak mengulanginya.

![Beranda situs desa](https://raw.githubusercontent.com/digitalku-apps/app-webdesa/main/docs/screenshots/home.png)

## Daftar isi

1. [Pengantar](#1-pengantar)
2. [Peran bawaan](#2-peran-bawaan)
3. [Memulai: menyiapkan situs desa](#3-memulai-menyiapkan-situs-desa)
4. [Panduan per menu](#4-panduan-per-menu)
5. [Alur kerja utama](#5-alur-kerja-utama)
6. [Sisi warga di situs](#6-sisi-warga-di-situs)
7. [Pengaturan khusus desa](#7-pengaturan-khusus-desa)
8. [Notifikasi](#8-notifikasi)
9. [Privasi data warga](#9-privasi-data-warga)
10. [FAQ dan masalah umum](#10-faq-dan-masalah-umum)

---

## 1. Pengantar

Web Desa adalah situs resmi desa atau kelurahan yang sekaligus menjadi kantor pelayanan online. Isinya:

- **Situs publik**: profil desa, pemerintahan, lembaga, kabar, pengumuman, agenda, potensi, UMKM, galeri,
  transparansi anggaran (APBDes dan dokumen publik), statistik penduduk, dan kontak.
- **Layanan warga**: warga mengajukan surat dari rumah, memantau statusnya, mengunduh surat yang sudah jadi,
  mengecek keaslian surat lewat kode QR, dan menyampaikan pengaduan.
- **Admin desa**: data wilayah, perangkat, penduduk, jenis surat beserta templatnya, pemrosesan surat sampai
  PDF bernomor, tanggapan pengaduan, dan laporan layanan.

Admin dibuka di alamat `/admin`. Menu khusus desa ada di grup **Desa**, **Situs**, **Transparansi**,
**Layanan**, dan **Laporan desa** di sidebar. Menu yang tampil mengikuti izin peran Anda.

![Dasbor admin desa](https://raw.githubusercontent.com/digitalku-apps/app-webdesa/main/docs/screenshots/admin-dasbor.png)

Dasbor menampilkan dua kartu khusus desa (sesuai izin):

- **Layanan desa**: *Surat perlu diproses*, *Menunggu tanda tangan*, *Pengaduan baru*, dan jumlah *Penduduk*.
- **Konten situs**: *Kabar terbit bulan ini*, *Draf kabar*, *Agenda terdekat*, dan tautan **Buka kabar**.

## 2. Peran bawaan

App memasang lima peran desa. Selain itu ada peran **Admin** dan **Super Admin** dari sistem; keduanya memegang
semua izin desa. Peran bisa disesuaikan di **Peran & Izin** (lihat [Panduan umum admin](00-umum-admin.md)).

| Peran | Untuk siapa | Yang bisa dilakukan |
|---|---|---|
| **Kepala desa** | Kepala desa / lurah | Melihat hampir semua data (wilayah, perangkat, lembaga, semua kabar, pengumuman, agenda, potensi, UMKM, galeri, APBDes, dokumen, penduduk, surat, jenis surat, pengaduan, halaman). **Menyetujui & menandatangani surat**. Melihat dan mengekspor **Laporan desa**. Tidak mengubah konten. |
| **Sekretaris desa** | Sekretaris | **Semua fitur desa**: konten, pemerintahan, transparansi, penduduk (termasuk ekspor dan impor), surat (termasuk menyetujui), pengaduan, laporan, dan **Pengaturan → Desa**. |
| **Operator situs** | Pengelola situs | **Profil desa**, wilayah, perangkat, lembaga & pengurus, kabar (semua penulis, termasuk menerbitkan), kategori kabar, pengumuman, agenda, potensi, UMKM, galeri, dokumen publik, halaman. Tidak menangani APBDes, penduduk, surat, atau pengaduan. |
| **Petugas pelayanan** | Petugas loket | Melihat wilayah; melihat, menambah, mengubah, dan **mengimpor** penduduk (tidak menghapus, tidak mengekspor); melihat, membuat, dan **memproses** surat; melihat jenis surat; melihat dan **menanggapi** pengaduan; melihat Laporan desa. |
| **Penulis kabar** | Kontributor berita | Menulis, mengubah, dan menghapus **kabar miliknya sendiri**; melihat kategori kabar. Menerbitkan hanya bila diizinkan di pengaturan (lihat [§7](#7-pengaturan-khusus-desa)). |

Hal yang perlu diketahui:

- Tombol **Setujui & tanda tangani** muncul untuk siapa pun yang punya izin tanda tangan surat (kepala desa,
  sekretaris, admin). Nama, jabatan, dan gambar tanda tangan di PDF selalu milik perangkat yang ditandai
  **Kepala desa** di menu Perangkat desa, bukan milik orang yang menekan tombol.
- Peran Kepala desa **tidak** punya izin memproses surat, jadi tidak bisa menolak surat. Bila kepala desa tidak
  setuju, minta petugas atau sekretaris menolaknya beserta alasan.
- Mengganti theme dan mengubah **Umum → Identitas** (nama, alamat, telepon, email kantor) memerlukan izin
  pengaturan sistem, yang secara bawaan hanya dimiliki Admin.

## 3. Memulai: menyiapkan situs desa

### Saat instalasi

Penginstal menanyakan langkah **Desa & tampilan**: jenis (Desa/Kelurahan), kecamatan, kabupaten/kota, provinsi,
alamat kantor, telepon, email kantor (tujuan pesan dari halaman Kontak), **nama kepala desa / lurah**, dan
**theme situs** (Asri, Modern, atau Minimal). Nama kepala desa langsung dibuat sebagai perangkat bertanda
*Kepala desa* (jabatan "Kepala Desa" atau "Lurah") agar surat bisa ditandatangani. Penginstal juga bisa mengisi
data demo; cara menghapusnya ada di panduan umum admin.

### Urutan menyiapkan setelah instalasi

Ikuti urutan ini karena beberapa data bergantung pada data sebelumnya.

1. **Identitas dan wilayah administratif.** Admin membuka **Pengaturan → Umum → Identitas** (nama desa,
   alamat, telepon, email), lalu **Pengaturan → Desa → Profil desa** (kecamatan, kabupaten, provinsi, kode
   desa, kode pos, jam layanan). Unggah **Logo dokumen** di **Pengaturan → Branding → Logo & favicon** untuk
   kop surat.
2. **Profil desa** (menu *Desa → Profil desa*): sambutan, sejarah, visi, misi, luas, batas wilayah, foto
   kantor, gambar stempel, tautan peta.
3. **Wilayah** (*Desa → Wilayah*): buat dusun dulu, lalu RW di tiap dusun, lalu RT di tiap RW.
4. **Perangkat desa**: lengkapi data kepala desa (foto, NIP, **gambar tanda tangan**), lalu perangkat lain.
5. **Lembaga** dan **Pengurus lembaga**: BPD, LPM, PKK, Karang Taruna, dan lain-lain.
6. **Penduduk** (*Layanan → Penduduk*): impor dari Excel (lihat [§4.12](#412-penduduk)). Wilayah harus sudah ada.
7. **Jenis surat** (*Layanan → Jenis surat*): periksa delapan jenis surat bawaan, sesuaikan templat, isian, dan
   syaratnya. Atur format nomor di **Pengaturan → Desa → Layanan surat**.
8. **Kategori kabar** (*Situs → Kategori kabar*), misalnya Pembangunan, Kesehatan, Pendidikan.
9. **Halaman** (*Situs → Halaman*): misalnya "Tentang situs" dan "Kebijakan privasi"; centang *Tampil di menu*.
10. **Theme & opsi theme**: Admin membuka **Pengaturan → Tampilan → Theme**, menekan **Pratinjau**, lalu
    **Aktifkan**. Opsi theme (judul banner, gambar banner, teks "Tentang desa" di footer) diisi di kartu
    **Opsi theme: …**. Lihat [Panduan umum admin](00-umum-admin.md#7-theme--tampilan-situs).
11. Isi konten awal (kabar, pengumuman, agenda, potensi, UMKM, galeri, APBDes, dokumen), lalu buka situs
    dan periksa setiap menu.

> Tips: tombol **Bantuan** (ikon tanda tanya) di topbar menyorot dan menjelaskan bagian penting di setiap
> halaman admin.

## 4. Panduan per menu

Sebagian besar menu berbentuk **tabel + laci (drawer) di kanan**. Pola umumnya:

1. Klik tombol **Tambah …** di kanan atas, isi formulir di laci, lalu **Simpan**.
2. Untuk mengubah data, klik **Ubah data** (ikon pensil) pada baris tabel.
3. Untuk menghapus, klik **Hapus** lalu konfirmasi. Pesan "Hapus data ini? Tindakan ini tidak bisa dibatalkan."
   muncul; data yang masih dipakai tidak bisa dihapus.
4. Tabel bisa dicari, disaring (**Filter**), diatur kolomnya (**Kolom**), dan diekspor (**Ekspor**) sesuai izin.

Isian **Slug** (bagian alamat halaman) boleh dikosongkan; slug dibuat otomatis dari judul atau nama.

### 4.1 Profil desa

*Menu: Desa → Profil desa.* Bisa dibuka Operator situs, Sekretaris, Admin.

Halaman ini berisi teks yang tampil di halaman **Profil** dan **Pemerintahan** situs.

- **Teks profil**: *Sambutan kepala desa* (tampil di beranda dan halaman Pemerintahan bersama nama & foto kepala
  desa), *Sejarah desa*, *Visi*, *Misi*. Teks yang kosong tidak ditampilkan.
- **Geografis**: *Luas wilayah (ha)*, *Foto kantor desa*, *Gambar stempel*, *Batas utara/selatan/timur/barat*,
  *Tautan peta (embed)*.

Aturan penting:

- **Tautan peta** harus berupa tautan *embed*, yaitu dari Google Maps (Bagikan → Sematkan peta → salin alamat
  di `src="…"`, yang diawali `https://www.google.com/maps/embed?…`) atau dari OpenStreetMap
  (`https://www.openstreetmap.org/export/embed.html?…`). Tautan lain ditolak.
- **Gambar stempel**: PNG berlatar transparan, maksimal 1 MB, disimpan privat. Gambar ini ditempel di samping
  tanda tangan pada PDF surat.
- Foto kantor juga menjadi gambar banner beranda bila opsi theme *Gambar banner* dikosongkan.

### 4.2 Wilayah

*Menu: Desa → Wilayah.* Pembagian wilayah: dusun, RW, RT. Dipakai untuk alamat penduduk dan statistik per dusun.

1. Klik **Tambah wilayah**.
2. Pilih **Tingkat**: Dusun, RW, atau RT.
3. Untuk RW dan RT, pilih **Berada di** (RW berada di dusun, RT berada di RW).
4. Isi **Nama** tanpa kata "Dusun"/"RW"/"RT", misalnya "Krajan" atau "01". Isi *Ketua/kepala* dan *Urutan*
   bila perlu.

Aturan penting:

- Tingkat tidak bisa diubah bila wilayah sudah punya sub-wilayah.
- Wilayah tidak bisa dihapus selama masih punya sub-wilayah atau masih dipakai data penduduk.

### 4.3 Perangkat desa

*Menu: Desa → Perangkat desa.* Kepala desa, sekretaris, kaur, kasi, dan kepala dusun yang tampil di halaman
Pemerintahan.

Isian: *Nama* (lengkap dengan gelar), *Jabatan*, *Foto*, *NIP/NIPD*, *Pendidikan terakhir*, *Mulai menjabat*,
*Selesai menjabat*, **Kepala desa**, **Gambar tanda tangan**, *Urutan*, *Aktif*.

Aturan penting:

- Hanya **satu** perangkat yang bisa ditandai **Kepala desa**. Menandai perangkat baru otomatis melepas tanda
  dari perangkat lama.
- Perangkat bertanda Kepala desa **dan aktif** menjadi penanda tangan surat. Bila tidak ada, surat tidak bisa
  diterbitkan dan muncul pesan "Tandai dulu kepala desa di menu Perangkat desa".
- **Gambar tanda tangan**: PNG/JPG berlatar transparan, maksimal 1 MB, disimpan privat. Hanya dipakai bila
  perangkat itu kepala desa.
- Perangkat nonaktif tidak tampil di situs. *Urutan* kecil tampil lebih dulu.

### 4.4 Lembaga dan Pengurus lembaga

*Menu: Desa → Lembaga* dan *Desa → Pengurus lembaga.*

1. **Tambah lembaga**: *Nama lembaga*, *Singkatan*, *Slug*, *Profil lembaga*, *Logo*, *Urutan*, *Aktif*.
2. **Tambah pengurus**: pilih *Lembaga*, isi *Nama*, *Jabatan*, *Urutan*, *Foto*.

Aturan: menghapus lembaga juga menghapus semua pengurusnya. Daftar pengurus bisa disaring per lembaga.

### 4.5 Kabar desa dan Kategori kabar

*Menu: Situs → Kabar desa* dan *Situs → Kategori kabar.*

Menulis kabar:

1. Klik **Tulis kabar**.
2. Isi *Judul*, *Kategori*, *Ringkasan* (kosongkan agar diambil dari awal isi), *Isi*, *Gambar utama*
   (maks. 3 MB, bisa dipilih dari pustaka media), dan *Keterangan gambar*.
3. Pilih **Status**: *Draf* atau *Terbit*.
4. Bila *Terbit*, isi **Waktu terbit**: kosongkan untuk terbit sekarang, atau isi waktu yang akan datang untuk
   menjadwalkan (tampil sebagai *Terjadwal*).
5. **Simpan**.

Aturan penting:

- **Penulis kabar** hanya melihat dan menyunting kabar miliknya. Pilihan statusnya hanya *Draf*, kecuali
  pengaturan **Penulis boleh menerbitkan sendiri** dinyalakan. Kabar penulis diterbitkan oleh Operator situs
  atau Sekretaris.
- Kabar yang belum tayang bisa dibuka di situs sebagai **pratinjau** oleh orang yang boleh menyuntingnya
  (dengan tanda "Pratinjau: kabar ini belum tayang untuk umum.").
- Bila slug kabar diubah, alamat lama otomatis dialihkan ke alamat baru.
- Menghapus kategori tidak menghapus kabarnya.
- Jumlah kabar per halaman di situs diatur di **Pengaturan → Desa → Kabar desa**.

Tips: untuk mencari draf dari penulis, saring tabel dengan **Status: Draf**.

### 4.6 Pengumuman

*Menu: Situs → Pengumuman.* Pengumuman untuk warga dengan masa tayang.

Isian: *Judul*, *Isi*, **Mulai tayang** (wajib), **Selesai tayang** (kosongkan bila tidak ada batas),
**Disematkan**, *Lampiran* (PDF, gambar, atau Word, maks. 5 MB).

- Kolom *Status* di tabel menunjukkan *Tayang* atau *Tidak tayang* untuk hari ini.
- Pengumuman **disematkan** tampil di bagian atas setiap halaman situs selama masa tayangnya.

### 4.7 Agenda

*Menu: Situs → Agenda.* Jadwal kegiatan: musyawarah, posyandu, kerja bakti, dan lain-lain.

Isian: *Kegiatan*, *Keterangan*, *Mulai* (wajib), *Selesai*, *Lokasi*, *Penyelenggara*. Agenda mendatang tampil
di beranda; agenda yang sudah lewat tetap tampil di arsip halaman Agenda.

### 4.8 Potensi desa dan Kategori potensi

*Menu: Situs → Potensi desa* dan *Situs → Kategori potensi.*

1. Buat kategori dulu (**Tambah kategori**): *Nama*, *Ikon* (nama ikon dari lucide.dev, misalnya `mountain`,
   `wheat`, `fish`), *Urutan*.
2. **Tambah potensi**: *Judul*, *Kategori*, *Ringkasan*, *Uraian*, *Gambar utama*, *Galeri foto* (dipilih dari
   pustaka media, diurutkan dengan tombol panah), *Lokasi*, *Tautan peta* (tautan Google Maps biasa, dibuka di
   tab baru), *Urutan*, *Aktif*.

Potensi nonaktif tidak tampil di situs. Menghapus kategori tidak menghapus potensinya.

### 4.9 UMKM dan Produk UMKM

*Menu: Situs → UMKM* dan *Situs → Produk UMKM.* Katalog usaha warga; pembeli menghubungi lewat WhatsApp.

1. **Tambah UMKM**: *Nama usaha*, *Pemilik*, *Kategori* (Kuliner, Kerajinan, Hasil tani, Fesyen, Jasa,
   Lainnya), *Deskripsi*, *Foto usaha*, **Nomor WhatsApp**, *Alamat*, *Aktif*.
2. **Tambah produk**: pilih *UMKM*, isi *Nama produk*, *Harga* (rupiah; kosongkan bila tergantung pesanan),
   *Satuan* (pcs, kg, bungkus), *Deskripsi*, *Foto*, *Urutan*.

Di situs muncul tombol **Hubungi via WhatsApp** dan **Pesan via WhatsApp** yang memakai nomor UMKM. Tidak ada
keranjang atau pembayaran online. Menghapus UMKM juga menghapus produknya.

### 4.10 Album foto dan Video

*Menu: Situs → Album foto* dan *Situs → Video.*

- **Tambah album**: *Judul*, *Tanggal kegiatan*, *Keterangan*, *Aktif*, lalu **Tambah foto dari media**. Foto
  pertama menjadi sampul. Setiap foto bisa diberi keterangan dan digeser naik/turun.
- **Tambah video**: *Judul*, **Tautan video**, *Tanggal*, *Aktif*. Tautan harus dari YouTube
  (`youtube.com/watch?v=…` atau `youtu.be/…`) atau Vimeo; video tidak diunggah ke server.

### 4.11 Halaman

*Menu: Situs → Halaman.* Halaman statis seperti tentang situs, kebijakan privasi, atau informasi layanan.

Isian: *Judul*, *Slug*, *Isi*, *Tata letak* (dari theme aktif; kosongkan untuk bawaan), *Urutan*,
**Tampil di menu**, **Terbit**. Halaman yang terbit dan bertanda *Tampil di menu* muncul di menu utama situs
(sebelum menu Kontak) sesuai urutan. Aksi **Lihat di situs** membuka halamannya.

### 4.12 Penduduk

*Menu: Layanan → Penduduk.* Data penduduk untuk layanan surat dan statistik.

![Daftar penduduk dengan NIK tersamar](https://raw.githubusercontent.com/digitalku-apps/app-webdesa/main/docs/screenshots/admin-penduduk.png)

**Menambah satu penduduk**: klik **Tambah penduduk**, isi *NIK* (16 digit), *No. KK*, *Nama lengkap*,
*Jenis kelamin*, *Tempat lahir*, *Tanggal lahir*, **Wilayah (RT)**, *Alamat*, *Agama*, *Pendidikan*,
*Pekerjaan*, *Status perkawinan*, dan **Status** (Hidup, Meninggal, Pindah).

**Mengimpor dari Excel** (Sekretaris, Petugas pelayanan, Admin):

1. Pastikan dusun, RW, dan RT sudah dibuat di menu Wilayah.
2. Klik **Impor Excel**. Wizard impor terbuka dengan langkah *Unggah → Pasangkan kolom → Pratinjau → Hasil*.
3. **Unduh template**, isi sheet *Data* (petunjuk ada di sheet *Petunjuk*).
4. Format kolom NIK dan No. KK sebagai **Teks** di Excel agar tidak berubah menjadi `3.2E+15`.
5. Unggah berkas (.xlsx atau CSV), pasangkan kolom, lalu pilih mode:
   - **Tambah baru saja**: NIK yang sudah ada dilewati.
   - **Tambah + perbarui yang sudah ada**: penduduk dengan NIK sama diperbarui.
6. Periksa **Pratinjau** (baris bermasalah selalu ditampilkan), lalu klik **Impor … baris**.

Aturan impor: Dusun, RW, RT dicocokkan berdasarkan nama ("01" sama dengan "1"). Jenis kelamin, agama,
pendidikan, pekerjaan, dan status perkawinan menerima penulisan umum seperti "Laki-laki", "SLTA/Sederajat",
"Kawin". Rincian wizard ada di [Panduan umum admin](00-umum-admin.md#10-impor--ekspor).

**Mencari dan menyaring**: ketik nama, atau ketik 16 digit NIK untuk pencarian tepat. Filter: *Status*,
*Jenis kelamin*, *Dusun*, *Umur* (Balita 0–4, Anak 5–17, Dewasa 18–59, Lansia 60+), dan di filter lanjutan
*RT*, *Agama*, *Pendidikan*, *Pekerjaan*.

**Detail penduduk**: klik **Detail** (ikon mata). Tampil data diri dan anggota keluarga **Satu KK**. NIK dan
No. KK tampil tersamar; tombol **Tampilkan nomor** menampilkan nomor lengkap, dan tindakan itu tercatat di log
audit.

Aturan penting:

- NIK harus unik ("NIK ini sudah terdaftar").
- Hanya penduduk berstatus **Hidup** yang bisa mengajukan surat dan dihitung di statistik.
- Penduduk yang punya riwayat surat **tidak bisa dihapus**; ubah statusnya menjadi Meninggal atau Pindah.
- **Ekspor** hanya untuk pemegang izin ekspor penduduk (Sekretaris, Admin) dan tercatat di log audit. Berkas
  ekspor berisi **NIK lengkap**, jadi simpan berkasnya dengan aman.
- Mutasi kependudukan lengkap (riwayat lahir/mati/pindah/datang, riwayat KK) **belum tersedia**; yang ada hanya
  kolom status.

### 4.13 Jenis surat

*Menu: Layanan → Jenis surat.* Templat, isian tambahan, dan syarat tiap jenis surat.

Jenis surat bawaan (bisa diubah):

| Jenis surat | Kode | Perlu persetujuan kepala desa |
|---|---|---|
| Surat Keterangan Domisili | SKD | Tidak |
| Surat Keterangan Usaha | SKU | Tidak |
| Surat Keterangan Tidak Mampu | SKTM | Ya |
| Surat Pengantar SKCK | SKCK | Tidak |
| Surat Keterangan Kelahiran | SKL | Tidak |
| Surat Keterangan Kematian | SKM | Tidak |
| Surat Pengantar Nikah (N1) | N1 | Ya |
| Surat Keterangan Umum | SKET | Ya |

Membuat atau mengubah jenis surat:

1. Klik **Tambah jenis surat** (atau **Ubah data**).
2. Isi *Nama* dan **Kode** (dipakai di nomor surat, misalnya SKD; hanya huruf, angka, titik, dan tanda hubung).
3. Tulis **Templat isi**. Sisipkan placeholder yang diganti otomatis saat surat dibuat:
   - Data penduduk: `{nama}` `{nik}` `{no_kk}` `{ttl}` `{tempat_lahir}` `{tanggal_lahir}` `{umur}`
     `{jenis_kelamin}` `{agama}` `{pekerjaan}` `{pendidikan}` `{status_perkawinan}` `{alamat}` `{rt}` `{rw}`
     `{dusun}`
   - Data desa: `{desa}` `{kecamatan}` `{kabupaten}` `{provinsi}` `{wilayah_desa}` (misalnya "Sukamaju,
     Kecamatan Ciawi, Kabupaten Bogor")
   - Data surat: `{nomor}` `{tanggal}`
4. Tambahkan **Isian tambahan** dengan **Tambah isian**: *Label*, tipe (*Teks*, *Teks panjang*, *Tanggal*,
   *Angka*), dan *Wajib*. Kunci dibuat otomatis dari label (misalnya "Keperluan" menjadi `{keperluan}`) dan
   bisa dipakai di templat. Maksimal 20 isian.
5. Tulis **Syarat**, satu per baris (tampil di halaman layanan situs).
6. Atur sakelar: **Bisa diajukan online**, **Perlu persetujuan kepala desa**, **Aktif**, dan *Urutan*.

Aturan penting:

- Kunci isian tidak boleh kosong, ganda, atau sama dengan placeholder bawaan.
- Jenis surat yang sudah pernah dipakai tidak bisa dihapus; nonaktifkan saja.
- Jenis surat yang nonaktif atau tidak bisa diajukan online tidak tampil di layanan publik. Jenis surat yang
  aktif tapi tidak online tetap bisa dibuat petugas lewat **Buat surat langsung**.
- **Perlu persetujuan kepala desa** hanya berlaku untuk pengajuan online. Surat langsung di kantor selalu langsung
  diterbitkan.

### 4.14 Surat

*Menu: Layanan → Surat.* Pengajuan surat dari warga dan arsip surat keluar.

![Halaman Surat di admin](https://raw.githubusercontent.com/digitalku-apps/app-webdesa/main/docs/screenshots/admin-surat.png)

Di atas tabel tampil kartu **Pengajuan baru** dan **Menunggu tanda tangan** bila ada. Tabel menampilkan *Kode*,
*Masuk*, *Jenis surat*, *Pemohon*, *Sumber* (Online/Kantor), *Status*, dan *Nomor*. Filter: *Status*,
*Jenis surat*, *Sumber*, dan *Tahun* di filter lanjutan.

**Status surat**:

| Status | Arti |
|---|---|
| Diajukan | Baru masuk dari situs, belum disentuh petugas |
| Diproses | Sedang diperiksa petugas |
| Menunggu TTD | Menunggu persetujuan & tanda tangan kepala desa |
| Selesai | Sudah bernomor dan PDF dibuat |
| Ditolak | Ditolak dengan alasan yang bisa dilihat pemohon |

**Laci Kelola** (klik **Kelola** pada baris) menampilkan pemohon (nama dan NIK tersamar, tautan **Detail** bila
Anda boleh melihat penduduk), kontak pemohon, *Lampiran*, dan *Isian*. Tombol yang tersedia bergantung pada
status dan izin:

| Tombol | Kapan muncul | Siapa |
|---|---|---|
| **Mulai proses** | Diajukan | Pemegang izin proses (pelayanan, sekretaris) |
| **Simpan isian** | Diajukan / Diproses, bila jenis surat punya isian | Pemegang izin proses |
| **Selesaikan & beri nomor** | Diajukan / Diproses, jenis surat tanpa persetujuan | Pemegang izin proses |
| **Ajukan ke kepala desa** | Diajukan / Diproses, jenis surat perlu persetujuan | Pemegang izin proses |
| **Setujui & tanda tangani** | Menunggu TTD | Pemegang izin tanda tangan (kepala desa, sekretaris) |
| **Tolak** (dengan *Alasan penolakan*) | Diajukan / Diproses / Menunggu TTD | Pemegang izin proses |
| **Buat ulang PDF** | Selesai | Pemegang izin proses |
| **Unduh PDF** | Selesai | Semua yang bisa melihat surat |

Aturan penting:

- Bila status pemohon bukan "hidup", laci menampilkan peringatan; periksa dulu sebelum memproses.
- Alasan penolakan wajib diisi (minimal 5 huruf) dan akan dilihat pemohon.
- **Nomor surat** diberikan saat surat diterbitkan (*Selesai*), mengikuti format di
  **Pengaturan → Desa → Layanan surat**. Bawaannya `{kode}/{urut}/{bulan_romawi}/{tahun}`, misalnya
  `SKD/001/XII/2026`. Nomor urut dimulai ulang setiap tahun, per jenis surat (bawaan) atau satu urutan untuk
  semua surat.
- **Tanggal surat** adalah tanggal diterbitkan.
- **Penanda tangan** di PDF adalah perangkat bertanda Kepala desa saat surat diterbitkan (nama, jabatan, NIP,
  gambar tanda tangan). Data ini disimpan bersama surat, jadi mengganti kepala desa kemudian tidak mengubah surat
  lama.
- **PDF** berisi kop desa (logo dokumen, "PEMERINTAH KABUPATEN …", "KECAMATAN …", nama desa, alamat, telepon,
  kode pos), isi templat yang sudah terisi, tempat dan tanggal, penanda tangan dengan gambar tanda tangan dan
  stempel (bila diunggah), serta **kode QR** "Pindai untuk cek keaslian" yang menuju halaman cek keaslian.
- **Buat ulang PDF** dipakai setelah memperbaiki templat atau gambar stempel. Nomor tidak berubah.
- Tanda tangan di PDF berupa **gambar** tanda tangan + kode QR verifikasi. Tanda tangan elektronik
  tersertifikasi (TTE/BSrE) **belum tersedia**.
- Setiap perubahan status tercatat di log audit.

**Buat surat langsung** (warga datang ke kantor): lihat [§5.2](#52-surat-langsung-di-kantor).

### 4.15 Pengaduan

*Menu: Layanan → Pengaduan.* Pengaduan dari warga beserta tanggapan petugas.

Tabel menampilkan *Kode tiket*, *Masuk*, *Judul*, *Kategori* (Infrastruktur, Pelayanan, Keamanan, Sosial,
Lainnya), *Pelapor*, *Status* (Baru, Diproses, Selesai, Ditolak), dan *Publik*. Pengaduan baru ada di urutan
teratas.

Menanggapi pengaduan:

1. Klik **Tanggapi** pada baris. Laci menampilkan isi pengaduan, nama, telepon, email, dan foto.
2. Pilih **Status**. Membuka pengaduan tidak mengubah statusnya; pilih *Diproses* sendiri.
3. Tulis **Tanggapan**. Tanggapan **wajib** diisi sebelum memilih *Selesai* atau *Ditolak*.
4. Centang **Tampilkan di daftar pengaduan publik** bila pengaduan pantas ditampilkan.
5. Klik **Simpan**.

Aturan penting:

- Tanggapan bisa dilihat pelapor lewat kode tiket, dan di daftar publik bila ditampilkan. Bila pelapor mengisi
  email, ia mendapat email setiap kali tanggapan berubah.
- Di daftar publik hanya tampil pengaduan berstatus *Diproses* atau *Selesai*; nama disamarkan; kontak dan foto
  tidak pernah tampil.
- Menghapus pengaduan hanya bisa dilakukan pemegang izin hapus (Sekretaris, Admin).

### 4.16 APBDes dan Rincian APBDes

*Menu: Transparansi → APBDes* dan *Transparansi → Rincian APBDes.* Bisa dikelola Sekretaris dan Admin;
Kepala desa hanya melihat.

1. **Tambah tahun anggaran**: *Tahun anggaran*, *Status* (Rancangan, Ditetapkan, Perubahan), *Nomor Perdes*,
   *Tanggal penetapan*, *Keterangan*, **Tampil di situs**.
2. Isi baris lewat **Rincian APBDes → Tambah baris**: pilih tahun, *Jenis* (Pendapatan, Belanja,
   Pembiayaan — penerimaan, Pembiayaan — pengeluaran), *Kode rekening* (opsional, misalnya 2.1.1),
   *Kelompok / bidang* (misalnya "Bidang Pembangunan Desa"), *Uraian*, *Anggaran*, *Realisasi*, *Urutan*.
3. Atau klik **Impor Excel** di halaman APBDes untuk mengimpor baris dari Excel/CSV (unduh templatnya di halaman
   impor). Kolom *Jenis* diisi Pendapatan, Belanja, Pembiayaan - Penerimaan, atau Pembiayaan - Pengeluaran.

Aturan penting:

- Matikan **Tampil di situs** selama angka masih disusun.
- Tahun yang belum ada saat impor dibuat otomatis berstatus *Rancangan* dan **belum tampil** di situs;
  terbitkan dari menu APBDes.
- *Kode rekening* dipakai untuk mencocokkan baris saat impor ulang (mode tambah + perbarui).
- Menghapus tahun anggaran juga menghapus seluruh rinciannya.
- Tabel APBDes menampilkan total *Pendapatan*, *Belanja*, dan *Realisasi belanja*.

### 4.17 Dokumen publik

*Menu: Transparansi → Dokumen publik.* Perdes, Perkades, RPJMDes, RKPDes, dan dokumen lain untuk warga.

**Tambah dokumen**: *Judul*, *Kategori* (Peraturan Desa, Peraturan Kepala Desa, RPJMDes, RKPDes, APBDes, LPPD,
Surat Keputusan, Lainnya), *Nomor*, *Tahun*, *Tanggal terbit*, *Keterangan*, **Berkas PDF** (wajib, maks.
20 MB), *Aktif*. Jumlah unduhan dihitung dan tampil di tabel.

### 4.18 Laporan desa

*Menu: Laporan desa → Laporan desa.* Rekap layanan per periode.

1. Pilih periode dengan *Dari* dan *Sampai*, atau tombol cepat **30 hari**, **Bulan ini**, **Bulan lalu**,
   **Tahun ini**.
2. Buka tab:
   - **Ringkasan**: surat masuk, surat selesai (dengan rata-rata lama selesai), pengaduan masuk (dengan rata-rata
     waktu ditanggapi), kabar terbit, dan grafik surat & pengaduan per hari.
   - **Surat per jenis**: masuk, online, kantor, selesai, ditolak, rata-rata selesai (hari).
   - **Buku surat keluar**: daftar surat bernomor yang terbit pada periode itu (nomor, tanggal, jenis, pemohon,
     sumber, penandatangan).
   - **Pengaduan**: per kategori beserta status dan rata-rata ditanggapi.
3. Klik **Ekspor Excel** untuk mengunduh tab yang sedang dibuka.

Tab surat hanya tampil bagi yang boleh melihat surat; tab pengaduan bagi yang boleh melihat pengaduan.
**Ekspor Excel** hanya untuk Kepala desa, Sekretaris, dan Admin.

## 5. Alur kerja utama

### 5.1 Surat online dari warga sampai selesai

```mermaid
flowchart LR
  A[Warga: verifikasi NIK + tanggal lahir] --> B[Diajukan]
  B --> C[Diproses]
  C -->|tanpa persetujuan| E[Selesai: nomor + PDF]
  C -->|perlu persetujuan| D[Menunggu TTD]
  D -->|Setujui & tanda tangani| E
  B & C & D -->|Tolak + alasan| F[Ditolak]
```

1. **Warga** mengajukan surat di situs (lihat [§6.2](#62-mengajukan-surat-online)) dan menyimpan **kode
   pelacakan**.
2. **Petugas pelayanan** mendapat notifikasi "Pengajuan surat menunggu", membuka **Layanan → Surat**, lalu
   menyaring **Status: Diajukan**.
3. Klik **Kelola**. Periksa pemohon, lampiran, dan isian. Klik **Mulai proses**.
4. Perbaiki isian bila perlu, lalu **Simpan isian**.
5. Bila data tidak memenuhi syarat: tulis *Alasan penolakan*, klik **Tolak**, lalu konfirmasi.
6. Bila lengkap:
   - jenis surat **tanpa** persetujuan: klik **Selesaikan & beri nomor**. Surat langsung *Selesai*.
   - jenis surat **dengan** persetujuan: klik **Ajukan ke kepala desa**. Status menjadi *Menunggu TTD* dan kepala
     desa mendapat notifikasi.
7. **Kepala desa** (atau sekretaris) membuka surat berstatus *Menunggu TTD*, memeriksa, lalu klik
   **Setujui & tanda tangani**. Nomor dan PDF dibuat.
8. Bila warga mengisi email, ia menerima email bahwa surat sudah selesai (atau ditolak beserta alasannya).
9. Warga mengunduh surat di halaman **Cek status surat** dengan kode pelacakan dan tanggal lahir, atau
   mengambilnya di kantor (petugas mencetak dari **Unduh PDF**).

### 5.2 Surat langsung di kantor

1. Buka **Layanan → Surat**, klik **Buat surat langsung**.
2. Cari pemohon: ketik minimal 3 huruf nama atau 16 digit NIK. Hanya penduduk berstatus hidup yang muncul.
   Pilih orangnya (klik **Ganti** untuk memilih ulang).
3. Pilih **Jenis surat** (semua jenis yang aktif, termasuk yang tidak online).
4. Isi isian tambahan.
5. Klik **Buat & terbitkan**. Surat langsung *Selesai* dengan nomor dan PDF, lalu muncul pesan "Surat diterbitkan
   dengan nomor …".
6. Buka **Kelola** atau ikon unduh pada baris surat untuk **Unduh PDF** dan cetak.

Surat langsung tidak melalui persetujuan kepala desa meskipun jenis suratnya bertanda *Perlu persetujuan*.
Bila persetujuan tetap diperlukan, minta warga mengajukan secara online, atau pastikan kepala desa sudah setuju
sebelum menerbitkan.

### 5.3 Pengaduan sampai ditanggapi

1. **Warga** mengisi formulir **Buat pengaduan** di situs dan menyimpan **kode tiket**.
2. **Petugas** mendapat notifikasi "Pengaduan baru masuk", membuka **Layanan → Pengaduan**, lalu klik
   **Tanggapi** pada pengaduan berstatus *Baru*.
3. Ubah status ke *Diproses*, tulis tanggapan awal (misalnya "Sudah diteruskan ke Kasi Pembangunan"), lalu
   **Simpan**.
4. Setelah ditindaklanjuti, ubah status ke *Selesai* (atau *Ditolak*) dengan tanggapan akhir, lalu **Simpan**.
5. Warga melihat tanggapan di **Cek pengaduan** dengan kode tiket, dan menerima email bila mengisi email.
6. Bila pelapor setuju dan pengaduannya layak, centang **Tampilkan di daftar pengaduan publik**.

### 5.4 Menerbitkan kabar

1. **Penulis** membuka **Situs → Kabar desa → Tulis kabar**, menulis, lalu menyimpan sebagai *Draf*.
2. **Operator situs** atau **Sekretaris** menyaring **Status: Draf**, membuka kabar dengan **Ubah data**,
   menyunting bila perlu, mengubah status ke *Terbit* (dengan atau tanpa *Waktu terbit*), lalu **Simpan**.
3. Kabar tampil di beranda, halaman Kabar, kategori, dan RSS. Kabar terjadwal tampil otomatis pada waktunya.

Bila **Penulis boleh menerbitkan sendiri** dinyalakan, penulis bisa langsung memilih *Terbit*.

### 5.5 Memperbarui APBDes

1. Awal tahun: **Transparansi → APBDes → Tambah tahun anggaran** berstatus *Rancangan*, dengan **Tampil di
   situs** mati.
2. Isi rincian (manual atau **Impor Excel**).
3. Setelah Perdes ditetapkan: ubah status ke *Ditetapkan*, isi *Nomor Perdes* dan *Tanggal penetapan*, nyalakan
   **Tampil di situs**.
4. Berkala: perbarui kolom *Realisasi* per baris, atau impor ulang dengan mode **Tambah + perbarui yang sudah
   ada** (baris dicocokkan lewat kode rekening).
5. Bila ada APBDes perubahan, ubah status ke *Perubahan* dan sesuaikan anggarannya.
6. Unggah salinan Perdes APBDes di **Dokumen publik** (kategori APBDes).

## 6. Sisi warga di situs

### 6.1 Halaman publik

Menu utama situs: **Beranda, Profil, Pemerintahan, Lembaga, Kabar, Pengumuman, Agenda, Potensi, UMKM, Galeri,
Transparansi, Statistik, Layanan, Pengaduan**, halaman statis yang tampil di menu, dan **Kontak**.

![Tampilan situs di ponsel](https://raw.githubusercontent.com/digitalku-apps/app-webdesa/main/docs/screenshots/mobile.png)

| Halaman | Isi |
|---|---|
| Beranda | Sambutan kepala desa, kabar terbaru, pengumuman, agenda mendatang, ringkasan penduduk, potensi, galeri, dan **Layanan cepat** (Ajukan surat, Cek status surat, Buat pengaduan, Transparansi, Statistik, Kontak) |
| Profil | Sejarah, visi & misi, data geografis, peta, jumlah dusun/RW/RT |
| Pemerintahan | Sambutan, kepala desa, dan perangkat desa yang aktif |
| Lembaga | Daftar lembaga dan halaman detail beserta pengurusnya |
| Kabar | Daftar kabar, per kategori, detail kabar, dan umpan RSS |
| Pengumuman, Agenda | Pengumuman yang sedang tayang; agenda mendatang dan yang telah lewat |
| Potensi, UMKM, Galeri | Potensi per kategori; katalog UMKM dengan tombol WhatsApp; album foto dan video |
| Transparansi | APBDes yang diterbitkan (pendapatan, belanja, realisasi, surplus/defisit, pembiayaan netto, belanja per bidang, rincian anggaran) dan **Dokumen publik** yang bisa diunduh |
| Statistik | Jumlah penduduk, laki-laki, perempuan, kepala keluarga, dan grafik per kategori |
| Layanan | Daftar jenis surat online beserta syaratnya, tombol **Ajukan surat**, **Cek status surat** |
| Pengaduan | Tombol **Buat pengaduan**, **Cek pengaduan**, dan daftar pengaduan warga (bila diaktifkan) |
| Kontak | Alamat, telepon, email, jam layanan, peta, dan formulir **Kirim pesan** ke email kantor |

Label tampilan situs tersedia dalam beberapa bahasa (pengunjung bisa berganti bahasa di bagian atas), tetapi
isi konten (kabar, halaman, profil, dan sebagainya) ditulis dalam satu bahasa. Terjemahan konten **belum
tersedia**.

### 6.2 Mengajukan surat online

![Formulir verifikasi pengajuan surat](https://raw.githubusercontent.com/digitalku-apps/app-webdesa/main/docs/screenshots/surat.png)

1. Buka **Layanan**, baca syarat jenis surat, lalu klik **Ajukan surat**.
2. Pilih **Jenis surat**, isi **NIK** dan **Tanggal lahir** sesuai data kependudukan desa, lalu klik **Lanjut**.
3. Bila cocok, muncul "Mengajukan sebagai (nama Anda)". Bila bukan Anda, klik **Bukan saya / ganti**.
4. Isi isian surat, **Email** (opsional, untuk kabar bila surat selesai), **Telepon/WhatsApp**, dan **Lampiran**
   (maks. 3 berkas PDF/JPG/PNG, masing-masing 2 MB).
5. Klik **Kirim pengajuan**.
6. **Simpan kode pelacakan** yang muncul. Kode ini dipakai untuk mengecek status dan mengunduh surat.

Yang perlu diketahui warga:

- Bila muncul "Data tidak cocok dengan data penduduk", periksa NIK dan tanggal lahir, atau hubungi kantor desa.
  Pesan yang sama muncul untuk semua kesalahan agar keberadaan NIK tidak bisa ditebak.
- Hanya penduduk berstatus hidup yang terdaftar di desa yang bisa mengajukan.
- Setelah verifikasi, formulir harus dikirim dalam **20 menit**. Bila lewat, muncul "Sesi habis" dan Anda perlu
  verifikasi ulang.
- Percobaan dibatasi 10 kali per 10 menit untuk setiap formulir.
- Bila pengajuan online ditutup desa, muncul pesan "Pengajuan online sedang tidak dibuka. Silakan datang ke
  kantor desa."

### 6.3 Cek status dan unduh surat

1. Buka **Layanan → Cek status surat**, masukkan **Kode pelacakan**, klik **Cek**.
2. Tampil jenis surat, status, tanggal diajukan, tanggal selesai, dan alasan bila ditolak. Data pribadi tidak
   ditampilkan.
3. Bila **Selesai**, masukkan **Tanggal lahir** pemohon lalu klik **Unduh surat** untuk mengunduh PDF.

### 6.4 Cek keaslian surat

Siapa pun yang menerima surat (misalnya kantor polisi, bank, atau sekolah) bisa memindai **kode QR** di surat.
Halaman **Cek keaslian surat** menampilkan "Surat ini asli dan diterbitkan oleh pemerintah desa" beserta jenis
surat, nomor, tanggal, nama pemohon yang disamarkan (misalnya "Siti A*****"), dan penanda tangan. Bila tampil
"Surat tidak ditemukan", surat itu bisa jadi palsu atau sudah dibatalkan.

### 6.5 Membuat dan memantau pengaduan

1. Buka **Pengaduan → Buat pengaduan**.
2. Isi *Nama*, **Telepon atau email** (salah satu wajib; kontak tidak pernah ditampilkan), *Kategori*, *Judul*
   (min. 5 huruf), *Isi pengaduan* (min. 10 huruf), dan *Foto* (maks. 3 foto JPG/PNG/WEBP, 2 MB per foto).
3. Bila mau, centang "Boleh ditampilkan di daftar pengaduan publik". Pilihan ini hanya muncul bila desa
   mengaktifkan daftar publik.
4. Klik **Kirim pengaduan** dan **simpan kode tiket**.
5. Pantau di **Cek pengaduan** dengan kode tiket: status dan **Tanggapan petugas** (atau "Belum ada tanggapan").

### 6.6 Statistik

![Halaman statistik penduduk](https://raw.githubusercontent.com/digitalku-apps/app-webdesa/main/docs/screenshots/statistik.png)

Halaman **Statistik** menampilkan ringkasan (penduduk, laki-laki, perempuan, kepala keluarga) dan grafik per
kategori: jenis kelamin, kelompok umur, per dusun, pendidikan, pekerjaan, agama, status perkawinan. Yang
ditampilkan hanya angka agregat penduduk berstatus hidup. Kategori yang tampil diatur di
**Pengaturan → Desa → Statistik**.

### 6.7 Theme dan opsi theme

| Theme | Ciri |
|---|---|
| **Asri** | Hijau dan ramah: banner foto kantor desa besar, ikon layanan cepat, kartu kabar bergambar |
| **Modern** | Biru dan tegas: header gelap, banner terbagi, angka penduduk di bawah banner, kartu layanan kotak |
| **Minimal** | Mengutamakan teks: tanpa foto banner, kabar berupa daftar judul, ringan di sinyal lemah |

Opsi theme di **Pengaturan → Tampilan → Opsi theme: …**:

- **Judul banner beranda**: kosongkan untuk "Selamat datang di situs resmi …".
- **Gambar banner** (Asri dan Modern): kosongkan untuk memakai foto kantor dari Profil desa.
- **Tentang desa (footer)**: teks singkat di footer.

Theme hanya mengubah tampilan; data tidak berubah saat theme diganti.

## 7. Pengaturan khusus desa

*Menu: Pengaturan → Desa.* Bisa diubah Sekretaris dan Admin.

| Kartu | Isian | Arti |
|---|---|---|
| **Profil desa** | Jenis (Desa/Kelurahan), Kecamatan, Kabupaten/kota, Provinsi, Kode desa, Kode pos, Jam layanan kantor | Wilayah administratif yang tampil di situs, kop surat, dan dibaca mesin pencari. Kabupaten/kota ditulis lengkap ("Kabupaten Bandung", "Kota Bogor"). Kode desa adalah kode wilayah Kemendagri (10–13 karakter angka dan titik, misalnya 32.04.12.2001). Kode pos 5 digit. Jam layanan misalnya "Senin–Jumat, 08.00–15.00". Nama, alamat, telepon, dan email kantor diatur di **Umum → Identitas**. |
| **Kabar desa** | Penulis boleh menerbitkan sendiri; Kabar per halaman | Bila sakelar mati (bawaan), kabar dari penulis harus diterbitkan operator atau sekretaris. Kabar per halaman 3–60 (bawaan 9). |
| **Layanan surat** | Terima pengajuan online; Format nomor surat; Nomor urut; Jumlah digit nomor urut | Matikan pengajuan online bila warga hanya dilayani di kantor. Format nomor memakai placeholder `{kode}` `{urut}` `{bulan}` `{bulan_romawi}` `{tahun}` `{kode_desa}`, misalnya `470/{urut}/{bulan_romawi}/{tahun}` (bawaan `{kode}/{urut}/{bulan_romawi}/{tahun}`). Nomor urut: *Per jenis surat* (bawaan) atau *Satu urutan untuk semua surat*; keduanya mulai ulang tiap tahun. Digit 1–6 (bawaan 3, jadi 001). |
| **Pengaduan** | Terima pengaduan online; Tampilkan daftar pengaduan publik | Bila pengaduan online dimatikan, formulir di situs ditutup. Daftar publik hanya memuat pengaduan yang ditandai publik dan sudah ditangani; nama disamarkan, kontak dan foto tidak tampil. |
| **Statistik** | Sakelar per kategori: Jenis kelamin, Kelompok umur, Per dusun, Pendidikan, Pekerjaan, Agama, Status perkawinan | Kategori yang tampil di halaman Statistik situs (bawaan semua tampil). |

Tips: ubah format nomor surat **sebelum** menerbitkan surat pertama tahun ini agar penomoran rapi.

## 8. Notifikasi

| Notifikasi | Penerima | Kapan |
|---|---|---|
| **Pengajuan surat online baru** ("Pengajuan surat menunggu") | Semua yang punya izin memproses surat (pelayanan, sekretaris, admin) | Saat pengajuan online masuk; paling banyak sekali per jam, berisi jumlah pengajuan yang menunggu |
| **Surat menunggu tanda tangan kepala desa** | Semua yang punya izin tanda tangan (kepala desa, sekretaris, admin) | Saat petugas menekan **Ajukan ke kepala desa** |
| **Pengaduan baru** ("Pengaduan baru masuk") | Semua yang punya izin menanggapi pengaduan (pelayanan, sekretaris, admin) | Saat pengaduan masuk; paling banyak sekali per jam, berisi jumlah pengaduan baru |
| Email ke warga: surat selesai / ditolak | Pemohon online yang mengisi email | Saat surat diterbitkan atau ditolak (berisi kode dan tautan **Cek status**, tanpa data pribadi) |
| Email ke pelapor: pengaduan ditanggapi | Pelapor yang mengisi email | Setiap kali isi tanggapan berubah |
| Email pesan kontak | Email kantor di **Umum → Identitas** | Saat pengunjung mengirim formulir Kontak |

Notifikasi untuk staf muncul di ikon lonceng dan/atau email, sesuai pilihan saluran masing-masing pengguna
(lihat [Panduan umum admin](00-umum-admin.md#9-notifikasi)). Karena ringkasan dikirim paling banyak sekali per
jam, tetap periksa kartu di Dasbor dan halaman Surat/Pengaduan secara rutin. Notifikasi lewat SMS atau WhatsApp
**belum tersedia**.

## 9. Privasi data warga

Web Desa menyimpan data pribadi warga dan dirancang untuk melindunginya:

- **NIK dan No. KK disimpan terenkripsi** di database. Pencarian NIK memakai sidik (hash), bukan nomor asli.
- Di admin, NIK dan No. KK **tampil tersamar** (misalnya `3201********0184`). Menampilkan nomor lengkap dengan
  **Tampilkan nomor** dan **ekspor** data penduduk tercatat di **log audit**.
- Data penduduk hanya bisa dilihat oleh pemegang izin lihat penduduk (kepala desa, sekretaris, petugas
  pelayanan, admin). Operator situs dan penulis kabar tidak bisa melihatnya.
- Situs publik **hanya menampilkan angka agregat** (statistik penduduk hidup). Tidak ada daftar nama penduduk di
  situs.
- Layanan publik tidak membocorkan data sebelum verifikasi: formulir surat hanya menampilkan nama setelah NIK dan
  tanggal lahir cocok; cek status hanya memperlihatkan jenis dan status surat; cek keaslian dan daftar pengaduan
  memakai nama tersamar; kontak dan foto pengaduan tidak pernah tampil.
- Lampiran surat, foto pengaduan, PDF surat, gambar tanda tangan, dan gambar stempel disimpan di **penyimpanan
  privat** dan hanya bisa diunduh lewat admin (atau oleh pemohon dengan kode + tanggal lahir).
- Formulir publik memakai pembatasan jumlah percobaan dan perangkap robot.

Tanggung jawab desa:

- Berikan peran sesuai tugas; jangan berbagi akun.
- Simpan berkas ekspor penduduk di tempat aman, lalu hapus bila tidak diperlukan.
- Pastikan pengelola server menyimpan salinan kunci aplikasi (`APP_KEY`). Tanpa kunci itu, NIK yang terenkripsi
  tidak bisa dibaca lagi. Lihat [Panduan operator](../docs/13-panduan-operator.md) dan
  [Keamanan & privasi](../docs/14-keamanan-privasi.md).

## 10. FAQ dan masalah umum

**Surat tidak bisa diterbitkan: "Tandai dulu kepala desa di menu Perangkat desa".**
Buka **Desa → Perangkat desa**, ubah data kepala desa, nyalakan **Kepala desa** dan **Aktif**, lalu simpan.

**Warga gagal verifikasi padahal NIK benar.**
Periksa di **Penduduk** (cari dengan 16 digit NIK) bahwa tanggal lahirnya sama persis dan statusnya *Hidup*.
Periksa juga bahwa jenis surat yang dipilih masih *Aktif* dan *Bisa diajukan online*.

**Jenis surat tidak muncul di situs.**
Jenis surat harus *Aktif* **dan** *Bisa diajukan online*, serta **Terima pengajuan online** di
**Pengaturan → Desa → Layanan surat** harus menyala.

**Nomor surat tidak sesuai format desa.**
Ubah **Format nomor surat**, **Nomor urut**, dan **Jumlah digit nomor urut** di **Pengaturan → Desa → Layanan
surat**. Surat yang sudah terbit tidak berubah nomornya.

**Ada salah ketik di templat setelah surat terbit.**
Perbaiki templat di **Jenis surat**, lalu buka surat dan klik **Buat ulang PDF**. Nomor surat tetap sama, dan
penanda tangan tetap yang tercatat saat surat terbit.

**Tanda tangan atau stempel tidak tampil di PDF.**
Unggah **Gambar tanda tangan** pada perangkat kepala desa dan **Gambar stempel** di **Profil desa** (PNG
transparan). Untuk surat yang sudah terbit, gambar tanda tangan mengikuti yang tersimpan saat terbit; stempel
mengikuti profil saat ini setelah **Buat ulang PDF**.

**Kepala desa ingin menolak surat yang menunggu tanda tangan.**
Peran Kepala desa hanya bisa menyetujui. Minta petugas pelayanan atau sekretaris menolak dengan alasan, atau
tambahkan izin proses surat ke peran kepala desa di **Peran & Izin**.

**Impor penduduk gagal: "Wilayah tidak ditemukan".**
Buat dulu dusun, RW, dan RT di menu **Wilayah** dengan nama yang sama seperti di berkas Excel.

**NIK di Excel berubah menjadi 3.2E+15.**
Format kolom NIK dan No. KK sebagai **Teks** sebelum mengetik atau menempelkan data, lalu impor ulang.

**Penduduk tidak bisa dihapus.**
Penduduk yang punya riwayat surat tidak boleh dihapus. Ubah statusnya menjadi *Meninggal* atau *Pindah*.

**Wilayah atau jenis surat tidak bisa dihapus.**
Wilayah yang masih punya sub-wilayah atau penduduk, dan jenis surat yang sudah dipakai, memang tidak bisa
dihapus. Pindahkan datanya dulu, atau nonaktifkan jenis surat.

**Penulis tidak bisa menerbitkan kabar.**
Itu perilaku bawaan. Operator situs atau sekretaris yang menerbitkan, atau nyalakan **Penulis boleh menerbitkan
sendiri** di **Pengaturan → Desa → Kabar desa**.

**Formulir Kontak menampilkan "Formulir kontak belum siap".**
Admin perlu mengisi email kantor di **Pengaturan → Umum → Identitas**.

**Tautan peta ditolak di Profil desa.**
Gunakan tautan *embed* (Google Maps: Bagikan → Sematkan peta → salin alamat di `src`), bukan tautan biasa.

**APBDes hasil impor tidak tampil di situs.**
Tahun baru hasil impor berstatus *Rancangan* dengan *Tampil di situs* mati. Buka **Transparansi → APBDes**, ubah
tahunnya, dan nyalakan **Tampil di situs**.

**Warga lupa kode pelacakan atau kode tiket.**
Kode tidak bisa dipulihkan lewat situs. Petugas bisa mencari surat di **Layanan → Surat** (berdasarkan nama
pemohon) atau pengaduan di **Layanan → Pengaduan** (berdasarkan nama pelapor) lalu memberi tahu statusnya.

**Apakah ada akun warga, antrean layanan, bantuan sosial, peta GIS, atau sinkronisasi SIAK/Prodeskel?**
Belum tersedia. Hal yang sama berlaku untuk mutasi kependudukan lengkap, tanda tangan elektronik tersertifikasi
(BSrE), dan konten multibahasa.
