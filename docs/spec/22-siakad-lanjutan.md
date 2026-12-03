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
