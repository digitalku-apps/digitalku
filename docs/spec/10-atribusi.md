# 10 — Credit Footer (Atribusi)

Status: disepakati · 2026-12-01
Lokasi: `core/src/Attribution/`

## 1. Isi credit
| | Nilai |
|---|---|
| Teks | **Powered by Digitalku** |
| Tautan | **https://www.digitalku.com** |
| Tampil di | **halaman web saja**: admin, frontend, login/auth, installer, halaman error/maintenance |
| Tidak tampil di | email, PDF/export |

## 2. Rendering
- Dirender oleh **core** di semua layout. Theme tidak mengatur dan tidak bisa menghapusnya.
- Gaya (warna, ukuran) menyesuaikan theme agar menyatu dengan desain. **Teks dan tautan tetap.**
- Theme menyediakan slot posisi footer. Jika slot tidak ada, core menyisipkan credit di akhir halaman.

## 3. Dasar hukum
- Lisensi **AGPL-3.0 + syarat tambahan Pasal 7(b)**: atribusi "Powered by Digitalku" beserta tautannya wajib dipertahankan pada semua salinan dan turunan, di footer setiap halaman web.
- Teks syarat ini ada di `LICENSE` setiap repo.

## 4. Penegakan bertahap
Jika credit dihapus, disembunyikan, atau diubah:

| Waktu | Akibat |
|---|---|
| Saat terdeteksi | Banner merah di admin: credit hilang/berubah, kembalikan dalam 3 hari |
| Selama 3 hari | Aplikasi tetap berjalan normal, banner tetap tampil. Notifikasi ke Super Admin |
| Setelah 3 hari | **Aplikasi berhenti melayani** dan menampilkan halaman 503 "pelanggaran atribusi lisensi" |
| Credit dikembalikan | Aplikasi langsung normal kembali, hitungan direset |

- Status atribusi tampil di halaman Health ([09](09-operasional.md) §6).
- Kejadian (terdeteksi, dipulihkan, 503) dicatat di audit log.

## 5. Pemberitahuan ke pengguna (wajib, transparan)
Konsekuensi di atas **diberitahukan secara jelas sebelum dan saat pemakaian**, supaya tidak ada yang terkejut:

| Tempat | Isi |
|---|---|
| `LICENSE` | Syarat atribusi Pasal 7(b) |
| `README.md` setiap repo | Bagian "Atribusi": credit wajib, dan **mengubah atau menghapus credit akan membuat aplikasi menampilkan peringatan lalu berhenti melayani setelah 3 hari** |
| Dokumentasi (`docs/`) | Halaman "Lisensi & Atribusi" dengan penjelasan lengkap dan FAQ |
| Installer, langkah 1 | Ringkasan lisensi + kalimat yang sama, dengan **centang "Saya memahami dan menyetujui"** sebelum lanjut |
| Admin → Sistem → Tentang | Versi, lisensi, dan ketentuan atribusi |
| Banner pelanggaran | Menjelaskan apa yang terjadi, kapan batasnya, dan cara memulihkan |

## 6. Catatan
- Karena kode open source, pengaman teknis bisa dilepas oleh orang yang sengaja melakukannya. **Perlindungan utama adalah lisensi**; penegakan teknis adalah lapisan tambahan.
- Detail implementasi penegakan didokumentasikan di kode, tidak di spesifikasi ini.
