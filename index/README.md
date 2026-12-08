# Digitalku Apps — Index

Pintu masuk dokumentasi seluruh sistem **Digitalku Apps**: kumpulan aplikasi Laravel open source (Siakad Kampus,
Toko Online, Portal Berita, Web Desa, dan berikutnya) yang dibangun di atas satu paket `core`.

Repo ini untuk **manusia dan AI**. Isinya menjelaskan peta repo, cara memasang, memperbarui, dan membangun app,
modul, atau theme baru, serta tugas pemilik org.

> Repo ini adalah salinan read-only hasil auto-split dari monorepo
> [`digitalku-apps/digitalku`](https://github.com/digitalku-apps/digitalku) (folder `index/`).
> Ubah dokumentasi di monorepo, bukan di sini.

## Mulai dari sini

| Saya ingin… | Baca |
|---|---|
| **Belajar memakai app (staf, operator, warga)** | **[Panduan pengguna](panduan/README.md)** |
| Memahami susunan repo dan paket | [Struktur repository](docs/01-struktur-repository.md) |
| Memasang app di server / hosting | [Instalasi](docs/02-instalasi.md) |
| Memperbarui instalasi, atau merilis versi baru | [Update & rilis](docs/03-update-dan-rilis.md) |
| Menyiapkan lingkungan development | [Alur kerja development](docs/04-alur-kerja-development.md) |
| Membuat app baru | [Membuat app](docs/05-membuat-app.md) |
| Membuat modul baru | [Membuat modul](docs/06-membuat-modul.md) |
| Membuat theme baru | [Membuat theme](docs/07-membuat-theme.md) |
| Mencari perintah `php artisan dk:*` | [Referensi CLI](docs/08-referensi-cli.md) |
| Membangun halaman admin dengan API core | [API core](docs/10-api-core.md) |
| Mengatasi masalah | [Troubleshooting & FAQ](docs/11-troubleshooting.md) |
| Menyiapkan server (cPanel, Nginx, Apache, worker) | [Panduan hosting](docs/12-hosting.md) |
| Backup, restore, pindah server | [Panduan operator](docs/13-panduan-operator.md) |
| Memahami keamanan & privasi (UU PDP) | [Keamanan & privasi](docs/14-keamanan-privasi.md) |
| Melihat diagram sistem | [Arsitektur](docs/15-arsitektur.md) |
| Melihat rencana ke depan | [Roadmap](docs/16-roadmap.md) |
| Mengartikan istilah (KRS, APBDes, SKU…) | [Glosarium](docs/17-glosarium.md) |
| Tahu versi core/modul di tiap rilis | [Matriks versi](docs/18-matriks-versi.md) |
| Mengurus org GitHub, secret, kunci rilis | [Tugas owner](docs/09-tugas-owner.md) |
| Berkontribusi | [CONTRIBUTING.md](CONTRIBUTING.md) |
| Bekerja sebagai AI agent | [AGENTS.md](AGENTS.md) dan [llms.txt](llms.txt) |

## Peta repo di org `digitalku-apps`

Semua repo di bawah ini dibuat otomatis dari monorepo. Issue dan pull request hanya diterima di monorepo.

### Monorepo
| Repo | Isi |
|---|---|
| [`digitalku`](https://github.com/digitalku-apps/digitalku) | Sumber semua kode, spesifikasi (`docs/spec/`), skrip build, CI |

### Aplikasi (rilis berupa zip siap pasang)
| Repo | Isi | Versi |
|---|---|---|
| [`app-siakad-kampus`](https://github.com/digitalku-apps/app-siakad-kampus) | Sistem informasi akademik perguruan tinggi + Neo Feeder PDDikti | 1.0.1 |
| [`app-ecommerce`](https://github.com/digitalku-apps/app-ecommerce) | Toko online + kasir (POS) | 1.0.0 |
| [`app-berita`](https://github.com/digitalku-apps/app-berita) | Portal berita dengan alur redaksi | 1.0.0 |
| [`app-webdesa`](https://github.com/digitalku-apps/app-webdesa) | Situs resmi desa + layanan surat & pengaduan | 1.0.0 |
| `app-siakad-sekolah` | Siakad SD–SMA + Dapodik | direncanakan |

### Fondasi & modul (paket Composer)
| Repo | Isi |
|---|---|
| [`core`](https://github.com/digitalku-apps/core) | Auth + 2FA, role & izin, settings, branding, multi-bahasa, UI kit admin, theme engine, manajer modul, audit, notifikasi, health, maintenance, log |
| [`module-installer`](https://github.com/digitalku-apps/module-installer) | Installer web, CLI, dan file jawaban + data demo |
| [`module-updater`](https://github.com/digitalku-apps/module-updater) | Self-update dari rilis bertanda tangan, dengan rollback |
| [`module-backup`](https://github.com/digitalku-apps/module-backup) | Backup & restore database dan file (lokal, S3/R2) |
| [`module-media`](https://github.com/digitalku-apps/module-media) | Manajer media (folder, WebP, publik/privat) |
| [`module-import-export`](https://github.com/digitalku-apps/module-import-export) | Ekspor Excel/CSV/PDF, impor Excel/CSV |
| [`module-seo`](https://github.com/digitalku-apps/module-seo) | Meta, Open Graph, JSON-LD, sitemap, robots |
| [`module-api`](https://github.com/digitalku-apps/module-api) | Token API pribadi + dokumentasi OpenAPI |
| [`module-payment`](https://github.com/digitalku-apps/module-payment) | Pembayaran online (Midtrans) |
| [`module-shipping`](https://github.com/digitalku-apps/module-shipping) | Ongkir & pengiriman (tarif manual, Biteship) |
| [`module-feeder`](https://github.com/digitalku-apps/module-feeder) | Sinkron Neo Feeder PDDikti |
| [`module-attendance`](https://github.com/digitalku-apps/module-attendance) | Presensi mandiri dengan kode/QR |

### Theme (tampilan frontend publik, tanpa PHP)
| Repo | Theme di dalamnya |
|---|---|
| [`theme-siakad-kampus`](https://github.com/digitalku-apps/theme-siakad-kampus) | classic, modern, minimal |
| [`theme-ecommerce`](https://github.com/digitalku-apps/theme-ecommerce) | classic, modern, minimal |
| [`theme-berita`](https://github.com/digitalku-apps/theme-berita) | portal, magazine, minimal |
| [`theme-webdesa`](https://github.com/digitalku-apps/theme-webdesa) | asri, modern, minimal |

## Prinsip singkat

- **Satu monorepo, banyak repo read-only.** Pengembangan di `digitalku`; tiap folder di-split ke repo sendiri.
- **Modular.** Modul hanya bergantung pada `core` atau modul lain, tidak pernah pada app.
- **Single-tenant.** Satu instalasi untuk satu institusi.
- **Siap shared hosting.** Pengguna menerima zip berisi core, modul, `vendor/`, dan aset jadi. Server tidak butuh Composer, Node, atau Git.
- **Database:** MySQL 8+/MariaDB 10.6+/PostgreSQL 14+/SQLite 3.35+. **PHP** 8.4+. **Laravel** 13.
- **Bahasa:** Indonesia, Inggris, Arab (RTL).

## Spesifikasi

Spesifikasi lengkap ada di monorepo, folder [`docs/spec/`](https://github.com/digitalku-apps/digitalku/tree/main/docs/spec):

| Spec | Topik |
|---|---|
| [00](https://github.com/digitalku-apps/digitalku/blob/main/docs/spec/00-keputusan.md) | Ringkasan keputusan platform |
| [01](https://github.com/digitalku-apps/digitalku/blob/main/docs/spec/01-fondasi.md) | Fondasi teknis: versi, penamaan, kontrak modul, registry |
| [02](https://github.com/digitalku-apps/digitalku/blob/main/docs/spec/02-auth-2fa.md) | Auth & 2FA |
| [03](https://github.com/digitalku-apps/digitalku/blob/main/docs/spec/03-role-permission.md) | Role, permission, data scope, impersonate |
| [04](https://github.com/digitalku-apps/digitalku/blob/main/docs/spec/04-settings.md) | Settings registry |
| [05](https://github.com/digitalku-apps/digitalku/blob/main/docs/spec/05-branding-theme.md) | Branding & kontrak theme |
| [06](https://github.com/digitalku-apps/digitalku/blob/main/docs/spec/06-multi-bahasa.md) | Multi-bahasa |
| [07](https://github.com/digitalku-apps/digitalku/blob/main/docs/spec/07-installer.md) | Installer |
| [08](https://github.com/digitalku-apps/digitalku/blob/main/docs/spec/08-ui-kit.md) | UI kit admin |
| [09](https://github.com/digitalku-apps/digitalku/blob/main/docs/spec/09-operasional.md) | Operasional: audit, notifikasi, backup, update, health, media, API |
| [10](https://github.com/digitalku-apps/digitalku/blob/main/docs/spec/10-atribusi.md) | Credit footer |
| [20](https://github.com/digitalku-apps/digitalku/blob/main/docs/spec/20-siakad-kampus.md), [22](https://github.com/digitalku-apps/digitalku/blob/main/docs/spec/22-siakad-lanjutan.md) | Siakad Kampus |
| [30](https://github.com/digitalku-apps/digitalku/blob/main/docs/spec/30-ecommerce.md) | Toko online + kasir |
| [40](https://github.com/digitalku-apps/digitalku/blob/main/docs/spec/40-berita.md) | Portal berita |
| [50](https://github.com/digitalku-apps/digitalku/blob/main/docs/spec/50-webdesa.md) | Web desa |

## Keamanan

Laporkan celah keamanan secara privat lewat GitHub Security Advisories di monorepo, bukan lewat issue publik.
Lihat [`SECURITY.md`](https://github.com/digitalku-apps/digitalku/blob/main/SECURITY.md).

## Lisensi

AGPL-3.0-only. Lihat `LICENSE`.
