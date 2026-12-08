# Berkontribusi

Terima kasih ingin membantu. Semua kontribusi masuk lewat **monorepo**
[`digitalku-apps/digitalku`](https://github.com/digitalku-apps/digitalku). Repo `core`, `app-*`, `module-*`,
`theme-*`, dan `index` adalah salinan read-only; pull request di sana tidak diproses.

## Sebelum mulai

- Bug: jelaskan versi app, langkah reproduksi, hasil yang diharapkan, dan log (`storage/logs/laravel.log`, tanpa data pribadi).
- Fitur: buka diskusi/issue dulu. Fitur besar perlu spesifikasi di `docs/spec/` dan persetujuan pemilik.
- Celah keamanan: **jangan** lewat issue. Pakai Security Advisories (lihat `SECURITY.md`).
- Theme resmi dibuat pemilik proyek; usulan desain diajukan sebagai permintaan.

## Alur pull request

1. Fork monorepo, buat cabang dari `main`: `fix/webdesa-nomor-surat`, `feat/berita-arsip`.
2. Siapkan lingkungan: [docs/04-alur-kerja-development.md](docs/04-alur-kerja-development.md).
3. Kerjakan perubahan kecil dan terfokus, sertakan test.
4. Jalankan pemeriksaan untuk paket yang diubah (atau `tools/build/check.sh`).
5. Buka PR ke `main` dengan deskripsi: masalah, solusi, cara menguji, tangkapan layar untuk perubahan UI.
6. CI harus hijau (PHP 8.4/8.5 × SQLite/MySQL/MariaDB/PostgreSQL).

## Format commit

```
<paket>: <ringkasan dalam bahasa Indonesia>

<penjelasan bila perlu>
```
Contoh: `app-webdesa: nomor surat di PostgreSQL — kunci baris urut tertinggi alih-alih MAX()`.
Paket: `core`, `module-x`, `app-x`, `theme-x`, `index`, `tools`, `ci`.

## Checklist PR

- [ ] Test Pest untuk perilaku baru/perbaikan
- [ ] `pint --test`, `phpstan`, `pest` lulus
- [ ] Teks baru lewat `__()` di id, en, ar
- [ ] CSS hanya properti logis (RTL)
- [ ] UI admin mengikuti aturan (drawer kanan, `data-help`, aksi baris, stat-card)
- [ ] Portabel ke 4 database
- [ ] Tanpa dependensi baru (atau sudah disetujui pemilik, lisensi boleh diredistribusi)
- [ ] Tanpa rahasia, `.env`, atau data pribadi di commit
- [ ] Spec/dokumentasi `index/` diperbarui bila perilaku atau cara pakai berubah

## Lisensi kontribusi

Dengan mengirim kontribusi, Anda setuju kontribusi dilisensikan di bawah AGPL-3.0-only sesuai `LICENSE`.
