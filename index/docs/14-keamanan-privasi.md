# 14 — Model keamanan & privasi

## Autentikasi

- Login dengan **username** + password. Tidak ada pendaftaran publik untuk admin (akun dibuat admin).
- **2FA**: TOTP (aplikasi authenticator) atau OTP email, 8 kode pemulihan sekali pakai. Bisa diwajibkan per role
  (Pengaturan → Keamanan). Disarankan wajib untuk Super Admin dan Admin.
- Kunci akun sementara setelah beberapa kali gagal login.
- Sesi disimpan di database: daftar perangkat aktif di Profil → Keamanan, tombol keluar dari perangkat lain.
- Login dari perangkat baru → notifikasi.
- **Konfirmasi ulang password** (berlaku 15 menit) sebelum aksi sensitif: ganti email/password, ubah 2FA, lihat kode
  pemulihan, backup/restore, ubah role/izin, aksi modul.
- Ganti password → semua sesi lain keluar.
- Pelanggan toko online memakai guard terpisah dari admin.

## Otorisasi

- Role + izin granular `{paket}.{resource}.{aksi}`; menu, route, dan tombol difilter izin.
- **Data scope**: user hanya melihat data dalam cakupannya (mis. prodi, wilayah, milik sendiri).
- Tidak ada eskalasi: user tidak bisa memberi izin yang tidak ia punya, dan tidak bisa mengubah role-nya sendiri.
- **Impersonate** untuk dukungan: dibatasi (tidak bisa ke halaman keamanan/role), berakhir 30 menit, tercatat di audit.
- Token API: izin terbatas per token, rate limit, kedaluwarsa, bisa dicabut.

## Perlindungan data

| Data | Perlakuan |
|---|---|
| Password, OTP email | Hash |
| Rahasia 2FA, kredensial pihak ketiga (Feeder, Midtrans, Biteship, SMTP) | Terenkripsi (`APP_KEY`), tidak pernah ditulis ke log |
| NIK, No. KK (Web Desa) | Terenkripsi + hash untuk pencarian, ditampilkan tersamar (`3201********0184`) |
| Data warga di situs publik | Hanya agregat; nama pada cek surat dan daftar pengaduan disamarkan |
| Berkas privat (dokumen, lampiran) | Disk privat, diakses lewat tautan bertanda tangan |
| Ekspor | Tautan bertanda tangan, kedaluwarsa 24 jam |

Data demo selalu fiktif (NIK berkode wilayah 3201 99).

## Aplikasi web

- Proteksi CSRF, XSS (isi editor disanitasi dengan `symfony/html-sanitizer`), SQL injection (query builder/Eloquent).
- Validasi tipe berkas dengan `finfo`, bukan ekstensi saja.
- Rate limit pada login, OTP, formulir publik (pengaduan, kontak, pengajuan surat).
- Theme tanpa PHP; CSS/JS kustom frontend hanya oleh Super Admin dan bisa dimatikan darurat (`dk:custom-code:disable`).
- Rilis ditandatangani Ed25519; update menolak zip yang tanda tangan atau checksum-nya tidak cocok.

## Audit

Aksi penting tercatat (siapa, kapan, apa, nilai sebelum/sesudah): login, perubahan data, izin, settings, backup,
update, impersonate. Retensi default 365 hari.

## Kepatuhan UU PDP (UU 27/2022)

Aplikasi menyediakan alat; kepatuhan tetap tanggung jawab institusi pengelola (pengendali data).

| Prinsip | Dukungan aplikasi |
|---|---|
| Minimisasi | Formulir publik hanya meminta data yang diperlukan |
| Keamanan | Enkripsi, 2FA, izin, audit, backup |
| Pembatasan akses | Role, izin, data scope |
| Retensi | Masa simpan bisa diatur, penghapusan otomatis |
| Transparansi | Pengelola bisa membuat halaman statis Kebijakan Privasi |
| Hak subjek data | Data bisa diekspor, diperbaiki, dan dihapus oleh admin |

Rekomendasi bagi pengelola: tunjuk penanggung jawab data, isi kebijakan privasi, wajibkan 2FA bagi admin, backup
terenkripsi di luar server, tinjau akses berkala.

## Melaporkan celah

Secara privat lewat GitHub Security Advisories di monorepo (tab Security → Report a vulnerability). Jangan lewat
issue publik. Target respons 3 hari kerja.
