# AGENTS.md — panduan untuk AI agent

Berkas ini untuk AI agent (Claude Code, Codex, Cursor, dll.) yang bekerja pada sistem Digitalku Apps.
Untuk penjelasan lengkap, lihat [README.md](README.md) dan folder [docs/](docs/).

## Fakta inti

- Monorepo sumber: `https://github.com/digitalku-apps/digitalku`. **Semua perubahan dibuat di sana.**
  Repo `core`, `app-*`, `module-*`, `theme-*`, dan `index` adalah hasil split read-only; jangan commit ke repo tersebut.
- Stack: PHP 8.4+, Laravel 13, Livewire 4, Alpine, Tailwind v4, Pest, Larastan (level 6+), Pint.
- Database harus portabel: SQLite, MySQL 8, MariaDB 10.6+, PostgreSQL 14+.
- Bahasa UI: id (default), en, ar (RTL). Dokumentasi dan pesan commit: bahasa Indonesia.
- Single-tenant, siap shared hosting. Distribusi berupa zip lengkap (tanpa Composer/Node di server).

## Peta folder monorepo

| Folder | Isi |
|---|---|
| `core/` | Paket `digitalku-apps/core`, namespace `Digitalku\Core\` |
| `modules/module-{nama}/` | Paket `digitalku-module`, namespace `Digitalku\Modules\{Nama}\` |
| `apps/app-{nama}/` | Proyek Laravel; domain di `app/{Domain}/` dengan provider turunan `ModuleServiceProvider` |
| `themes/theme-{app}/{theme}/` | Theme frontend, tanpa PHP |
| `docs/spec/` | Spesifikasi; baca spec terkait sebelum mengubah fitur |
| `tools/build/` | `check.sh`, `release.sh`, `sign.php` |
| `index/` | Dokumentasi ini |
| `TODO.md` | Rencana kerja per fase |

## Aturan yang wajib diikuti

1. **Modular**: modul hanya bergantung pada core/modul lain, tidak pernah pada app. Theme tidak membaca database.
2. **Penamaan**: tabel `dk_*` / `dk_{modul}_*`; izin `{paket}.{resource}.{aksi}`; route `dk.{paket}.*`; view `{paket}::`; perintah `dk:*`.
3. **UI admin**: UI kit sendiri (bukan Filament). Form = drawer kanan; konfirmasi = modal tengah. Fitur baru diberi
   `data-help`. Aksi baris > 3 → menu hamburger. Stat-card solid dan berbeda warna. CSS hanya properti logis.
4. **Teks** lewat `__()` dengan kunci di id, en, ar sekaligus (core punya test paritas; di app cek dengan `dk:lang:missing`).
5. **Test**: setiap perubahan disertai test Pest. Jalankan Pint, Larastan, Pest paket yang diubah sebelum commit.
6. **Tanpa dependensi pihak ketiga baru** tanpa persetujuan pemilik.
7. **Theme**: footer setiap layout memuat `<x-dk::credit />`; jangan dihapus atau disembunyikan.
8. **README paket**: deskripsi, tangkapan layar (app), syarat, baris lisensi `AGPL-3.0-only. Lihat \`LICENSE\`.`
9. Perubahan cara pakai/perilaku → perbarui dokumen terkait di `index/` dalam commit yang sama.
10. Fitur besar → tulis/ubah spec di `docs/spec/` dulu, minta keputusan pemilik untuk pilihan yang terbuka.

## Keamanan & privasi (tidak bisa ditawar)

- Jangan pernah menulis kunci rahasia rilis (`DK_SIGNING_KEY`), token (`SPLIT_TOKEN`), kredensial pihak ketiga
  (Feeder, Midtrans, Biteship), atau `.env` ke berkas, commit, log, atau keluaran.
- Bila pengguna menempelkan rahasia di percakapan: jangan simpan; sarankan rotasi.
- Data pribadi (NIK, dll.) dienkripsi di database dan ditampilkan tersamar. Data demo memakai data fiktif.
- Tindakan keluar (membuat repo, mengubah secret/pengaturan org, menerbitkan rilis) hanya dengan persetujuan eksplisit.

## Tugas umum → dokumen

| Tugas | Dokumen |
|---|---|
| Menambah fitur di app | spec app di `docs/spec/`, lalu [04](docs/04-alur-kerja-development.md) |
| App baru | [05-membuat-app.md](docs/05-membuat-app.md) |
| Modul baru | [06-membuat-modul.md](docs/06-membuat-modul.md) |
| Theme baru | [07-membuat-theme.md](docs/07-membuat-theme.md) |
| Rilis | [03-update-dan-rilis.md](docs/03-update-dan-rilis.md) |
| Perintah CLI | [08-referensi-cli.md](docs/08-referensi-cli.md) |
| Hal yang butuh owner | [09-tugas-owner.md](docs/09-tugas-owner.md) |
| API core (izin, menu, settings, tabel, form, widget, notifikasi) | [10-api-core.md](docs/10-api-core.md) |
| Galat yang sudah dikenal | [11-troubleshooting.md](docs/11-troubleshooting.md) |
| Arsitektur & diagram | [15-arsitektur.md](docs/15-arsitektur.md) |
| Cara memakai app (sudut pandang pengguna) | [panduan/](panduan/README.md) |
| Istilah domain | [17-glosarium.md](docs/17-glosarium.md) |
| Setelah rilis: perbarui versi | README index + [18-matriks-versi.md](docs/18-matriks-versi.md) (dicek `tools/build/check-index.sh`) |

## Perintah cepat

```bash
tools/build/check.sh                                   # semua pemeriksaan
(cd apps/app-webdesa && vendor/bin/pest --filter=Surat) # test terarah
(cd core && vendor/bin/phpstan analyse --memory-limit=1G)
DK_SIGNING_KEY=… tools/build/release.sh app-webdesa 1.0.1
```
