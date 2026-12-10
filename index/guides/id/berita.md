# Panduan Portal Berita

Panduan ini untuk tim redaksi yang memakai app **Portal Berita**: pemimpin redaksi, editor, penulis, kontributor,
pengelola iklan, dan admin. Isinya cara memakai app, bukan cara mengembangkannya.

Hal yang sama di semua app (masuk, 2FA, profil, pengguna, peran & izin, pengaturan umum, theme, media, backup,
update, kesehatan sistem, data demo) ada di [Panduan umum admin](00-general-admin.md). Baca panduan itu dulu.

![Dasbor redaksi](https://raw.githubusercontent.com/digitalku-apps/app-berita/main/docs/screenshots/admin-dasbor.png)

---

## Daftar isi

1. [Pengantar](#1-pengantar)
2. [Peran bawaan](#2-peran-bawaan)
3. [Memulai](#3-memulai)
4. [Panduan per menu](#4-panduan-per-menu)
5. [Alur kerja utama](#5-alur-kerja-utama)
6. [Sisi pembaca di situs](#6-sisi-pembaca-di-situs)
7. [Pengaturan → Berita](#7-pengaturan--berita)
8. [Notifikasi](#8-notifikasi)
9. [FAQ & masalah umum](#9-faq--masalah-umum)

---

## 1. Pengantar

Portal Berita adalah app media online untuk redaksi kecil sampai menengah. Isinya:

- **Penulisan dengan alur redaksi**: penulis menulis draf, mengirimnya ke editor, editor menerbitkan atau
  mengembalikan dengan catatan. Artikel bisa dijadwalkan terbit.
- **Penataan isi**: rubrik (dua tingkat), tag, topik (liputan khusus), dan profil penulis.
- **Penanda**: headline, breaking news, pilihan editor, dan artikel yang disematkan di rubrik.
- **Komentar pembaca** tanpa akun, dengan moderasi dan blokir pengirim.
- **Iklan** di slot tetap theme, dengan jadwal tayang, prioritas, serta hitungan tayang dan klik.
- **Statistik baca** dan **Laporan redaksi** yang bisa diekspor ke Excel.
- **SEO berita**: RSS, sitemap Google News, dan data terstruktur artikel.

Menu app ada di sidebar admin dalam tiga kelompok:

| Kelompok | Menu |
|---|---|
| **Berita** | Artikel, Rubrik, Tag, Topik, Penulis, Komentar |
| **Situs** | Halaman, Iklan |
| **Laporan berita** | Laporan redaksi |

Pengaturan khusus app ada di **Sistem → Pengaturan → Berita** (lihat [bagian 7](#7-pengaturan--berita)).

---

## 2. Peran bawaan

App membawa lima peran redaksi. **Super Admin** dan **Admin** (dari core) punya semua izin berita. Izin tiap
peran bisa diubah di **Sistem → Peran & Izin** (lihat [Panduan umum admin](00-general-admin.md)).

| Peran | Bisa melakukan |
|---|---|
| **Pemimpin redaksi** | Semua fitur berita: semua artikel, terbitkan, penanda, rubrik/tag/topik, penulis, komentar, halaman, iklan, laporan & ekspor, dan **Pengaturan → Berita** |
| **Editor** | Melihat, menyunting, menerbitkan, menarik, dan mengarsipkan **semua** artikel; memasang penanda; ekspor daftar artikel; mengelola tag dan topik; melihat rubrik dan daftar penulis; moderasi & blokir komentar |
| **Penulis** | Menulis dan menyunting artikel **sendiri**, mengirim ke editor, menghapus draf sendiri, menambah tag baru. Bisa menerbitkan sendiri **hanya bila** setelan *Penulis boleh menerbitkan sendiri* dinyalakan |
| **Kontributor** | Menulis draf sendiri dan mengirim ke editor. Tidak bisa menerbitkan, tidak bisa menambah tag baru, dan tidak bisa menyunting artikel setelah terbit |
| **Pengelola iklan** | Mengelola iklan (banner gambar), melihat dan mengekspor laporan iklan saja |

Rincian penting dari aturan app:

| Aturan | Keterangan |
|---|---|
| Kepemilikan artikel | Tanpa izin *semua artikel*, pengguna hanya melihat artikel yang penulisnya dirinya sendiri. Ini berlaku untuk penulis dan kontributor |
| Menyunting setelah terbit | Penulis/kontributor bisa menyunting artikelnya selama berstatus **Draf** atau **Menunggu review**. Setelah terbit, artikel hanya bisa dibaca (kecuali penulis yang boleh menerbitkan sendiri) |
| Menghapus | Penulis/kontributor hanya bisa menghapus **draf** miliknya. Editor ke atas bisa menghapus semua artikel |
| Penanda | Headline, Breaking news, Pilihan editor, dan Sematkan di rubrik hanya muncul untuk editor, pemimpin redaksi, dan admin |
| Iklan kode HTML | Hanya **Super Admin** yang bisa membuat, membuka, mengubah, atau menghapus iklan bertipe Kode HTML, karena kode itu bisa memuat skrip. Pemimpin redaksi dan pengelola iklan hanya bisa memakai banner gambar |
| Profil penulis sendiri | Pemimpin redaksi, editor, penulis, dan kontributor bisa mengisi profil penulisnya sendiri di halaman **Profil** |
| Widget dasbor | Widget redaksi di Dasbor hanya tampil untuk pengguna yang bisa melihat semua artikel (editor ke atas) |

> Akun cukup diberi satu peran redaksi. Buat akunnya di **Sistem → Pengguna**, lalu pilih perannya.

---

## 3. Memulai

### Saat instalasi

Saat instalasi, installer menampilkan langkah **Identitas media** berisi: Tagline, Alamat redaksi, Telepon redaksi,
Email redaksi (tujuan pesan dari halaman Kontak), Nama untuk Google News, dan **Theme situs** (Portal, Magazine, Minimal, Pulse, Harian, Sorot,
Ledger, Arena, atau Lokal). Semua isian ini bisa diubah lagi nanti. Bila Anda memilih data demo, app mengisi contoh rubrik, tag,
topik, tiga penulis demo, artikel bergambar, komentar, dua iklan contoh, dan beberapa halaman. Hapus data demo bila
sudah selesai mencoba (lihat [Panduan umum admin](00-general-admin.md)).

### Urutan menyiapkan setelah instalasi

Kerjakan berurutan; setiap langkah dipakai langkah berikutnya.

| No | Langkah | Di mana |
|---|---|---|
| 1 | Isi nama media, alamat, telepon, dan email redaksi | **Pengaturan → Umum → Identitas** |
| 2 | Isi tagline dan nama di Google News | **Pengaturan → Berita → Media** |
| 3 | Pasang logo dan warna utama | **Pengaturan → Branding** |
| 4 | Atur aturan redaksi, komentar, dan posisi iklan | **Pengaturan → Berita** |
| 5 | Buat rubrik (dan sub-rubrik bila perlu) | **Berita → Rubrik** |
| 6 | Buat tag yang sering dipakai (opsional; tag juga bisa dibuat sambil menulis) | **Berita → Tag** |
| 7 | Buat topik liputan khusus (opsional) | **Berita → Topik** |
| 8 | Buat akun tim redaksi dan beri peran | **Sistem → Pengguna** |
| 9 | Buat profil penulis untuk tiap akun yang menulis | **Berita → Penulis** |
| 10 | Buat halaman statis: Tentang Kami, Redaksi, Pedoman Media Siber, Kebijakan Privasi | **Situs → Halaman** |
| 11 | Pilih theme dan atur opsinya | **Pengaturan → Tampilan → Theme** |
| 12 | Pasang email (SMTP) agar notifikasi dan form Kontak terkirim | **Pengaturan → Email** |

### Tentang menu situs

App ini tidak punya halaman pengatur menu tersendiri. Menu situs tersusun otomatis dari:

- **Menu atas (navigasi rubrik)**: rubrik yang **Aktif** dan **Tampil di menu**, diurutkan menurut kolom **Urutan**.
  Sub-rubrik tampil sebagai menu turunan.
- **Menu bawah (footer)**: halaman yang **Terbit** dan **Tampil di menu bawah**, diurutkan menurut **Urutan**,
  ditambah tautan Indeks, Kontak redaksi, dan RSS dari theme.

---

## 4. Panduan per menu

Semua tabel admin punya kotak cari, filter, pengatur kolom, dan (bila diizinkan) tombol **Ekspor**. Form tambah/ubah
data master (rubrik, tag, topik, penulis, halaman, iklan) terbuka sebagai panel di sisi kanan. Tombol **Bantuan**
(ikon tanda tanya di bilah atas) menyorot penjelasan tiap bagian halaman.

### 4.1 Artikel

**Berita → Artikel** berisi semua tulisan beserta statusnya.

![Daftar artikel](https://raw.githubusercontent.com/digitalku-apps/app-berita/main/docs/screenshots/admin-artikel.png)

**Daftar artikel**

- Kolom: Judul, Rubrik, Penulis, Status, Waktu terbit, Dibaca. Tanda ★ berarti headline; label merah
  *Breaking news* berarti artikel breaking.
- Filter: Status (Draf, Menunggu review, Terjadwal, Terbit, Arsip), Rubrik, Headline, Breaking news, dan Waktu terbit
  (di **Filter** lanjutan).
- Klik judul atau ikon pensil untuk membuka editor. Ikon tempat sampah memindahkan artikel ke sampah.
- Tombol **Ekspor** muncul bagi yang punya izin ekspor artikel (editor ke atas).

**Status artikel**

| Status | Arti |
|---|---|
| **Draf** | Masih ditulis, belum tampil di situs |
| **Menunggu review** | Sudah dikirim ke editor |
| **Terjadwal** | Sudah diterbitkan dengan waktu terbit di masa depan; tayang otomatis saat waktunya tiba |
| **Terbit** | Tayang di situs |
| **Arsip** | Tidak tampil lagi di situs |

#### Menulis artikel

1. Klik **Tulis artikel**.
2. Isi tab **Konten**:
   - **Jenis artikel**: *Berita* (standar), *Foto* (galeri), atau *Video*.
   - **Judul** (wajib) dan **Rubrik** (wajib, rubrik utama).
   - **Ringkasan**: satu-dua kalimat untuk daftar artikel dan deskripsi mesin pencari.
   - Untuk jenis **Video**: isi **URL video** (wajib, tautan `https` YouTube atau Vimeo).
   - Untuk jenis **Foto**: isi **Galeri foto** (lihat di bawah).
   - **Isi artikel** di editor teks.
3. Tab **Gambar**: **Gambar utama** (unggah atau pilih dari media, maks. 4 MB; rasio 16:9 dan lebar minimal 1200 px
   disarankan), **Keterangan gambar**, dan **Kredit foto** (mis. *ANTARA/Nama Fotografer*).
4. Tab **Klasifikasi**:
   - **Rubrik tambahan**: artikel juga tampil di rubrik ini selain rubrik utama.
   - **Tag** (pilih yang sudah ada) dan **Tag baru** (ketik, pisahkan dengan koma; tag yang namanya sudah ada dipakai
     ulang). Kolom Tag baru hanya muncul bagi yang boleh menambah tag (bukan kontributor).
   - **Topik**: artikel bisa masuk beberapa topik.
   - **Penulis**: hanya muncul untuk editor ke atas, untuk menetapkan penulis artikel.
   - **Byline tamu**: untuk tulisan kiriman luar; nama ini menggantikan nama penulis di artikel.
   - **Dateline**: lokasi peristiwa, mis. *JAKARTA*. Tampil tebal di awal paragraf pertama.
   - **Sumber** dan **URL sumber**.
5. Tab **SEO & opsi**:
   - **Judul SEO**: judul untuk mesin pencari dan media sosial (kosongkan untuk memakai judul artikel).
   - **Slug**: bagian alamat URL. Kosongkan agar dibuat dari judul. Hanya huruf kecil, angka, dan tanda hubung.
   - **Waktu terbit**: hanya muncul bagi yang boleh menerbitkan (lihat [jadwal terbit](#52-menjadwalkan-artikel)).
   - **Komentar dibuka** dan **Sembunyikan dari mesin pencari** (noindex; artikel tetap bisa dibuka lewat tautan).
   - Penanda (editor ke atas): **Headline**, **Breaking news**, **Pilihan editor**, **Sematkan di rubrik**.
6. Klik **Simpan** di panel **Status & terbit** (kanan). Artikel baru tersimpan sebagai **Draf**.

#### Panel Status & terbit

Panel kanan editor menampilkan Status, Penulis, Waktu terbit, Editor, dan Diperbarui, serta tombol yang sesuai
dengan hak akses dan status artikel:

| Tombol | Muncul bila | Fungsi |
|---|---|---|
| **Simpan** | Artikel boleh Anda sunting | Menyimpan tanpa mengubah status |
| **Kirim ke editor** | Status Draf (atau artikel baru) | Menyimpan lalu mengubah status ke Menunggu review dan mengabari editor |
| **Terbitkan** | Anda boleh menerbitkan | Menyimpan lalu menerbitkan sekarang, atau menjadwalkan bila Waktu terbit diisi waktu yang akan datang |
| **Simpan & perbarui** | Artikel sudah terbit | Menyimpan perubahan artikel yang sudah tayang |
| **Tarik dari situs** | Artikel terbit dan Anda boleh menerbitkan | Artikel turun dari situs dan kembali menjadi Draf |
| **Arsipkan** | Artikel terbit, untuk editor ke atas | Artikel tidak tampil lagi di situs |
| **Lihat di situs** / **Pratinjau** | Artikel sudah tersimpan | Membuka artikel di situs. Artikel yang belum tayang dibuka sebagai pratinjau yang hanya terlihat oleh redaksi |

Bila Anda membuka artikel yang tidak boleh Anda ubah (mis. artikel sendiri yang sudah terbit), muncul pesan
*"Anda hanya bisa membaca artikel ini. Minta editor bila perlu perubahan."* dan tombol simpan tidak tampil.

#### Galeri foto (jenis Foto)

1. Pilih **Jenis artikel** = *Foto*. Kolom **Galeri foto** muncul di tab Konten.
2. Klik **Tambah foto**, lalu pilih gambar dari pustaka Media.
3. Isi **Keterangan foto** untuk tiap foto.
4. Atur urutan dengan tombol panah naik/turun; hapus dengan ikon tempat sampah.

Galeri menampung maksimal 60 foto. Tombol Tambah foto memakai pustaka Media, jadi modul Media harus aktif.

#### Catatan redaksi

Kartu **Catatan redaksi** berisi catatan internal (tidak tampil di situs). Tulis di kotak catatan lalu klik
**Tambah catatan**. Setiap perubahan status juga tercatat otomatis (mis. *Status: Draf → Menunggu review*). Catatan
pengembalian dari editor diberi latar kuning.

#### Riwayat revisi

- Setiap kali artikel disimpan dan ada perubahan, app membuat revisi baru. Kartu **Riwayat revisi** menampilkan
  waktu, nama penyimpan, dan judul tiap revisi; revisi teratas ditandai **Terkini**.
- Klik **Pulihkan** pada revisi lama untuk mengembalikan isi artikel ke revisi itu. Isi sekarang tetap ada di
  riwayat, dan pemulihan itu sendiri menjadi revisi baru.
- Yang dipulihkan: judul, isi, jenis, ringkasan, gambar, galeri, video, dateline, sumber, rubrik, tag, topik,
  penulis, byline, penanda, dan opsi. Slug lama tidak dipulihkan bila sudah dipakai artikel lain. Waktu terbit dan
  status tidak ikut berubah.
- Jumlah revisi per artikel dibatasi oleh setelan **Batas revisi per artikel** (bawaan 30); revisi tertua dihapus
  otomatis.

#### Kunci sunting

Agar dua orang tidak saling menimpa:

- Saat Anda membuka artikel, app mencatat Anda sebagai penyunting aktif. Selama halaman editor terbuka, catatan
  itu diperbarui tiap menit.
- Bila orang lain membuka artikel yang sama dalam 2 menit terakhir Anda aktif, ia melihat peringatan
  *"[nama] sedang menyunting artikel ini. Perubahan bisa saling menimpa."* dengan tombol **Ambil alih**.
- Peringatan ini tidak mengunci tombol simpan. Sepakati dulu dengan rekan sebelum menekan **Ambil alih** atau
  menyimpan.

#### Penanda: headline, breaking news, pilihan editor, sematkan

| Penanda | Tampil di situs |
|---|---|
| **Headline** | Slider/blok utama beranda (5 artikel headline terbaru) |
| **Breaking news** | Teks berjalan (ticker) di atas situs. Hanya artikel breaking yang terbit dalam **48 jam terakhir**, maksimal 5 |
| **Pilihan editor** | Blok *Pilihan editor* di beranda (4 terbaru) |
| **Sematkan di rubrik** | Paling atas di halaman rubrik artikel itu |

Penanda hanya bisa diubah editor, pemimpin redaksi, dan admin. Bila penulis menyimpan artikel, penanda yang sudah
dipasang editor tidak berubah.

#### Slug dan alamat lama

- Bila slug diubah setelah artikel terbit, alamat lama otomatis dialihkan ke alamat baru.
- Slug harus unik. Slug yang pernah dipakai artikel lain (termasuk artikel di sampah) ditolak dengan pesan
  *"Slug ini sudah dipakai artikel lain."*

**Tips**
- Isi **Ringkasan** dan **Gambar utama**; keduanya dipakai di kartu berita, media sosial, dan Google.
- Pakai **Pratinjau** untuk memeriksa tampilan sebelum menerbitkan.
- Simpan sesering mungkin; revisi bisa dipulihkan bila salah.

### 4.2 Rubrik

**Berita → Rubrik**: pembagian berita per bidang (mis. Nasional, Ekonomi), maksimal dua tingkat.

**Menambah rubrik**
1. Klik **Tambah rubrik**.
2. Isi **Nama rubrik**. Pilih **Rubrik induk** bila ini sub-rubrik (kosongkan untuk rubrik utama).
3. **Slug** boleh dikosongkan (dibuat dari nama).
4. Isi **Deskripsi**, **Warna** (warna label rubrik di situs), dan **Urutan**.
5. Atur **Tampil di menu** dan **Aktif**, lalu simpan.

**Aturan penting**
- Hanya dua tingkat: induk harus rubrik utama, dan rubrik yang sudah punya sub-rubrik tidak bisa dijadikan
  sub-rubrik.
- Rubrik yang masih punya sub-rubrik tidak bisa dihapus. Pindahkan atau hapus sub-rubriknya dulu.
- Beberapa slug dicadangkan untuk alamat tetap situs dan tidak bisa dipakai rubrik, antara lain: `berita`, `cari`,
  `halaman`, `iklan`, `indeks`, `kontak`, `penulis`, `rss`, `tag`, `topik`, `admin`, `api`, `sitemap`, `feed`, serta
  kode bahasa (mis. `id`, `en`, `ar`).
- Rubrik **nonaktif** tidak tampil di menu dan halamannya tidak bisa dibuka.
- Halaman rubrik utama juga menampilkan artikel dari sub-rubriknya.
- Beranda menampilkan blok untuk maksimal 6 rubrik utama yang aktif dan tampil di menu (sesuai urutan).

### 4.3 Tag

**Berita → Tag**: kata kunci bebas lintas rubrik.

1. Klik **Tambah tag**, isi **Nama tag** (unik) dan **Slug** (boleh kosong), lalu simpan.
2. Untuk mengganti nama, cari tag lalu klik ikon pensil (**Ubah data**).

Penulis juga bisa membuat tag langsung dari kolom **Tag baru** saat menulis. Penulis hanya bisa menambah tag, tidak
bisa mengubah atau menghapusnya; editor ke atas bisa semuanya.

### 4.4 Topik

**Berita → Topik**: liputan khusus yang mengumpulkan artikel dalam satu halaman bersampul.

1. Klik **Tambah topik**.
2. Isi **Judul topik**, **Slug** (boleh kosong), **Deskripsi**, **Gambar sampul** (maks. 2 MB; tampil di halaman
   topik dan blok topik di beranda), **Urutan**, dan **Aktif**.
3. Masukkan artikel ke topik dari editor artikel (tab Klasifikasi → **Topik**).

Topik nonaktif tidak tampil di situs. Beranda menampilkan 4 topik aktif teratas sesuai urutan.

### 4.5 Penulis

**Berita → Penulis**: profil publik yang tampil di byline artikel dan halaman redaksi.

1. Klik **Tambah profil penulis**.
2. Pilih **Akun pengguna** (satu akun hanya punya satu profil penulis).
3. Isi **Nama tampil** (nama di byline), **Foto** (maks. 1 MB), **Biografi singkat**, tautan **Situs web**,
   **X (Twitter)**, **Facebook**, **Instagram**, **LinkedIn**, **Slug**, dan **Jabatan**.
4. Atur **Urutan di halaman redaksi** (angka kecil tampil lebih dulu) dan **Tampil di halaman redaksi**, lalu simpan.

Penulis bisa mengubah profilnya sendiri di halaman **Profil** (menu akun di kanan atas), kartu **Profil penulis**:
nama tampil, foto, bio, dan tautan media sosial. Bila profil belum ada, menyimpan kartu ini akan membuatnya.

**Aturan penting**
- Byline artikel memakai urutan: Byline tamu → Nama tampil profil penulis → nama akun.
- Halaman penulis di situs (`/penulis/slug`) hanya ada untuk akun yang punya profil penulis, dan hanya memuat
  artikelnya yang tidak memakai byline tamu.

### 4.6 Komentar & moderasi

**Berita → Komentar** (editor, pemimpin redaksi, admin).

- Komentar berstatus **Menunggu** tampil paling atas. Setiap baris memuat nama, email, IP, isi, dan artikelnya
  (klik judul artikel untuk membukanya di situs). Balasan diberi keterangan *membalas [nama]*.
- Filter: Status (**Menunggu**, **Tampil**, **Spam**) dan Waktu.

| Aksi baris | Fungsi |
|---|---|
| **Setujui** | Komentar tampil di situs |
| **Tandai spam** | Komentar disembunyikan sebagai spam |
| **Blokir email** / **Blokir IP** | Semua komentar dari email/IP itu ditandai spam, dan komentar barunya langsung masuk spam |
| **Hapus** | Menghapus komentar beserta balasannya |

Centang beberapa baris untuk **Setujui**, **Tandai spam**, atau **Hapus** sekaligus.

Bagian **Pengirim diblokir** di bawah tabel memuat daftar email/IP yang diblokir. Klik **Buka blokir** bila keliru
(komentar lama yang sudah ditandai spam tidak otomatis kembali tampil; setujui manual bila perlu).

**Aturan penting**
- Komentar spam dihapus otomatis setelah 30 hari (beserta email dan IP-nya). Ini butuh cron/penjadwal berjalan.
- Komentar dari akun redaksi yang sedang masuk dan punya izin moderasi langsung tampil, dan di situs diberi label
  **Redaksi**.

### 4.7 Iklan

**Situs → Iklan** (pemimpin redaksi, pengelola iklan, admin).

**Slot iklan** (posisi tetap di theme):

| Slot | Posisi |
|---|---|
| **Header** | Bagian atas situs |
| **Sidebar** | Kolom samping |
| **Dalam artikel** | Disisipkan di dalam isi artikel setelah paragraf ke-N (lihat [Pengaturan → Iklan](#kartu-iklan)) |
| **Bawah artikel** | Setelah isi artikel |
| **Tengah beranda** | Di tengah halaman beranda |
| **Melekat di bawah** | Menempel di bagian bawah layar; pembaca bisa menutupnya |

Ketiga theme bawaan menyediakan semua slot ini.

**Memasang iklan banner**
1. Klik **Tambah iklan**.
2. Isi **Nama iklan**, pilih **Slot**, dan **Tipe** = *Banner gambar*.
3. Unggah **Gambar (desktop)** (wajib; JPG/PNG/WebP, maks. 2 MB) dan bila ada **Gambar (ponsel)** untuk layar sempit.
4. Isi **Tautan tujuan** (`http`/`https`) dan atur **Buka di tab baru**.
5. Atur **Mulai tayang** dan **Selesai tayang** (kosongkan bila tanpa batas).
6. Isi **Prioritas** 1–10 (bawaan 5) dan nyalakan **Aktif**, lalu simpan.

**Aturan penting**
- Bila beberapa iklan aktif di slot yang sama, setiap pemuatan halaman menampilkan satu iklan secara bergiliran
  acak; makin besar prioritas, makin sering tampil.
- **Status** di tabel: **Tayang**, **Terjadwal** (belum sampai waktu mulai), **Berakhir** (lewat waktu selesai),
  **Nonaktif** (Aktif dimatikan).
- **Tayang** dihitung setiap iklan tampil; **Klik** dihitung saat pembaca mengklik banner (hanya bila Tautan tujuan
  diisi). Kunjungan robot/bot tidak dihitung. **CTR** = klik ÷ tayang.
- Tabel iklan menampilkan total tayang, klik, dan CTR sejak iklan dibuat. Untuk angka per periode, buka
  **Laporan redaksi → Iklan**.
- Tipe **Kode HTML** (kode dari jaringan iklan) hanya tersedia untuk Super Admin. Pengguna lain tidak melihat tombol
  ubah/hapus pada iklan bertipe kode.
- Menghapus iklan juga menghapus statistiknya.

### 4.8 Halaman

**Situs → Halaman**: halaman tetap seperti Tentang Kami, Redaksi, Pedoman Media Siber, dan Kebijakan Privasi.

1. Klik **Tambah halaman**.
2. Isi **Judul**, **Slug** (boleh kosong), dan **Isi**.
3. **Layout**: pilihan layout dari theme aktif (kosongkan untuk bawaan).
4. Atur **Urutan**, **Tampilkan susunan redaksi** (daftar penulis yang ditandai *Tampil di halaman redaksi* muncul di
   bawah isi — cocok untuk halaman Redaksi), **Tampil di menu bawah**, dan **Terbit**, lalu simpan.
5. Aksi **Lihat di situs** pada baris tabel membuka halaman di situs.

Halaman yang **Terbit**-nya dimatikan tidak bisa dibuka pengunjung. Halaman **Kontak** tidak perlu dibuat: alamat
`/kontak` sudah disediakan app (lihat [bagian 6](#6-sisi-pembaca-di-situs)).

### 4.9 Laporan redaksi

**Laporan berita → Laporan redaksi**.

![Laporan redaksi](https://raw.githubusercontent.com/digitalku-apps/app-berita/main/docs/screenshots/admin-laporan.png)

1. Pilih periode dengan **Dari** dan **Sampai**, atau tombol cepat **Hari ini**, **7 hari**, **30 hari** (bawaan),
   **Bulan ini**, **Bulan lalu**. Periode maksimal sekitar satu tahun.
2. Pilih tab:

| Tab | Isi |
|---|---|
| **Ringkasan** | Kartu Artikel terbit, Pembaca, Komentar, Klik iklan (dari jumlah tayang), dan grafik *Pembaca & artikel terbit per hari* |
| **Per penulis** | Artikel terbit, pembaca, dan komentar tampil per penulis |
| **Per rubrik** | Artikel terbit dan pembaca menurut rubrik utama |
| **Terpopuler** | Artikel dengan pembaca terbanyak pada periode (maks. 50) |
| **Iklan** | Tayang, klik, dan CTR tiap iklan pada periode |

3. Klik **Ekspor XLSX** untuk mengunduh tab yang sedang dibuka sebagai berkas Excel.

**Aturan penting**
- Pengelola iklan hanya melihat tab **Iklan**. Editor tidak mendapat menu ini secara bawaan.
- Tombol **Ekspor XLSX** hanya untuk yang punya izin ekspor laporan (pemimpin redaksi, pengelola iklan, admin).
- Semua angka dihitung per hari menurut zona waktu situs.

### 4.10 Widget dasbor

Editor ke atas melihat widget berikut di **Dasbor**:

- **Redaksi**: Terbit hari ini, Menunggu review (klik untuk membuka daftar artikel yang menunggu), Komentar menunggu
  (klik untuk membuka moderasi), Pembaca hari ini, dan angka Pembaca 7 hari. Tautan **Buka artikel** membuka daftar
  artikel.
- **Terbaca 7 hari**: lima artikel paling banyak dibaca.
- **Produksi penulis (30 hari)**: jumlah artikel terbit per penulis.

---

## 5. Alur kerja utama

### 5.1 Dari draf sampai terbit

```mermaid
flowchart LR
    A[Draf] -->|Kirim ke editor| B[Menunggu review]
    B -->|Kembalikan ke penulis + catatan| A
    B -->|Terbitkan| C[Terbit]
    A -->|Terbitkan| C
    C -->|Tarik dari situs| A
    C -->|Arsipkan| D[Arsip]
    D -->|Terbitkan| C
```

**Penulis / kontributor**
1. **Tulis artikel**, lengkapi tab Konten, Gambar, dan Klasifikasi, lalu **Simpan**.
2. Periksa dengan **Pratinjau**.
3. Klik **Kirim ke editor**. Status menjadi **Menunggu review**; semua pengguna yang boleh menerbitkan mendapat
   notifikasi *Artikel menunggu review*.
4. Selama menunggu, Anda masih bisa menyunting dan **Simpan**.

**Editor / pemimpin redaksi**
1. Buka **Dasbor → Menunggu review** atau saring daftar artikel dengan Status = *Menunggu review*.
2. Buka artikel, sunting bila perlu, pasang penanda di tab **SEO & opsi**.
3. Pilih salah satu:
   - **Terbitkan**: artikel tayang sekarang (atau terjadwal). Nama Anda tercatat sebagai Editor. Penulis mendapat
     notifikasi *Artikel diterbitkan*.
   - **Kembalikan ke penulis**: tulis alasannya di kotak **Catatan redaksi** (wajib diisi), lalu klik
     **Kembalikan ke penulis**. Status kembali ke **Draf** dan penulis mendapat notifikasi berisi catatan itu.

**Bila dikembalikan**: penulis membaca catatan (berlatar kuning) di kartu Catatan redaksi, memperbaiki artikel,
lalu menekan **Kirim ke editor** lagi.

**Penulis yang boleh menerbitkan sendiri**: bila setelan *Penulis boleh menerbitkan sendiri* menyala, peran Penulis
melihat tombol **Terbitkan** dan kolom **Waktu terbit** untuk artikelnya sendiri, dan tetap bisa menyuntingnya setelah
terbit. Kontributor tidak pernah bisa menerbitkan.

**Setelah terbit**
- Perubahan disimpan dengan **Simpan & perbarui**. Waktu terbit tidak berubah kecuali Anda mengubah kolom Waktu terbit.
- **Tarik dari situs** menurunkan artikel menjadi Draf; **Arsipkan** menyembunyikannya sebagai Arsip.
- Situs menampilkan keterangan *Diperbarui [waktu]* bila artikel diubah lebih dari 10 menit setelah terbit.

### 5.2 Menjadwalkan artikel

1. Buka artikel, masuk tab **SEO & opsi**.
2. Isi **Waktu terbit** dengan tanggal dan jam yang akan datang (zona waktu Anda).
3. Klik **Terbitkan**. Muncul pesan *"Artikel dijadwalkan terbit."* dan status menjadi **Terjadwal**.
4. Artikel tayang otomatis begitu waktunya tiba, tanpa perlu menekan apa pun. Penulis mendapat notifikasi *Artikel
   dijadwalkan* saat dijadwalkan.

Catatan:
- Kolom Waktu terbit hanya disimpan lewat tombol **Terbitkan**/**Simpan & perbarui**, bukan lewat **Simpan**.
- Kosongkan Waktu terbit untuk terbit sekarang. Waktu yang sudah lewat membuat artikel langsung tayang dengan tanggal
  itu sebagai waktu terbitnya.
- Untuk membatalkan jadwal, buka artikel terjadwal dan klik **Tarik dari situs**.

### 5.3 Moderasi komentar

1. Saat ada komentar baru yang ditahan, moderator mendapat notifikasi *Komentar menunggu moderasi* (berupa ringkasan
   jumlah, paling sering satu kali per jam).
2. Buka **Berita → Komentar** (atau kartu **Komentar menunggu** di Dasbor).
3. Baca komentar paling atas (status Menunggu).
4. **Setujui** yang layak, **Tandai spam** yang tidak layak, atau **Hapus**. Centang beberapa baris untuk aksi massal.
5. Untuk pengirim yang terus mengirim spam, pakai **Blokir email** atau **Blokir IP**.

Kapan komentar langsung tampil, kapan ditahan:

| Kondisi | Hasil |
|---|---|
| Email/IP pengirim diblokir | Masuk **Spam** tanpa pemberitahuan ke pengirim |
| Dikirim akun redaksi yang punya izin moderasi | Langsung **Tampil** |
| Mode *Langsung tampil* dan tidak memuat kata terlarang | Langsung **Tampil** |
| Mode *Langsung tampil* tetapi memuat kata terlarang | **Menunggu** |
| Mode *Moderasi dulu* | **Menunggu** |

### 5.4 Memasang dan memantau iklan

1. Siapkan gambar banner sesuai slot (mis. versi lebar untuk Header dan versi kecil untuk ponsel).
2. **Situs → Iklan → Tambah iklan**, isi sesuai [bagian 4.7](#47-iklan), atur Mulai/Selesai tayang sesuai kontrak.
3. Buka situs untuk memastikan iklan tampil di slotnya (status **Tayang**).
4. Untuk slot **Dalam artikel**, pastikan setelan **Iklan dalam artikel setelah paragraf ke-** bukan 0.
5. Pantau angka di **Laporan redaksi → Iklan** untuk periode kontrak, lalu **Ekspor XLSX** untuk laporan ke
   pengiklan.
6. Setelah kontrak selesai, iklan berstatus **Berakhir** dengan sendirinya; matikan **Aktif** atau hapus bila tidak
   dipakai lagi (menghapus juga menghapus statistiknya).

---

## 6. Sisi pembaca di situs

![Beranda situs](https://raw.githubusercontent.com/digitalku-apps/app-berita/main/docs/screenshots/home.png)

| Halaman | Alamat | Isi |
|---|---|---|
| **Beranda** | `/` | Headline, Terbaru (12), blok per rubrik (4 artikel per rubrik), Terpopuler, Pilihan editor, Topik pilihan, ticker breaking news |
| **Rubrik** | `/slug-rubrik` | Artikel rubrik itu, sub-rubriknya, dan artikel yang memakainya sebagai rubrik tambahan; artikel disematkan paling atas |
| **Artikel** | `/slug-rubrik/slug-artikel` atau `/berita/yyyy/mm/dd/slug-artikel` (sesuai setelan) | Judul, gambar/galeri/video, isi, sumber, tag, topik, profil penulis, tombol bagikan, Berita terkait, komentar |
| **Cari** | `/cari?q=kata` | Mencari di judul dan ringkasan artikel (minimal 2 huruf) |
| **Indeks** | `/indeks` | Daftar berita per tanggal, bisa disaring per rubrik; tombol *Hari sebelumnya* / *Hari berikutnya* |
| **Penulis** | `/penulis/slug` | Profil dan artikel penulis |
| **Tag** | `/tag/slug` | Artikel dengan tag itu |
| **Topik** | `/topik/slug` | Halaman topik dengan sampul, deskripsi, dan artikelnya |
| **Halaman statis** | `/halaman/slug` | Isi halaman (dan susunan redaksi bila diaktifkan) |
| **Kontak redaksi** | `/kontak` | Alamat, telepon, email redaksi dan form *Kirim pesan* |
| **RSS** | `/rss` dan `/rss/slug-rubrik` | 30 artikel terbaru (semua atau per rubrik utama) |
| **Google News sitemap** | `/sitemap-news.xml` | Artikel yang terbit dalam 48 jam terakhir (maks. 1000) |

![Halaman artikel](https://raw.githubusercontent.com/digitalku-apps/app-berita/main/docs/screenshots/artikel.png)

Hal yang perlu diketahui:

- **Halaman artikel**
  - Tombol bagikan: WhatsApp, Facebook, X, Telegram, Email.
  - **Berita terkait**: 4 artikel terbaru dari rubrik utama yang sama.
  - **Terpopuler**: 5 artikel paling banyak dibaca dalam 7 hari (diperbarui tiap beberapa menit); bila datanya
    kurang, dilengkapi artikel terbaru.
  - Jumlah dibaca tampil bila setelan **Tampilkan jumlah dibaca** menyala.
  - Alamat lama (slug lama atau format URL lama) otomatis dialihkan ke alamat yang benar.
- **Jumlah baca** dihitung satu kali per pengunjung per artikel per hari, setelah halaman selesai dimuat. Robot mesin
  pencari dan pratinjau link media sosial tidak dihitung. IP pengunjung tidak disimpan.
- **Komentar**: pembaca mengisi Nama, Email (tidak ditampilkan), dan Komentar (3–3.000 karakter), bisa memilih
  **Balas ke** komentar yang sudah tampil (balasan satu tingkat), lalu **Kirim komentar**. Komentar berupa teks polos.
  Satu pengunjung dibatasi 5 kiriman per 10 menit. Komentar tidak bisa dikirim bila mode komentar *Nonaktif*,
  **Komentar dibuka** di artikel dimatikan, atau artikel sudah melewati batas hari penutupan; muncul pesan
  *"Komentar untuk artikel ini sudah ditutup."*
- **Form Kontak** mengirim email ke alamat di **Pengaturan → Umum → Identitas → Email** dan butuh SMTP yang berfungsi.
  Bila email belum diisi, form menampilkan *"Formulir kontak belum bisa dipakai: email redaksi belum diatur."*
  Batasnya 5 kiriman per 10 menit.
- **Artikel noindex** (*Sembunyikan dari mesin pencari*) tidak masuk RSS, sitemap, maupun Google News sitemap.
- **Google News sitemap** memakai **Nama di Google News** (atau nama situs) dan ikut nonaktif bila pengindeksan
  situs dimatikan di **Pengaturan → SEO**. Sitemap umum berisi artikel, rubrik, topik, penulis, dan halaman.
- **Bahasa**: isi artikel satu bahasa. Antarmuka situs mengikuti bahasa yang aktif.

![Tampilan ponsel](https://raw.githubusercontent.com/digitalku-apps/app-berita/main/docs/screenshots/mobile.png)

### Pilihan theme

Ganti theme di **Pengaturan → Tampilan → Theme** (lihat [Panduan umum admin](00-general-admin.md)). Isi tidak berubah
saat theme diganti.

| Theme | Gaya |
|---|---|
| **Portal** | Portal berita klasik: bar tanggal, menu rubrik berwarna brand, ticker breaking news, headline besar, kolom terpopuler di samping |
| **Magazine** | Majalah editorial: masthead di tengah dengan huruf serif, mozaik foto besar dengan judul di atas gambar, grid tiga kolom |
| **Minimal** | Mengutamakan teks: satu kolom sempit, menu teks, daftar judul alih-alih grid foto, cepat dibaca di ponsel |
| **Pulse** | Redaksi digital: header gelap, ticker berdenyut, berita terbaru sebagai linimasa dengan waktu di depan |
| **Harian** | Koran harian: nama koran di tengah, halaman depan tiga kolom, rubrik sebagai kolom bergaris |
| **Sorot** | Berbasis foto: hero lebar dengan judul di atas gambar, dinding kartu foto tegak |
| **Ledger** | Bisnis & keuangan: papan tiga kolom, judul serif, ticker gelap; navy dan hijau zamrud |
| **Arena** | Olahraga: header biru, deretan sorotan bernomor seperti papan skor, judul rubrik berpita oranye |
| **Lokal** | Berita daerah & komunitas: nuansa hangat, menu rubrik berbentuk kapsul, rubrik di panel berwarna lembut |

Opsi yang sama di ketiga theme (kartu **Opsi theme**):

| Opsi | Arti |
|---|---|
| **Tampilkan tanggal hari ini** | Menampilkan tanggal di bagian atas situs |
| **Tampilkan ticker breaking news** (di Minimal: *Tampilkan breaking news*) | Menampilkan deretan breaking news |
| **Tentang media (footer)** | Kalimat singkat di footer; kosongkan untuk memakai tagline |

---

## 7. Pengaturan → Berita

Buka **Sistem → Pengaturan**, tab **Berita** (pemimpin redaksi dan admin). Setiap kartu disimpan sendiri.
Nama media, alamat, dan kontak redaksi diatur di **Umum → Identitas**, bukan di sini.

### Kartu Media

| Isian | Arti |
|---|---|
| **Tagline** | Kalimat singkat di bawah nama media dan di footer. Bisa diisi per bahasa |
| **Nama di Google News** | Nama publikasi di Google News sitemap. Kosongkan untuk memakai nama situs |

### Kartu Redaksi

| Isian | Bawaan | Arti |
|---|---|---|
| **Penulis boleh menerbitkan sendiri** | Mati | Bila mati, artikel penulis harus disetujui editor sebelum terbit. Bila menyala, peran Penulis bisa menerbitkan, menjadwalkan, dan menarik artikelnya sendiri |
| **Format URL artikel** | `/{rubrik}/{slug}` | Pilihan lain: `/berita/{yyyy}/{mm}/{dd}/{slug}`. Mengganti format tidak mematahkan tautan lama: alamat lama dialihkan ke alamat baru |
| **Artikel per halaman** | 12 | Jumlah artikel per halaman di daftar rubrik, tag, topik, penulis, dan pencarian (4–60). Indeks selalu 30 per halaman |
| **Tampilkan jumlah dibaca** | Mati | Jumlah pembaca tampil di halaman artikel dan kartu berita |
| **Batas revisi per artikel** | 30 | 1–200. Revisi tertua dihapus bila jumlahnya melewati batas ini |

### Kartu Komentar

| Isian | Bawaan | Arti |
|---|---|---|
| **Mode komentar** | Moderasi dulu | **Nonaktif**: komentar tidak tampil dan tidak bisa dikirim. **Moderasi dulu**: semua komentar ditahan sampai disetujui. **Langsung tampil**: tampil seketika kecuali memuat kata terlarang |
| **Tutup komentar setelah (hari)** | 0 | Komentar baru ditolak setelah sekian hari sejak artikel terbit. 0 = tidak pernah ditutup |
| **Kata terlarang** | kosong | Satu kata/frasa per baris atau dipisah koma. Komentar yang memuatnya selalu ditahan (dicocokkan per kata utuh, tanpa membedakan huruf besar/kecil) |

### Kartu Iklan

| Isian | Bawaan | Arti |
|---|---|---|
| **Iklan dalam artikel setelah paragraf ke-** | 3 | Posisi iklan slot *Dalam artikel*. 0 = tidak menyisipkan iklan di dalam isi. Artikel yang lebih pendek tidak disisipi |

---

## 8. Notifikasi

Notifikasi muncul di lonceng admin dan dapat dikirim ke email bila SMTP diatur. Setiap pengguna bisa memilih jalur
notifikasinya (lihat [Panduan umum admin](00-general-admin.md)). Jenis notifikasi app ini ada di kelompok **Berita**:

| Jenis | Penerima | Kapan |
|---|---|---|
| **Artikel menunggu review** | Pengguna yang boleh menerbitkan (editor, pemimpin redaksi, admin), kecuali pengirimnya | Artikel dikirim ke editor |
| **Artikel dikembalikan ke penulis** | Penulis artikel | Editor mengembalikan artikel; isi catatan ikut dikirim |
| **Artikel diterbitkan atau dijadwalkan** | Penulis artikel | Orang lain menerbitkan atau menjadwalkan artikelnya (tidak dikirim bila penulis menerbitkan sendiri) |
| **Komentar menunggu moderasi** | Pengguna yang boleh memoderasi komentar | Ada komentar baru yang ditahan. Isinya jumlah komentar yang menunggu; paling banyak satu kali per jam |

Klik notifikasi untuk membuka artikel atau halaman moderasi terkait. Saat artikel terjadwal benar-benar tayang, tidak
ada notifikasi tambahan.

---

## 9. FAQ & masalah umum

**Tombol Terbitkan tidak muncul.**
Peran Anda tidak boleh menerbitkan. Kontributor tidak pernah bisa; Penulis hanya bila **Pengaturan → Berita →
Redaksi → Penulis boleh menerbitkan sendiri** menyala. Pakai **Kirim ke editor**.

**Tombol Kirim ke editor tidak muncul.**
Tombol ini hanya ada untuk artikel berstatus **Draf**. Artikel yang sudah *Menunggu review* tidak perlu dikirim lagi.

**Saya tidak bisa mengubah artikel saya yang sudah terbit.**
Itu disengaja: setelah terbit, perubahan oleh penulis/kontributor harus lewat editor. Tulis permintaan di
**Catatan redaksi** atau hubungi editor.

**Saya tidak bisa menghapus artikel.**
Penulis/kontributor hanya bisa menghapus draf sendiri. Artikel lain hanya bisa dihapus editor ke atas.

**Artikel terhapus, bisakah dikembalikan?**
Artikel yang dihapus dipindahkan ke sampah (tidak langsung hilang dari database), tetapi app belum menyediakan
halaman untuk memulihkannya. Hubungi admin; pertimbangkan **Tarik dari situs** atau **Arsipkan** bila hanya ingin
menyembunyikan artikel.

**Artikel terjadwal tidak tayang tepat waktu.**
Periksa zona waktu di **Pengaturan → Umum → Regional** dan zona waktu profil Anda. Waktu terbit diisi dalam zona
waktu Anda. Penayangan tidak bergantung pada cron, tetapi halaman yang disimpan di cache bisa butuh waktu sebelum
berubah.

**Breaking news tidak muncul di ticker.**
Ticker hanya menampilkan artikel breaking yang **terbit dalam 48 jam terakhir** (maksimal 5). Periksa juga opsi theme
*Tampilkan ticker breaking news*.

**Saya tidak melihat toggle Headline/Breaking news.**
Penanda hanya untuk editor, pemimpin redaksi, dan admin.

**Muncul peringatan "... sedang menyunting artikel ini".**
Orang lain sedang (atau dalam 2 menit terakhir) membuka artikel itu. Koordinasikan dulu. Tombol **Ambil alih**
menjadikan Anda penyunting aktif, tetapi tidak menggabungkan perubahan; yang terakhir menyimpan akan menimpa.

**Slug rubrik ditolak.**
Slug itu dicadangkan untuk alamat situs (mis. `berita`, `cari`, `tag`, `kontak`) atau kode bahasa. Pakai slug lain.

**Rubrik tidak bisa dihapus.**
Rubrik masih punya sub-rubrik. Pindahkan atau hapus sub-rubriknya dulu. Perhatikan: bila rubrik dihapus, artikel
yang memakainya kehilangan rubrik utama; alamatnya beralih ke format tanggal dan editor akan meminta rubrik baru saat
artikel disimpan lagi.

**Komentar pembaca tidak muncul.**
Pada mode *Moderasi dulu*, komentar menunggu persetujuan di **Berita → Komentar**. Periksa juga apakah komentar
masuk spam (pengirim diblokir atau terkena kata terlarang pada mode *Langsung tampil* — yang terakhir masuk
*Menunggu*).

**Form komentar/kontak menolak kiriman.**
Ada batas 5 kiriman per 10 menit per pengunjung. Coba lagi nanti.

**Pesan dari halaman Kontak tidak sampai.**
Pastikan **Pengaturan → Umum → Identitas → Email** terisi dan SMTP di **Pengaturan → Email** sudah diuji.

**Iklan tidak tampil.**
Periksa status di tabel: harus **Tayang** (Aktif menyala, sudah lewat Mulai tayang, belum lewat Selesai tayang).
Banner gambar wajib punya Gambar (desktop). Untuk slot *Dalam artikel*, setelan paragraf harus lebih dari 0 dan
artikelnya harus punya paragraf lebih banyak dari angka itu.

**Klik iklan tidak bertambah.**
Klik hanya dihitung bila **Tautan tujuan** diisi. Klik dan tayang dari robot tidak dihitung.

**Saya tidak bisa membuka iklan tertentu.**
Iklan bertipe **Kode HTML** hanya bisa dibuka Super Admin.

**Laporan redaksi tidak ada di menu saya.**
Secara bawaan menu ini untuk pemimpin redaksi, admin, dan pengelola iklan (hanya tab Iklan). Minta admin menambah
izin *Laporan* bila perlu.

**Halaman penulis saya tidak ada.**
Buat profil penulis dulu (**Berita → Penulis** oleh admin/pemimpin redaksi, atau kartu **Profil penulis** di halaman
Profil Anda). Artikel dengan byline tamu tidak masuk halaman penulis.

**Artikel tidak muncul di Google News sitemap.**
Sitemap ini hanya memuat artikel yang terbit dalam 48 jam terakhir dan tidak disembunyikan dari mesin pencari.
Pastikan pengindeksan situs aktif di **Pengaturan → SEO**.

**Galeri foto: tombol Tambah foto tidak bereaksi.**
Tombol ini memakai pustaka Media. Pastikan modul Media aktif dan foto sudah diunggah ke Media.
