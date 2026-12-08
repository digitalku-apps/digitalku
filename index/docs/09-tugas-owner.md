# 09 — Tugas owner

Hal-hal yang hanya bisa (atau sebaiknya hanya) dilakukan **owner org `digitalku-apps`** dan pemegang kunci rilis.
Maintainer biasa cukup bekerja di monorepo.

## Org GitHub

| Tugas | Kapan | Cara |
|---|---|---|
| Wajibkan 2FA untuk semua anggota | Sekali | Org Settings → Authentication security |
| Kelola anggota & peran | Saat ada anggota baru/keluar | Org Settings → People. Maintainer cukup *member* dengan akses tulis ke monorepo |
| Izinkan OAuth app **Packagist** | Sekali (masih tertunda) | Org Settings → Third-party access → Packagist → Grant. Setelah itu maintainer menjalankan "Retry hook synchronization" di Packagist |
| Setujui fine-grained PAT | Bila ada permintaan | Org Settings → Personal access tokens → Pending requests |
| Buat repo paket baru | Setiap app/modul/theme baru | Repo **publik**, nama sesuai `split.json`, langsung buat satu commit awal (README) agar split bisa push. Anggota org juga bisa membuat repo |
| Atur repo hasil split | Saat repo dibuat | Matikan Issues, Wiki, Projects; deskripsi: "Read-only split dari digitalku-apps/digitalku" |
| Lindungi branch `main` monorepo | Sekali | Wajib CI hijau sebelum merge PR; larang force-push |
| Tanggapi laporan keamanan | Saat masuk | Tab Security → Advisories di monorepo, target respons 3 hari kerja |

## Secret GitHub Actions (monorepo)

| Secret | Untuk | Catatan |
|---|---|---|
| `SPLIT_TOKEN` | `split.yml` mendorong ke repo read-only | Token classic (scope `repo`) milik akun berakses tulis, atau fine-grained (disetujui owner) dengan *Contents: read & write* ke semua repo tujuan. **Perpanjang sebelum kedaluwarsa**; bila split gagal "authentication", ganti token |

Ganti secret: monorepo → Settings → Secrets and variables → Actions → `SPLIT_TOKEN` → Update.

## Kunci tanda tangan rilis

Semua rilis app ditandatangani Ed25519. Instalasi menolak update yang tanda tangannya tidak cocok.

- **Kunci publik** saat ini (aman dibagikan): `CZToKWzd7KvFVHX/mc+kWgXsvLui742A/CHxwCfabOo=`
  — tertanam di `apps/*/config/dk-updater.php`.
- **Kunci rahasia**: hanya dipegang owner/pemegang rilis, disimpan di password manager. Dipakai hanya lewat environment
  `DK_SIGNING_KEY` saat menjalankan `tools/build/release.sh`. Jangan ditulis ke berkas, commit, chat, issue, atau log.

### Rotasi kunci (bila bocor atau berkala)

1. Buat pasangan baru: `php tools/build/sign.php keygen`.
2. Ganti `public_key` di `config/dk-updater.php` setiap app ke kunci publik baru.
3. Rilis versi transisi setiap app **ditandatangani kunci lama** (instalasi lama hanya percaya kunci lama). Versi ini membawa kunci publik baru.
4. Rilis berikutnya ditandatangani kunci baru.
5. Musnahkan kunci rahasia lama; perbarui kunci publik di dokumen ini.

Bila kunci lama dicurigai bocor, lakukan secepatnya dan umumkan di catatan rilis agar pengguna segera memperbarui.

## Rilis

- Menyetujui dan menerbitkan GitHub Release di repo app (langkah di [03 — Update & rilis](03-update-dan-rilis.md)).
- Memastikan setiap rilis punya `.zip`, `.zip.sha256`, `.zip.sig`, `.json`, dan tanda tangannya lolos verifikasi.
- Setelah rilis modul (mis. perbaikan keamanan), memastikan semua app pemakainya merilis patch.

## Packagist (opsional)

- `digitalku-apps/core` sudah terdaftar. Modul bisa didaftarkan juga agar bisa dipakai di luar monorepo.
- Butuh izin OAuth Packagist dari owner (lihat tabel Org) supaya versi tersinkron otomatis.

## Keputusan produk

Owner memutuskan hal yang tidak bisa diputuskan maintainer: app baru, theme resmi, keputusan default di setiap spec
(bagian "Keputusan default"), dependensi pihak ketiga baru, dan perubahan lisensi.

## Daftar periksa berkala

- [ ] Bulanan: `SPLIT_TOKEN` belum mendekati kedaluwarsa; CI dan Split hijau di `main`.
- [ ] Bulanan: Security advisories dan Dependabot alerts di monorepo ditinjau.
- [ ] Per rilis: tanda tangan diverifikasi, catatan rilis lengkap, tabel versi di README index diperbarui.
- [ ] Tahunan: pertimbangkan rotasi kunci rilis; tinjau anggota org.
