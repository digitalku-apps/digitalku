# 02 — Auth & 2FA

Status: disepakati · 2026-11-30
Lokasi: `core/src/Auth/` · Basis: implementasi sendiri + `pragmarx/google2fa` + `bacon/bacon-qr-code`

> Revisi 2026-12-01: Fortify tidak dipakai. Email OTP, paksa setup per role, dan rute di dalam paket core lebih sederhana ditulis sendiri. Library TOTP/QR sama dengan yang dipakai Fortify.

## 1. Login
- Login dengan **username + password**.
- Tidak ada registrasi publik. Akun dibuat oleh admin, lewat import, atau oleh modul/app (mis. Siakad membuat akun mahasiswa).
- App boleh menentukan format username. Contoh: Siakad memakai NIM untuk mahasiswa dan NIP/NIDN untuk dosen.
- Username unik, huruf kecil, `[a-z0-9._-]`, 3–50 karakter.
- Opsi "ingat saya".
- Akun dengan `is_active = false` tidak bisa login.

### Rate limit
- 5 percobaan gagal per menit per kombinasi username + IP.
- Melebihi batas: terkunci 1 menit, terus naik bertahap.
- Percobaan gagal dicatat di audit log.

### Lupa password
- Reset lewat email: masukkan username, link reset dikirim ke email user.
- Hanya bisa jika user punya email **dan** SMTP sudah dikonfigurasi. Jika tidak, tampilkan pesan "hubungi admin".
- Admin bisa me-reset password user dari halaman manajemen user.

## 2. Two-Factor Authentication
### Metode
| Metode | Cara kerja |
|---|---|
| **TOTP** | Aplikasi authenticator (Google Authenticator, Authy, dll). Setup via QR code + konfirmasi kode. |
| **Email OTP** | Kode 6 digit dikirim ke email user saat login. |

- User memilih salah satu metode.
- Kedua metode memberi **8 recovery code** sekali pakai, bisa dibuat ulang.
- Email OTP hanya tersedia jika user punya email terverifikasi dan SMTP sudah dikonfigurasi.
- Rekomendasi yang ditampilkan di UI: TOTP lebih aman, karena email OTP ikut bobol jika email user diretas.

### Aturan email OTP
- Kode 6 digit, berlaku 10 menit.
- Disimpan dalam bentuk hash.
- Maksimal 5 kali salah, setelah itu kode hangus dan harus minta kode baru.
- Kirim ulang: jeda 60 detik, maksimal 5 kali per 15 menit.

### Wajib 2FA
- Diatur per role di Settings → Keamanan.
- Default: wajib untuk **Super Admin** dan **Admin**.
- User wajib yang belum setup: setelah login langsung diarahkan ke halaman setup 2FA dan tidak bisa membuka halaman lain sampai selesai.
- Super Admin tidak bisa mematikan aturan wajib 2FA untuk role Super Admin.

### Peringatan
- Banner kuning permanen di semua halaman admin selama 2FA user belum aktif (untuk role yang tidak wajib).
- Banner tidak bisa ditutup permanen, hanya disembunyikan untuk sesi itu.

### Reset 2FA
- Admin bisa me-reset 2FA milik user lain. Butuh konfirmasi password admin dan tercatat di audit log.
- Hanya Super Admin yang bisa me-reset 2FA milik Admin atau Super Admin lain.
- Darurat (semua Super Admin terkunci): `php artisan dk:2fa:reset {username}`.

## 3. Keamanan sesi
- Driver sesi: `database`, supaya daftar sesi aktif bisa ditampilkan.
- Halaman profil menampilkan perangkat/sesi aktif (browser, OS, IP, terakhir aktif) dan tombol "keluar dari perangkat lain".
- Login dari perangkat baru: notifikasi email (jika user punya email dan SMTP aktif) + notifikasi in-app.
- Konfirmasi ulang password (berlaku 15 menit) sebelum aksi sensitif:
  - ganti email atau password
  - mengubah atau mematikan 2FA
  - melihat recovery code
  - backup & restore
  - mengubah role atau permission
  - aksi pada modul (aktifkan, nonaktifkan, uninstall)
- Ganti password: semua sesi lain otomatis di-logout.

## 4. Pengaturan
Kategori **Keamanan**:

| Card | Field | Default |
|---|---|---|
| Password | Panjang minimal | 8 |
| | Wajib huruf besar / angka / simbol | ya / ya / tidak |
| | Tolak password yang pernah bocor (HIBP) | tidak (butuh internet) |
| Two-Factor | Role yang wajib 2FA | Super Admin, Admin |
| | Metode yang diizinkan | TOTP, Email |
| Sesi | Masa berlaku sesi (menit) | 120 |
| | Notifikasi login perangkat baru | ya |
| Login | Batas percobaan gagal / menit | 5 |

## 5. Skema data
### `users` (kolom tambahan)
| Kolom | Tipe | Catatan |
|---|---|---|
| `username` | string(50), unique | identitas login |
| `email` | string, unique, **nullable** | untuk reset password & email OTP |
| `email_verified_at` | timestamp, nullable | |
| `two_factor_method` | enum(`totp`, `email`), nullable | null = belum aktif |
| `two_factor_secret` | text, encrypted, nullable | khusus TOTP |
| `two_factor_recovery_codes` | text, encrypted, nullable | |
| `two_factor_confirmed_at` | timestamp, nullable | |
| `is_active` | boolean | |
| `locale` | string(10), nullable | bahasa pilihan user |
| `last_login_at`, `last_login_ip` | | |

### `dk_user_devices`
| Kolom | Catatan |
|---|---|
| `user_id` | |
| `fingerprint` | hash dari user agent + IP subnet |
| `user_agent` | |
| `ip` | |
| `first_seen_at`, `last_seen_at` | |

Kode email OTP disimpan di cache (hash + jumlah percobaan + waktu kedaluwarsa). Tidak perlu tabel.

## 6. Alur login
```
username + password
  ├─ gagal → rate limit, audit log
  └─ benar
       ├─ akun nonaktif → tolak
       ├─ 2FA aktif
       │    ├─ TOTP  → minta kode authenticator / recovery code
       │    └─ Email → kirim OTP → minta kode / recovery code
       │         └─ benar → masuk
       └─ 2FA belum aktif
            ├─ role wajib 2FA → paksa ke halaman setup 2FA
            └─ tidak wajib → masuk + banner peringatan
  setelah masuk: catat perangkat → perangkat baru? kirim notifikasi
```

## 7. Halaman
| Halaman | Bentuk |
|---|---|
| Login, tantangan 2FA, lupa password, reset password | Layout auth (tanpa sidebar) |
| Setup 2FA (pilih metode, QR, konfirmasi, recovery code) | Halaman penuh |
| Profil → Keamanan (password, 2FA, perangkat) | Halaman, aksi edit di drawer kanan |
| Konfirmasi password | Halaman auth (modal tengah menyusul) |

## 8. Perintah CLI
| Perintah | Fungsi |
|---|---|
| `dk:2fa:reset {username}` | Reset 2FA (darurat) |
| `dk:user:password {username}` | Set password baru |
| `dk:user:unlock {username}` | Buka kunci rate limit |
