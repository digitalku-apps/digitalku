# Theme Siakad Kampus

Theme frontend untuk [Digitalku Siakad Kampus](https://github.com/digitalku-apps/app-siakad-kampus).
Satu folder = satu theme. Kontrak theme: `docs/spec/05-branding-theme.md` di monorepo.

| Theme | Keterangan |
|---|---|
| `classic` | Sederhana, ringan, tanpa build step, mendukung RTL |

Aturan singkat: tanpa PHP (hanya Blade, CSS, JS, gambar), tanpa `@php`.
Helper yang boleh dipakai: `setting()`, `theme_option()`, `asset_theme()`, `theme_layout()`, `menu()`, `__()`,
dan komponen `<x-dk::...>`. Layout wajib memanggil `<x-dk::theme.head />` di `<head>` dan `<x-dk::theme.body />` sebelum `</body>`.

## Atribusi
Credit **"Powered by Digitalku"** dirender core lewat `<x-dk::theme.body />` (atau `<x-dk::credit />`).
Theme boleh mengatur posisi dan gaya credit, tetapi tidak boleh menyembunyikan, menghapus, atau mengubah teks/tautannya
(syarat tambahan AGPL-3.0 Pasal 7(b)). Halaman tanpa credit memicu peringatan di admin, lalu situs berhenti melayani
setelah 3 hari sampai credit dipulihkan. Lihat [`docs/lisensi-atribusi.md`](https://github.com/digitalku-apps/digitalku/blob/main/docs/lisensi-atribusi.md).

## Lisensi
AGPL-3.0-only + syarat atribusi Pasal 7(b). Lihat `LICENSE`.
