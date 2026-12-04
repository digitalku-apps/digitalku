# 22 — Siakad Kampus: fitur lanjutan (setelah MVP)

Status: dikerjakan · 2026-12-03 (default dipilih Claude, permintaan "selesaikan fitur 9")

Melengkapi spec 20. Kode tetap di `app/Siakad/...`, tabel `sia_*`, permission `siakad.*`.

## 1. Kuesioner dosen (EDOM)

- Mahasiswa menilai **setiap dosen pengampu** tiap kelas di KRS **disetujui** semester aktif, sekali, skala 1–5 + saran opsional.
- Pertanyaan dikelola di **Data master → Pertanyaan EDOM** (per bahasa, kelompok, urutan, aktif). Migrasi mengisi 8 pertanyaan standar.
- Anonim: `sia_edom_isi` hanya mencatat siapa sudah mengisi (mencegah dobel); jawaban di `sia_edom_respon` tanpa mahasiswa.
- Hasil (rata-rata per pertanyaan, saran acak) tampil hanya bila responden ≥ **minimal responden** (bawaan 3).
  Dosen: kelas sendiri (**Mengajar → Hasil kuesioner**); staf `siakad.edom.view`: sesuai cakupan data (**Akademik → Rekap EDOM**).
- Pengaturan **Akademik → Kuesioner dosen**: buka pengisian (bawaan mati), wajib isi sebelum KHS (bawaan mati), minimal responden.
  Bila wajib: KHS semester aktif & transkrip semester itu tersembunyi (IPK sampai semester sebelumnya) sampai semua kuesioner diisi.
- Permission: `siakad.edom.{view,create,update,delete}` (staf), `siakad.edom.isi` (mahasiswa), `siakad.edom.hasil` (dosen).

## 2. Penerimaan mahasiswa baru (PMB)

- **Gelombang** (`sia_pmb_gelombang`, Data master → Gelombang PMB): nama, angkatan, mulai–selesai (inklusif), biaya (info), keterangan, aktif.
  Formulir publik terbuka bila ada gelombang aktif yang tanggalnya mencakup hari ini; menu situs "PMB" muncul otomatis. Gelombang berpendaftar tidak bisa dihapus.
- **Formulir publik** `/pmb` (theme page `pmb`, fallback app): biodata, kontak, sekolah asal, pilihan prodi 1 (wajib) & 2 (opsional, beda), kelas program,
  pas foto (≤ 2 MB) & ijazah/SKL (≤ 5 MB) di disk **privat**, pernyataan. Anti-spam: honeypot + batas 5 pendaftaran/jam per IP.
  Nomor `PMB{angkatan}-{urut 4 digit}`; email konfirmasi (gagal kirim tidak membatalkan pendaftaran).
- **Cek status** `/pmb/status` (theme page `pmb-status`): nomor + tanggal lahir (batas 20 cek/10 menit per IP); menampilkan status, prodi diterima, catatan keputusan, langkah berikutnya.
- **Alur** (Akademik → PMB, `siakad.pmb.update`): baru → diverifikasi → diterima (di salah satu pilihan, catatan opsional) / ditolak; keputusan dikirim via email.
  **Jadikan mahasiswa**: NIM disarankan `angkatan + kode prodi + urut 3 digit` (divalidasi pola NIM & unik), membuat mahasiswa aktif (status masuk baru, jalur "PMB {gelombang}") + akun login (kredensial tampil sekali).
- Cakupan data: pendaftar mengikuti **prodi pilihan 1** (kaprodi hanya prodinya). Berkas hanya dibuka staf yang boleh melihat pendaftar.
- Permission `siakad.pmb.{view,create,update,delete}`: BAAK/admin penuh, kaprodi lihat.
- Di luar cakupan: pembayaran online biaya pendaftaran (menunggu `module-payment`), tes/ujian online, kuota per prodi.
