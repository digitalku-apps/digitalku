# Theme Siakad Kampus

Theme frontend untuk [Digitalku Siakad Kampus](https://github.com/digitalku-apps/app-siakad-kampus).
Satu folder = satu theme. Kontrak theme: `docs/spec/05-branding-theme.md` di monorepo.

| Theme | Keterangan |
|---|---|
| `classic` | Sederhana, ringan, tanpa build step, mendukung RTL |

Aturan singkat: tanpa PHP (hanya Blade, CSS, JS, gambar), tanpa `@php`.
Helper yang boleh dipakai: `setting()`, `theme_option()`, `asset_theme()`, `theme_layout()`, `menu()`, `__()`,
dan komponen `<x-dk::...>`. Layout wajib memanggil `<x-dk::theme.head />` di `<head>` dan `<x-dk::theme.body />` sebelum `</body>`.
