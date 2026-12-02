# Lisensi & Atribusi

Semua aplikasi Digitalku (core, app, modul, theme) dirilis dengan **AGPL-3.0-only** ditambah satu syarat tambahan
sesuai Pasal 7(b): credit atribusi wajib dipertahankan.

## Apa yang wajib
- Setiap halaman web (admin dan situs publik) menampilkan **"Powered by Digitalku"** dengan tautan ke https://www.digitalku.com.
- Credit dirender otomatis oleh core di semua layout bawaan. Theme cukup memanggil `<x-dk::theme.body />`.
- Email, PDF, ekspor Excel, dan respons API **tidak** wajib memuat credit.

## Yang boleh
- Memakai, mengubah, dan mendistribusikan ulang aplikasi secara gratis, termasuk untuk kebutuhan komersial.
- Mengganti logo, nama aplikasi, warna, dan theme.
- Memindahkan posisi credit atau menyesuaikan gayanya (ukuran, warna) selama tetap terlihat dan terbaca.

## Yang tidak boleh
- Menghapus, menyembunyikan, atau mengubah teks/tautan credit.
- Menghapus pemberitahuan lisensi dari kode sumber.

## Apa yang terjadi bila credit hilang
1. Aplikasi mendeteksi halaman tanpa credit, mencatatnya di Audit log, dan mengirim notifikasi ke Super Admin.
2. Admin melihat banner peringatan berisi batas waktu; status juga tampil di **Alat → Kesehatan**.
3. Bila tidak diperbaiki dalam **3 hari**, bagian yang bermasalah (situs publik atau admin) berhenti melayani dengan
   halaman 503 yang menjelaskan alasannya. Bagian lain tetap berjalan sehingga admin bisa memperbaikinya.
4. Begitu credit kembali tampil, aplikasi pulih otomatis tanpa perlu menghubungi siapa pun.

Konsekuensi ini dijelaskan di `LICENSE`, README, halaman **Tentang**, dan langkah persetujuan di installer.

## FAQ
**Apakah ada pelacakan atau pengiriman data ke Digitalku?**
Tidak. Semua pemeriksaan berjalan lokal di server Anda. Tidak ada data yang dikirim ke luar.

**Credit hilang karena saya membuat theme sendiri. Bagaimana memperbaikinya?**
Pastikan layout memanggil `<x-dk::theme.body />` sebelum `</body>`, atau `<x-dk::credit />` di footer.

**Bisakah credit dihapus dengan izin khusus?**
Hubungi Digitalku melalui https://www.digitalku.com untuk menanyakan lisensi terpisah.

**Apakah kode yang saya ubah juga harus dibuka?**
Ya, sesuai AGPL-3.0: bila aplikasi yang diubah dijalankan untuk pengguna melalui jaringan, kode sumbernya harus
tersedia bagi pengguna tersebut.
