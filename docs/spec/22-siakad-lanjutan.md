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

## 3. Wisuda & yudisium

- **Periode wisuda** (`sia_wisuda_periode`, Data master → Periode wisuda): nama, tanggal & tempat wisuda, masa pendaftaran (inklusif), keterangan, aktif. Periode berpeserta tidak bisa dihapus.
- **Mahasiswa** (Akademik saya → Wisuda, `siakad.wisuda.daftar`): melihat syarat — status aktif, SKS lulus ≥ `prodi.sks_lulus`, IPK ≥ minimal (bawaan 2,00),
  tidak ada tagihan belum lunas (bisa dimatikan) — lalu mendaftar dengan judul tugas akhir pada periode terbuka. Satu pendaftaran berjalan; yang ditolak boleh mengajukan ulang.
  IPK/SKS/predikat dicatat saat mendaftar.
- **Staf** (Akademik → Wisuda & yudisium, `siakad.wisuda.update`): setujui/tolak dengan catatan (tampil ke mahasiswa); hapus pengajuan (`delete`).
  **Yudisium** per periode: nomor SK + tanggal → semua peserta disetujui (dalam cakupan) yang belum yudisium mendapat IPK/SKS/predikat final, SK di peserta & mahasiswa
  (`nomor_sk_yudisium`, `tanggal_sk_yudisium`), status mahasiswa **lulus** (riwayat status, akun mengikuti aturan status). Peserta yang sudah yudisium tidak bisa diubah.
- **Predikat** (SN-Dikti sarjana): > 3,50 dengan pujian, 3,01–3,50 sangat memuaskan, 2,76–3,00 memuaskan; di bawahnya tanpa predikat. Syarat masa studi untuk "dengan pujian" belum dihitung.
- **Cetak** daftar peserta disetujui per periode (urut prodi, NIM).
- Pengaturan **Akademik → Wisuda**: IPK minimal, wajib lunas. Cakupan data: prodi mahasiswa; mahasiswa hanya miliknya.
- Permission `siakad.wisuda.{view,create,update,delete,daftar}`: BAAK/admin penuh, kaprodi lihat, mahasiswa daftar.
- Di luar cakupan: nomor ijazah/cetak ijazah & SKPI, biaya wisuda otomatis, undangan.

### 3a. Cetak ijazah

- Peserta yang sudah yudisium: staf mengisi **nomor ijazah** (PIN PDDikti, unik; disimpan di mahasiswa, ikut Feeder lulus/keluar), lalu **cetak ijazah** satuan atau semua lulusan per periode
  (A4 lanskap, satu lembar per lulusan, "Simpan sebagai PDF" dari browser).
- Isi: nama PT, kode PT, nomor ijazah, nama, NIM, tempat/tanggal lahir, fakultas, prodi, tanggal lulus + nomor SK yudisium, IPK & predikat, gelar (`prodi.gelar`).
- Pengaturan **Kampus → Ijazah**: kota penerbitan, hingga 2 penanda tangan (jabatan, nama, NIP/NIDN; bawaan "Rektor"). Penanda tangan per fakultas belum didukung.
- Di luar cakupan: blanko berpengaman/hologram, SKPI, tanda tangan elektronik.

## 4. Alumni & tracer study

- Lulusan (status **lulus**, akun tetap aktif) mengisi **Tracer study** (menu Akademik saya, hanya tampil untuk lulusan; `siakad.tracer.isi`) dan boleh memperbarui kapan saja (satu isian per lulusan, `sia_tracer`).
- Pertanyaan inti tracer study nasional: status (bekerja, wiraswasta, studi lanjut, mencari kerja, belum memungkinkan bekerja); bila bekerja/wiraswasta: waktu tunggu (bulan),
  instansi, jenis & tingkat instansi, jabatan, kota, kesesuaian bidang (5 skala), pendapatan (rentang, opsional); bila studi lanjut: perguruan tinggi; kontak & saran.
  Jawaban yang tidak relevan dikosongkan saat status berubah.
- **Akademik → Alumni & tracer study** (`siakad.tracer.view`, cakupan prodi): indikator per prodi/tahun lulus — tingkat respons, terserap (bekerja/wiraswasta/studi lanjut),
  rata-rata waktu tunggu & % ≤ 6 bulan, % bidang sesuai (erat/sangat erat) — plus distribusi status & kesesuaian, dan tabel lulusan (filter belum mengisi, ekspor).
- Di luar cakupan: kuesioner pengguna lulusan (employer), pengingat otomatis, pelaporan ke portal tracer Kemdikbud.

## 5. Presensi mandiri (`module-attendance`)

- Modul generik (dipakai juga Siakad Sekolah nanti): app mendaftarkan sumber `AttendanceSource`; Siakad Kampus memakai `siakad.pertemuan` (`App\Siakad\Presensi\PertemuanSource`).
- Dosen pengampu (atau staf yang boleh mengubah presensi) membuka **presensi mandiri** di halaman pertemuan: kode 6 karakter + QR, lama sesi, opsi kode berganti berkala & batas lokasi.
- Mahasiswa peserta (KRS disetujui, status aktif) presensi lewat menu **Presensi mandiri** atau memindai QR → status **hadir** (keterangan "Presensi mandiri").
- Saat sesi ditutup (manual/kedaluwarsa): peserta yang belum presensi dan masih "hadir" bawaan tanpa keterangan menjadi **alpa**; izin/sakit/berketerangan tidak diubah. Dosen tetap bisa mengoreksi.
- Permission: `attendance.sessions.host` (dosen, BAAK), `attendance.sessions.checkin` (mahasiswa), `attendance.sessions.settings` (BAAK). Pengaturan di kategori Presensi mandiri.

## 6. Pembayaran online (`module-payment`, Midtrans)

- Modul generik: app mendaftarkan resolver per jenis tagihan (`PayableResolver`); Siakad Kampus memakai `siakad.tagihan` (`App\Siakad\Keuangan\Online\TagihanPayable`).
- Mahasiswa pemilik tagihan terbuka melihat kartu **Bayar online** di detail tagihan (hanya bila Midtrans aktif & server key diisi): jumlah = sisa tagihan dikurangi bukti transfer yang masih menunggu,
  dibulatkan ke rupiah. Diarahkan ke halaman Snap (VA, e-wallet/QRIS, kartu — sesuai akun Midtrans).
- Konfirmasi hanya dari Midtrans (notifikasi bertanda tangan + cek status API, jumlah dicocokkan): dicatat sebagai pembayaran **diterima** metode `online` dengan nomor kuitansi,
  tagihan dihitung ulang; sekali saja walau notifikasi berulang. Bila tagihan sudah lunas lebih dulu, dana tidak diterapkan dan dicatat di audit (refund oleh keuangan).
- Pengaturan **Pembayaran → Midtrans** (sandbox/production, server key terenkripsi, batas waktu, metode); URL notifikasi ditampilkan untuk ditempel di dashboard Midtrans. Role keuangan melihat **Transaksi pembayaran**.
- Di luar cakupan: biaya pendaftaran PMB online, cicilan terjadwal, refund otomatis.
