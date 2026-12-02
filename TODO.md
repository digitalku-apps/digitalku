# TODO — Digitalku Apps

Daftar kerja berurutan. Centang `[x]` saat selesai (di commit yang sama dengan pekerjaannya).
Spesifikasi lengkap ada di [`docs/spec/`](docs/spec/).

Legenda: **[spec NN]** = file spesifikasi terkait.

---

## Fase 0 — Fondasi repo ✅
- [x] Spesifikasi platform & core (`docs/spec/00`–`10`)
- [x] Monorepo: `core/`, `apps/`, `modules/`, `themes/`, `tools/`, `docs/`
- [x] Kerangka paket `core` (PHP 8.4, Laravel 13, Pest, Larastan, Pint)
- [x] `apps/app-siakad-kampus` (Laravel 13) terhubung ke core via path repository
- [x] LICENSE AGPL-3.0 + syarat atribusi Pasal 7(b)
- [x] CI: core (PHP 8.4/8.5) + app (× SQLite/MySQL/MariaDB/PostgreSQL)
- [x] Workflow auto-split + `split.json`
- [x] `tools/build/check.sh` dan `tools/build/release.sh` (zip rilis)
- [x] Repo GitHub `digitalku-apps/digitalku`, `core`, `app-siakad-kampus`
- [ ] Buat secret `SPLIT_TOKEN` (fine-grained PAT, akses tulis ke repo tujuan) lalu aktifkan lagi trigger push/tag di `.github/workflows/split.yml`
- [ ] Daftarkan `digitalku-apps/core` di Packagist (setelah split pertama)

---

## Fase 1 — Core ✅

### 1.1 Module manager ✅ [spec 01 §5]
- [x] Discovery (Composer type `digitalku-module` + `dk.modules.paths`)
- [x] Status di `dk_modules` + cache `bootstrap/cache/dk-modules.php`
- [x] Cek dependensi (versi core & modul), cegah nonaktif jika masih dibutuhkan
- [x] `ModuleServiceProvider` (config, migrasi, view, lang, route web/admin/api)
- [x] Perintah `dk:module:list|enable|disable|sync|cache`
- [x] Uninstall modul (rollback migrasi, hapus permission, status "belum terpasang" agar tidak aktif lagi saat sync; `dk:module:uninstall`, konfirmasi + password di UI)
- [x] Halaman admin Modul (daftar, status, dependensi, aktifkan/nonaktifkan/copot)

### 1.2 Role & permission ✅ [spec 03]
- [x] `PermissionRegistry`: role, permission `{grup}.{resource}.{aksi}`, default grant + pengecualian
- [x] Sinkronisasi tanpa menimpa perubahan admin, opsi prune, `dk:permissions:sync`
- [x] Role core `super-admin` / `admin` / `user`, Super Admin bypass semua gate
- [x] Tabel spatie berprefix `dk_`, trait `HasAccess`
- [x] Data scope: `dk_role_scopes`, registry jenis scope (hierarki, `self`), trait `HasDataScope`, cek di policy (`isWithinDataScope`)
- [x] Impersonate: mulai/berhenti, batas 30 menit, aksi terblokir, banner, audit
- [x] Halaman Role (matriks permission di drawer, tanpa eskalasi hak, role sistem terlindungi)
- [x] `dk:role:assign {username} {role}`

### 1.3 Menu registry ✅ [spec 08 §2]
- [x] Grup, item, anak, filter permission, badge, status aktif
- [x] Menu core (dashboard, pengguna, peran, pengaturan, modul, alat)

### 1.4 Settings ✅ [spec 04]
- [x] Registry Kategori → Card → Field (21 tipe), validasi, `visibleWhen`, aksi card, keyword
- [x] Store (hanya nilai berubah, secret terenkripsi, cache), reset per field/card
- [x] Preferensi per user (`userOverridable`)
- [x] Export/import JSON dengan preview
- [x] Pencarian multi-bahasa
- [x] Kategori core + label id/en, helper `setting()` / `preference()`, perintah `dk:settings:*`
- [x] Terapkan settings ke config Laravel (SMTP & pengirim → `mail` saat mailer dibuat; bahasa default → middleware 1.10; zona waktu dipakai per tampilan, `app.timezone` tetap)
- [x] Riwayat perubahan ke audit log (secret disamarkan)
- [x] Halaman Settings (sidebar kategori, card, simpan per card, cari `/`, export/import, reset per card, aksi card "Kirim email tes")
- [x] Halaman Profil → Preferensi (+ tombol terang/gelap di topbar tersimpan ke preferensi user)

### 1.5 UI kit — fondasi ✅ [spec 08, spec 05 §6]
- [x] Pipeline aset core: Vite + Tailwind v4, preset `core/resources/css/dk.css` + `dk.js` (diimpor app), build ikut rilis
- [x] Token warna: brand color → shade 50–950 (OKLCH) → CSS variables di `<head>`, auto secondary/accent
- [x] Dark mode (terang/gelap/sistem; tamu: browser, login: preferensi user)
- [x] Font Google (heading/body dari settings) + fallback sistem
- [x] Layout `auth`, `admin`, `installer`, `blank`
- [x] Layout admin: sidebar dari `MenuRegistry` (collapse, off-canvas di HP), topbar, breadcrumb, header halaman
- [x] Slot banner sistem (impersonate, maintenance, 2FA belum aktif, mode demo)
- [x] Credit footer di semua layout [spec 10]
- [x] Komponen dasar: button, badge, alert, card, stat-card, dropdown, tabs, avatar, tooltip, empty-state, skeleton
- [x] Komponen form: input, textarea, select, checkbox, radio, toggle, field-group (label/help/error)
- [x] Drawer (kanan/LTR, kiri/RTL, ukuran, tumpuk, Esc, peringatan perubahan) + confirm (confirm-password → 1.6)
- [x] Toast
- [x] Properti logis Tailwind saja + cek otomatis di CI (larang `ml-`, `left-`, `text-left`, …)
- [x] Halaman demo `/admin/dev/ui` (hanya `local`)
- [x] Route admin dasar + dashboard kosong

### 1.6 Auth & 2FA ✅ [spec 02]
- [x] Kolom user: `username`, email nullable, `two_factor_*`, `is_active`, `locale`, `last_login_*`
- [x] Login dengan username (tanpa Fortify), rate limit, akun nonaktif ditolak
- [x] Lupa/reset password (hanya jika ada email + SMTP)
- [x] 2FA TOTP (QR + konfirmasi) + 8 recovery code
- [x] 2FA email OTP (6 digit, 10 menit, maks 5 salah, jeda kirim ulang)
- [x] Wajib 2FA per role (paksa ke halaman setup), banner peringatan
- [x] `dk:2fa:reset`
- [x] Reset 2FA oleh admin dari UI (konfirmasi password, aturan Super Admin)
- [x] Sesi `database`, daftar perangkat (`dk_user_devices`), logout perangkat lain, notifikasi perangkat baru (email; in-app menyusul 1.11)
- [x] Konfirmasi password untuk aksi sensitif (15 menit)
- [x] Aturan password dari settings
- [x] Halaman: login, tantangan 2FA, setup 2FA, kode pemulihan, konfirmasi password
- [x] Halaman: lupa/reset password, Profil → Keamanan (ganti password di drawer)
- [x] `dk:user:password`, `dk:user:unlock`

### 1.7 UI kit — data ✅
- [x] Table builder (cari, filter + drawer filter, sort, pagination, kolom pilihan, bulk action, state di URL, kartu di HP; hook `scope()` — data scope otomatis bersama item "Data scope" di 1.2)
- [x] Form builder (drawer/halaman, grid, validasi realtime, tab/section, Ctrl/Cmd+S)
- [x] Field `translatable` (tab bahasa), `date`, `file/image` (upload langsung; via media manager menyusul module-media), `color`, `code`, `multiselect` dengan pencarian
- [x] Editor Tiptap (ekstensi MIT, sanitasi HTML di server; gambar via URL — media manager menyusul)
- [x] Chart (Chart.js — ApexCharts v4+ bukan MIT lagi)
- [x] Command palette Ctrl/Cmd+K + `CommandRegistry`, daftar shortcut (`/`, `?`, Ctrl/Cmd+S)
- [x] Dashboard widget registry

### 1.8 Manajemen user ✅
- [x] Daftar user (table builder), buat/edit di drawer, aktif/nonaktif, reset password, reset 2FA, hapus
- [x] Beri role + scope (aturan: Super Admin hanya oleh Super Admin, Super Admin aktif terakhir dilindungi)
- [x] Profil: data diri, foto, keamanan, preferensi (zona waktu, format tanggal, mode tampilan, kepadatan, bahasa)
- [x] Titik sambung profil (`ProfileRegistry`, hook modul `profile()`) — UI token API dipasang `module-api` (Fase 2)

### 1.9 Audit log ✅ [spec 09 §2]
- [x] `spatie/laravel-activitylog` (tabel `dk_audit_log`), trait `Auditable`, `Audit::record()`, kejadian sistem (login/gagal/logout, 2FA, password, settings, role + cakupan, modul) — impersonate dicatat bersama fiturnya di 1.2
- [x] Samarkan nilai sensitif (password, secret, token, recovery codes, api key + `dk.audit.sensitive`)
- [x] Halaman audit (filter modul/aktivitas/user/tanggal, diff di drawer, export CSV; tidak bisa diedit/dihapus)
- [x] Hapus otomatis sesuai masa simpan (default 365 hari, 0 = selamanya) — `dk:audit:prune` harian 02:15

### 1.10 Multi-bahasa ✅ [spec 06]
- [x] Middleware penentuan bahasa (admin: preferensi user; frontend: awalan URL via `Route::dkLocalized()`; email: penerima via `PrefersLocale`; CLI: default)
- [x] Pemilih bahasa (topbar admin + halaman login; `<x-dk::locale-links>` + `<x-dk::hreflang>` untuk theme)
- [x] Ubahan terjemahan di DB (`dk_translations`) + loader + cache
- [x] Halaman Terjemahan (filter belum diterjemahkan/sudah diubah, edit inline, kembalikan, export/import JSON)
- [x] `spatie/laravel-translatable` untuk konten
- [x] RTL (`dir`, cermin layout, drawer dari kiri, font Arab) + file bahasa `ar` core
- [x] Bar saran "Halaman ini tersedia dalam …" & peringatan theme tanpa RTL → bersama theme engine
- [x] CI: key bahasa id ↔ en ↔ ar lengkap (test); `dk:lang:missing|export|import`

### 1.11 Notifikasi & email ✅ [spec 09 §3]
- [x] Jenis notifikasi (registry + hook modul), kanal in-app + email, preferensi user (Profil → Notifikasi), tipe wajib; base `DkNotification` (queue)
- [x] Lonceng topbar + halaman semua notifikasi; hapus otomatis sesuai masa simpan (default 90 hari)
- [x] Template email berbranding (logo/nama, warna brand, RTL, tanpa credit — spec 10), tes kirim SMTP (`dk:mail:test` + halaman Log Email), log pengiriman 30 hari

### 1.12 Theme engine ✅ [spec 05]
- [x] `ThemeRegistry` (scan `themes/`), validasi `theme.json` (tanpa PHP, versi core, app)
- [x] Theme aktif, preview per sesi, opsi theme → settings card, fallback view app
- [x] Layout per halaman
- [x] Custom CSS/JS (frontend saja, Super Admin, riwayat 10 versi, toggle, `dk:custom-code:disable`)
- [x] Helper theme: `theme_option()`, `asset_theme()`, `theme_layout()`, `menu()`
- [x] Bar saran bahasa di frontend, peringatan theme tanpa RTL, theme contoh `theme-siakad-kampus/classic`

### 1.13 Sistem ✅
- [x] Health check (registry pemeriksaan, halaman, widget, cek harian + notifikasi Super Admin, login pertama → Health) [spec 09 §6]
- [x] Maintenance mode dari settings (admin tetap masuk, IP pengecualian, teks multi-bahasa, perkiraan selesai, API 503, banner) [spec 09 §7]
- [x] Log viewer (filter level/tanggal/teks, data sensitif disamarkan, unduh/hapus, hapus otomatis sesuai masa simpan) [spec 09 §8]
- [x] Penyimpanan: disk lokal + satu disk remote (S3 / R2 / S3-compatible) + tes koneksi + cek di Health [spec 09 §1]
- [x] Scheduler cadangan tanpa cron (otomatis/cron/cadangan, status di Settings → Sistem) [spec 07 §9]
- [x] Halaman Tentang (versi, lisensi, atribusi, modul & theme, pustaka pihak ketiga)

### 1.14 Atribusi ✅ [spec 10]
- [x] Credit dirender core di semua layout web (termasuk halaman error)
- [x] Penegakan bertahap (banner → 503 setelah 3 hari, pulih otomatis), status di Health, audit
- [x] Pemberitahuan di installer (komponen `<x-dk::license-notice>`; dipasang di langkah installer Fase 2), README, halaman Tentang, `docs/lisensi-atribusi.md`

---

## Fase 2 — Modul bersama ✅
- [x] `module-installer`: web + CLI + `--answers`, langkah bertahap & bisa dilanjutkan, data demo, `DK_INSTALL_TOKEN`, langkah setuju lisensi pakai `<x-dk::license-notice>` [spec 07, 10]
- [x] `module-updater`: cek GitHub Release, backup → unduh → verifikasi checksum + tanda tangan → ganti file → migrasi → rollback [spec 09 §5]
- [x] `module-backup`: dump DB (+ dumper PHP murni), file, tujuan lokal/S3/R2, jadwal, retensi, riwayat, unduh, restore [spec 09 §4]
- [x] `module-media`: media manager, thumbnail/WebP, publik/privat, pindah disk [spec 09 §9]
- [x] Integrasi media: field `image`/`file`, editor Tiptap, logo settings memakai pemilih media (titik ekstensi `Digitalku\Core\UI\MediaPicker`)
- [x] `module-import-export`: Excel/CSV/PDF, template, preview error per baris, queue [spec 09 §10] (titik ekspor `DataTable::exportable()` di core)
- [x] Terjemahan pesan validasi Laravel `id`/`ar` (saat ini pesan validasi tampil dalam bahasa Inggris)
- [x] `module-seo`: meta, OG, sitemap per bahasa, hreflang (core: `page_meta()` + `HeadRegistry`)
- [x] `module-api`: Sanctum, token berizin terbatas (kelola di Profil lewat `ProfileRegistry`), rate limit, OpenAPI [spec 09 §11]
- [x] CI per modul: matrix PHP 8.4/8.5 (pint, phpstan, pest) + `module-backup` di MySQL/MariaDB/PostgreSQL
- [ ] (pemilik repo) Buat repo `module-installer`, `module-updater`, `module-backup`, `module-media`, `module-import-export`, `module-seo`, `module-api` di org `digitalku-apps` (tujuan split)
- [ ] (pemilik repo) `php tools/build/sign.php keygen`, simpan kunci rahasia, isi kunci publik di `apps/app-siakad-kampus/config/dk-updater.php`

---

## Fase 3 — Siakad Kampus (MVP)
- [x] Spesifikasi modul Siakad (`docs/spec/20-siakad-kampus.md`)
- [x] Role: BAAK, Kaprodi, Dosen, Mahasiswa, Keuangan + scope `fakultas` / `prodi`
- [x] Master: fakultas, prodi, tahun akademik, semester, kurikulum, mata kuliah, ruang (kelas kuliah → bersama jadwal)
- [x] Dosen & mahasiswa (biodata, status, angkatan, dosen wali)
- [x] Jadwal kuliah (kelas kuliah, dosen pengampu, cek bentrok, salin tahun lalu, jadwal mingguan + cetak)
- [x] KRS + persetujuan dosen wali (batas SKS IPS/paket, prasyarat, bentrok, kuota, periode, cetak; syarat lunas lewat hook `KrsRequirement` → #129)
- [x] Presensi (pertemuan + berita acara, hadir/izin/sakit/alpa, rekap per mahasiswa & kelas, syarat UAS `Kehadiran::memenuhiSyaratUjian()`)
- [x] Nilai, KHS, transkrip, IPS/IPK
- [x] Keuangan: tagihan UKT/SPP, pembayaran, syarat KRS lunas
- [x] `module-feeder`: Neo Feeder PDDikti
- [ ] Langkah installer Siakad (tahun akademik awal) + data demo
- [ ] Theme frontend bawaan (2–3) di `themes/theme-siakad-kampus/`
- [ ] Rilis `app-siakad-kampus-v1.0.0`

---

## Fase 4 — Aplikasi berikutnya
- [ ] `app-siakad-sekolah` + `module-dapodik`
- [ ] `app-ecommerce` + `module-payment` + `module-shipping` (toko online + kasir)
- [ ] `app-berita`
- [ ] `app-webdesa`

## Nanti
- [ ] Theme registry resmi + download theme dari dalam app (`theme-registry`)
- [ ] Dukungan theme premium (entitlement di registry)
- [ ] Upgrade ke Laravel 14
