# Panduan umum admin (berlaku di semua app)

Semua app Digitalku (Siakad Kampus, Toko Online, Portal Berita, Web Desa) memakai panel admin yang sama. Panduan ini
menjelaskan bagian yang sama di semua app. Fitur khusus tiap app ada di panduan masing-masing:

| App | Panduan |
|---|---|
| Siakad Kampus | [siakad-kampus.md](siakad-kampus.md) |
| Toko Online | [ecommerce.md](ecommerce.md) |
| Portal Berita | [berita.md](berita.md) |
| Web Desa | [webdesa.md](webdesa.md) |

Menu yang Anda lihat tergantung hak akses akun Anda. Bila sebuah menu di panduan tidak muncul, akun Anda belum diberi izinnya.

---

## 1. Masuk ke admin

1. Buka `https://alamat-situs/admin/login`.
2. Isi **Username** dan **Password**, lalu tekan **Masuk**.
3. Bila 2FA aktif, masukkan kode 6 digit dari aplikasi authenticator (atau kode dari email). Ponsel hilang? Pakai
   salah satu **kode pemulihan**.

Catatan:
- Login memakai **username**, bukan email.
- Beberapa kali salah password membuat akun terkunci sementara. Tunggu, atau minta admin membukanya.
- Lupa password: pakai tautan lupa password (butuh email & SMTP aktif), atau minta admin mengatur password baru.

## 2. Mengenal tampilan admin

| Bagian | Fungsi |
|---|---|
| Sidebar kiri | Menu fitur, dikelompokkan (Utama, menu app, Sistem). Bisa diciutkan dengan **Ciutkan menu** |
| Kotak **Cari…** (Ctrl K) | Palet perintah: cari halaman, data, atau perintah dengan cepat |
| Tombol **Bantuan** (ikon tanda tanya) | Tur yang menyorot fitur di halaman yang sedang dibuka satu per satu |
| Pilihan bahasa | Indonesia, English, العربية (tampilan kanan-ke-kiri) |
| Ikon bulan/matahari | Mode terang / gelap |
| Lonceng | Notifikasi untuk Anda |
| Nama Anda (kanan atas) | Profil, keamanan akun, keluar |
| Footer | Kontak support bila terjadi masalah |

**Tabel data** di semua halaman bekerja sama:
- **Cari…** di atas tabel untuk mencari.
- Saringan cepat (mis. status) dan **Filter** untuk saringan lanjutan.
- **Kolom**: pilih kolom yang tampil; pilihan diingat.
- **Ekspor**: unduh data tabel ke Excel/CSV/PDF (bila Anda berizin). Ekspor besar diproses di belakang dan tautannya dikirim lewat notifikasi.
- Centang beberapa baris untuk aksi massal.
- Ikon di ujung baris = aksi (lihat, ubah, hapus). Bila aksinya lebih dari tiga, ikon diganti satu menu (≡).
- Di ponsel, tabel tampil sebagai kartu.

**Form tambah/ubah** terbuka sebagai panel dari kanan (drawer). Tekan **Simpan** untuk menyimpan, atau tutup panel
untuk batal. Aksi berbahaya (hapus) selalu meminta konfirmasi.

## 3. Profil & keamanan akun

Klik nama Anda → **Profil**:
- **Data diri**: nama, email, foto profil (JPG/PNG/WebP, maks. 1 MB).
- **Preferensi**: bahasa dan zona waktu pribadi.

Klik nama Anda → **Keamanan** (Kelola keamanan):
- **Ganti password** (meminta password lama; semua sesi di perangkat lain akan keluar).
- **Verifikasi dua langkah (2FA)**:
  1. Pilih metode: aplikasi authenticator (disarankan) atau kode lewat email.
  2. Pindai kode QR dengan aplikasi (Google Authenticator, Authy, dll.), masukkan kode untuk konfirmasi.
  3. **Simpan 8 kode pemulihan** di tempat aman. Setiap kode hanya bisa dipakai sekali.
- **Sesi aktif**: daftar perangkat yang sedang masuk; keluarkan perangkat lain bila ada yang mencurigakan.

Aksi sensitif (ubah 2FA, lihat kode pemulihan, backup, ubah peran, dll.) meminta Anda mengetik ulang password.
Konfirmasi ini berlaku 15 menit.

## 4. Pengguna

Menu **Sistem → Pengguna**.

| Tugas | Langkah |
|---|---|
| Menambah pengguna | **Tambah pengguna** → isi Nama, Username, Email, Password → tab **Akses**: pilih Role (boleh lebih dari satu) dan cakupan data bila ada → **Simpan** |
| Mengubah data | Aksi **Edit** pada baris |
| Mengatur password | Aksi **Atur password**; centang **Keluarkan dari semua perangkat** bila perlu |
| Menonaktifkan | Aksi **Nonaktifkan** (pengguna tidak bisa masuk, datanya tetap). Tidak bisa untuk akun sendiri |
| Reset 2FA | Aksi **Reset 2FA**, misalnya bila ponsel pengguna hilang |
| Masuk sebagai | Aksi **Masuk sebagai** untuk melihat admin dari sudut pandang pengguna itu (maks. 30 menit, tercatat di audit). Kembali lewat **Kembali ke akun saya** di banner |
| Menghapus | Aksi **Hapus** (permanen) |

**Cakupan data**: untuk role tertentu, Anda bisa membatasi data yang dilihat pengguna (mis. hanya satu prodi atau
satu dusun). Kosongkan semua cakupan agar tidak dibatasi.

## 5. Peran & izin

Menu **Sistem → Peran & Izin**.
- Setiap app membawa role bawaan (dijelaskan di panduan app). Anda bisa mengubah izinnya atau membuat role baru.
- Izin dikelompokkan per fitur (lihat, tambah, ubah, hapus, ekspor, dll.). Centang yang dibutuhkan, lalu **Simpan**.
- Anda tidak bisa memberi izin yang tidak Anda miliki, dan tidak bisa mengubah role akun sendiri.
- **Super Admin** selalu punya semua izin.

## 6. Pengaturan

Menu **Sistem → Pengaturan**. Pengaturan dibagi per kategori (tab), setiap kategori berisi kartu. Setiap kartu
disimpan sendiri dengan tombol **Simpan** di kartu itu. Kotak cari di atas membantu menemukan pengaturan.

| Kategori | Kartu | Isi |
|---|---|---|
| Umum | Identitas, Regional | Nama institusi, alamat, kontak; zona waktu, format tanggal |
| Branding | Logo & favicon, Warna, Font | Logo terang/gelap, favicon, warna utama (warna lain dihitung otomatis), font |
| Tampilan | Theme, Admin, Situs publik | Pilih theme situs dan opsinya, pengaturan admin, CSS/JS kustom situs |
| Keamanan | Kata sandi, Verifikasi dua langkah, Sesi, Login | Aturan password, wajib 2FA per role, masa sesi, batas gagal login |
| Email | SMTP, Pengirim | Server email + tombol kirim uji; nama & alamat pengirim |
| Bahasa | Bahasa | Bahasa default dan bahasa yang aktif |
| Sistem | Mode pemeliharaan, Jadwal & antrean, Masa simpan data, Backup | Halaman pemeliharaan; status cron; berapa lama log/notifikasi disimpan; jadwal, isi & retensi backup |
| SEO | Umum, Pengindeksan, Verifikasi, Data terstruktur | Judul & deskripsi situs, robots/sitemap, kode verifikasi Google/Bing, data organisasi |
| Penyimpanan | Disk remote, Media | Koneksi S3/R2; tempat menyimpan berkas media |

App menambahkan kategori sendiri (mis. Akademik, Toko, Berita, Desa) — lihat panduan app.

Beberapa kartu punya tombol **Atur ulang** untuk kembali ke nilai bawaan. Pengaturan juga bisa diekspor/impor
sebagai berkas JSON (pindah ke instalasi lain).

## 7. Theme & tampilan situs

**Pengaturan → Tampilan → Theme**:
1. Pilih theme (setiap app membawa tiga theme). Lihat pratinjau gambarnya.
2. Simpan. Situs langsung berganti tampilan; isi tidak berubah.
3. Kartu **Opsi theme** muncul sesuai theme (mis. judul banner, gambar banner, teks footer).

Warna utama dan logo diambil dari **Branding**. Menu situs diatur dari halaman menu app (lihat panduan app).

## 8. Media

Menu **Media**: pustaka berkas untuk semua fitur.
- Unggah dengan tombol unggah atau seret berkas. Gambar otomatis dibuatkan versi kecil (WebP).
- Kelompokkan dalam folder.
- Berkas **publik** bisa dipakai di situs; berkas **privat** hanya bisa dibuka lewat tautan khusus.
- Saat mengisi kolom gambar di form, tombol pilih media membuka pustaka ini.

Berkas yang melebihi batas ukuran langsung ditolak dengan pesan berisi batasnya.

## 9. Notifikasi

Lonceng di kanan atas menampilkan pemberitahuan (pengajuan baru, tugas yang menunggu Anda, ekspor selesai, update
tersedia, dll.). Klik untuk membuka halaman terkait. Notifikasi yang sama dapat dikirim ke email bila SMTP diatur.

## 10. Impor & ekspor

- **Ekspor** ada di tabel yang mendukungnya (tombol **Ekspor**).
- **Impor** (mis. pengguna, mahasiswa, penduduk) lewat menu **Impor & Ekspor** atau tombol **Impor** di halaman data:
  1. Unduh templat Excel.
  2. Isi data sesuai kolom.
  3. Unggah, cocokkan kolom bila diminta, periksa pratinjau dan baris yang galat.
  4. Jalankan impor. Hasil dan galat per baris ditampilkan.

## 11. Sistem

| Menu | Fungsi |
|---|---|
| **Kesehatan Sistem** | Daftar pemeriksaan (cron, email, backup, ruang disk, versi PHP, dll.). Bereskan yang kuning/merah |
| **Backup** | Buat backup sekarang, lihat riwayat, unduh, restore. Atur jadwal di Pengaturan → Sistem → Backup |
| **Pembaruan** | Cek versi baru, baca catatan rilis, tekan **Update**. Backup dibuat otomatis sebelum update |
| **Modul** | Aktifkan / nonaktifkan / copot modul. Menonaktifkan tidak menghapus data |
| **Log Audit** | Siapa melakukan apa dan kapan, termasuk nilai sebelum/sesudah |
| **Terjemahan** | Ubah teks tampilan per bahasa tanpa menyentuh berkas |
| **Log Email**, **Log Sistem** | Riwayat email terkirim dan log galat aplikasi |
| **Token API** | Token untuk integrasi aplikasi lain, dengan izin terbatas |
| **Tentang** | Versi aplikasi, core, dan modul |

**Mode pemeliharaan** (Pengaturan → Sistem): pengunjung melihat halaman pemeliharaan, admin tetap bisa bekerja.

## 12. Data demo

Bila saat instalasi memilih data demo, banner "Mode demo aktif" muncul di atas. Setelah selesai mencoba, tekan
**Hapus data demo**. Semua data contoh (dan berkasnya) dihapus; data yang Anda buat sendiri tetap ada.

## 13. Kebiasaan baik

- Aktifkan 2FA, terutama untuk Super Admin dan Admin. Wajibkan per role di Pengaturan → Keamanan.
- Satu orang satu akun; jangan berbagi akun.
- Beri izin seperlunya; tinjau pengguna dan peran setiap bulan.
- Pastikan backup berjalan dan disimpan di luar server.
- Pasang update saat tersedia.
- Butuh bantuan? Tekan **Bantuan** di halaman yang dibuka, atau hubungi kontak support di footer admin.
