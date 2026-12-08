# 16 — Roadmap & status

Sumber rinci: [`TODO.md`](https://github.com/digitalku-apps/digitalku/blob/main/TODO.md) di monorepo. Diperbarui: 2026-12-08.

## Selesai

| Fase | Isi |
|---|---|
| 0 — Fondasi repo | Monorepo, split, CI, skrip build, lisensi |
| 1 — Core | Modul, izin, menu, settings, UI kit, auth + 2FA, user, audit, multi-bahasa, notifikasi, theme engine, sistem |
| 2 — Modul bersama | installer, updater, backup, media, import-export, seo, api |
| 3 — Siakad Kampus | MVP + lanjutan (EDOM, PMB, wisuda, alumni, presensi mandiri, pembayaran online, Feeder) — rilis 1.0.1 |
| 4 — App berikutnya | Toko Online 1.0.0, Portal Berita 1.0.0, Web Desa 1.0.0 |

## Berikutnya

| Rencana | Status |
|---|---|
| `app-siakad-sekolah` + `module-dapodik` | Belum mulai |
| Kependudukan lengkap Web Desa (mutasi lahir/mati/pindah/datang, KK & anggota, bansos) | Dibutuhkan; spec dulu |
| Konten multibahasa (terjemahan artikel berita & konten situs desa) | Disetujui, dikerjakan nanti |
| TTE resmi (BSrE) untuk surat desa, opsional per desa | Dikerjakan nanti |
| Registry theme resmi + unduh theme dari dalam app | Direncanakan |
| Dukungan theme premium (entitlement di registry) | Direncanakan |
| `module-elearning` (materi, tugas, kuis; untuk Siakad Kampus & Sekolah) | Direncanakan |
| Otomasi rilis: rilis modul memicu patch app yang memakainya; manifest mencantumkan versi bundel | Direncanakan (spec 09 §5) |
| Upgrade ke Laravel 14 | Direncanakan |
| Packagist untuk core & modul (sinkron otomatis) | Menunggu izin OAuth dari owner org |

## Tidak termasuk (keputusan)

- Notifikasi WhatsApp.
- Multi-tenant (satu instalasi = satu institusi).
- Payment gateway di core (hanya lewat `module-payment`).
- Paket Softaculous/Installatron.
