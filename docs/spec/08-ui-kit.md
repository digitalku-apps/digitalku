# 08 — UI Kit Admin

Status: disepakati · 2026-12-01
Lokasi: `core/resources/views/components/`, `core/src/UI/` · Gaya: lihat [05 §6](05-branding-theme.md)
Stack: Blade + Livewire 4 + Alpine + Tailwind v4

## 1. Prinsip
- Semua modal = **drawer** (sisi akhir: kanan di LTR, kiri di RTL), kecuali **konfirmasi** (modal tengah).
- **Wajib responsif**, mobile-first.
- Hanya properti logis Tailwind (`ms-`, `pe-`, `start-`, …) agar RTL otomatis benar.
- Aksesibel: navigasi keyboard, fokus terlihat, atribut ARIA, kontras WCAG AA.
- Semua teks lewat `__()`.
- Warna hanya lewat token (`--dk-primary-*`, dll), tidak ada warna tertanam.

## 2. Layout admin
```
┌──────────┬───────────────────────────────────────────┐
│          │ Topbar: ☰  [Cari… Ctrl+K]  🌐 🔔 🌙 👤    │
│ Sidebar  ├───────────────────────────────────────────┤
│ (logo,   │ Breadcrumb                                │
│  menu    │ Judul halaman              [Aksi] [Aksi]  │
│  dari    │ ┌──────────┐ ┌──────────┐ ┌──────────┐    │
│  Menu    │ │  Card    │ │  Card    │ │  Card    │    │
│ Registry)│ └──────────┘ └──────────┘ └──────────┘    │
│          │                                           │
│          │ Footer: credit (core)                     │
└──────────┴───────────────────────────────────────────┘
```
- Sidebar: grup menu, ikon, badge angka, submenu. Bisa diciutkan jadi ikon (pilihan diingat per user).
- Banner sistem di atas konten (urutan): impersonate (merah) → maintenance → 2FA belum aktif (kuning) → mode demo.
- Layout lain: `auth` (login, 2FA), `installer`, `blank` (cetak).

## 3. Responsif
| Lebar | Perilaku |
|---|---|
| < 768px (HP) | Sidebar jadi off-canvas (tombol ☰). Drawer **lebar penuh**. Tabel tampil sebagai **kartu**. Tombol aksi halaman masuk menu "⋯". Area sentuh minimal 44px. |
| 768–1279px (tablet) | Sidebar ciut jadi ikon secara default. Drawer 80% lebar. Tabel tetap tabel, kolom prioritas rendah disembunyikan. |
| ≥ 1280px (desktop) | Layout penuh. |

- Setiap kolom tabel punya prioritas (`priority(1..3)`) untuk menentukan kolom yang disembunyikan di layar kecil.
- Diuji di 360px, 768px, 1280px.

## 4. Komponen
### Dasar
`button`, `icon-button`, `link`, `badge`, `avatar`, `alert`, `toast`, `tooltip`, `dropdown`, `tabs`, `accordion`, `card`, `stat-card`, `empty-state`, `skeleton`, `spinner`, `progress`, `breadcrumb`, `pagination`, `kbd`, `divider`, `timeline`

### Form
| Komponen | Catatan |
|---|---|
| `input`, `textarea`, `number`, `password` (tampil/sembunyi) | |
| `select` | dengan pencarian, opsi dari server untuk data besar |
| `multiselect`, `tags` | |
| `checkbox`, `radio`, `toggle` | |
| `date`, `datetime`, `time`, `daterange` | mengikuti format & zona waktu user |
| `file`, `image` | drag & drop, preview, via media manager |
| `color` | |
| `editor` | **Tiptap** (lihat bagian 7) |
| `code` | editor kode (CSS/JS kustom) |
| `translatable` | pembungkus field dengan tab bahasa |
| `field-group` | label, bantuan, pesan error |

### Overlay
| Komponen | Catatan |
|---|---|
| `drawer` | ukuran `sm` / `md` / `lg` / `xl`. Header & footer menempel. Bisa ditumpuk (maks. 3). Tutup via X, Esc, klik overlay (dengan peringatan jika ada perubahan belum disimpan). Opsional terikat URL (`?drawer=user-edit&id=5`) agar bisa di-refresh / dibagikan. |
| `confirm` | modal tengah. Varian `danger` untuk hapus. Opsi "ketik untuk konfirmasi" untuk aksi besar. |
| `confirm-password` | modal tengah untuk aksi sensitif |

### Data
- `chart`: **Chart.js** (MIT) — line, bar, area, doughnut, pie, radar; mengikuti warna brand dan dark mode.
  > Revisi 2026-12-01: ApexCharts v4+ tidak lagi MIT (dilarang dibundel dalam produk yang didistribusikan tanpa lisensi OEM; instansi ≥ $2 juta wajib bayar), jadi diganti Chart.js.
- `description-list`: tampilan detail record (label–nilai).

## 5. Table builder (Livewire)
```php
class UsersTable extends DataTable
{
    public function query(): Builder { return User::query()->with('roles'); }

    public function columns(): array
    {
        return [
            Column::make('name')->searchable()->sortable()->priority(1),
            Column::make('username')->searchable()->priority(1),
            Column::make('roles.name')->badge()->priority(2),
            Column::make('last_login_at')->dateTime()->sortable()->priority(3),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('role')->options(fn () => Role::pluck('name', 'id')),
            Filter::toggle('is_active'),
        ];
    }

    public function actions(): array    // per baris
    {
        return [
            Action::drawer('edit', UserForm::class)->can('core.users.update'),
            Action::confirm('delete')->danger()->can('core.users.delete'),
        ];
    }

    public function bulkActions(): array
    {
        return [ BulkAction::export(), BulkAction::confirm('deactivate') ];
    }
}
```
Fitur:
- pencarian, sort, pagination (pilih jumlah per halaman)
- filter cepat di atas tabel + filter lanjutan di drawer
- filter aktif tampil sebagai chip
- pilih kolom yang tampil (diingat per user)
- bulk action, export (via `module-import-export`)
- mengikuti permission dan **data scope** otomatis
- state (filter, sort, halaman) tersimpan di URL
- tampilan kartu di HP
- empty state & skeleton loading

## 6. Form builder
```php
class UserForm extends DrawerForm
{
    public function schema(): array
    {
        return [
            Grid::make(2, [
                Field::text('name')->required(),
                Field::text('username')->required()->unique(User::class),
                Field::email('email'),
                Field::password('password')->requiredOnCreate(),
            ]),
            Field::multiselect('roles')->options(...),
        ];
    }

    public function save(array $data): void { ... }
}
```
- Tampil di drawer (default) atau halaman penuh.
- Validasi realtime (saat field ditinggalkan) + validasi server saat simpan.
- Grid responsif (1 kolom di HP).
- Section dan tab untuk form panjang.
- Peringatan saat menutup form dengan perubahan belum disimpan.
- Field `translatable` otomatis tampil dengan tab bahasa.

## 7. Editor teks (Tiptap)
- Hanya ekstensi **berlisensi MIT** (bukan Tiptap Pro).
- Fitur: heading, bold/italic/underline/strike, list, quote, kode, tautan, tabel, gambar & file (via media manager), embed YouTube, rata teks, undo/redo.
- Output HTML **disanitasi di server** (allowlist tag & atribut) sebelum disimpan.
- Mendukung RTL.
- Modul/app bisa menambah ekstensi (mis. blok khusus berita).

## 8. Command palette
- Buka dengan **Ctrl/Cmd + K** atau klik kotak cari di topbar.
- Sumber hasil:
  - menu admin (sesuai permission)
  - settings (memakai pencarian dari [04](04-settings.md))
  - aksi cepat (buat user, ganti bahasa, dark mode, logout)
  - data dari modul/app lewat `CommandRegistry` (mis. cari mahasiswa berdasarkan NIM)
- Navigasi keyboard (↑ ↓ Enter Esc), riwayat terakhir dipakai.

### Shortcut
| Tombol | Aksi |
|---|---|
| `Ctrl/Cmd + K` | Command palette |
| `/` | Fokus pencarian di halaman (tabel / settings) |
| `Ctrl/Cmd + S` | Simpan form/drawer yang terbuka |
| `Esc` | Tutup drawer/modal |
| `?` | Daftar shortcut |

## 9. PWA (opsional per app)
- Core menyediakan dukungan PWA: manifest, ikon (dari logo ikon branding), service worker, tombol "Pasang aplikasi".
- **Mati secara default**. App menyalakan untuk area yang perlu:
  - Siakad: portal mahasiswa & dosen
  - Ecommerce: kasir
- Service worker hanya meng-cache aset statis dan halaman offline sederhana ("Anda sedang offline").
- Mode offline penuh (mis. kasir tetap jalan tanpa internet) **di luar cakupan core**. Jika diperlukan, dibangun di app.

## 10. Notifikasi di UI
- **Toast**: hasil aksi (berhasil/gagal), hilang otomatis, bisa ditutup.
- **Lonceng** di topbar: notifikasi in-app, jumlah belum dibaca, tandai sudah dibaca. Detail di [09](09-operasional.md).

## 11. Halaman demo komponen
- `/admin/dev/ui`: semua komponen beserta variannya, termasuk RTL & dark mode.
- Hanya aktif saat `APP_ENV=local`.

## 12. Aset
- CSS/JS core di-build lewat Vite dan ikut di zip rilis.
- Tailwind preset core (`core/resources/css/preset.css`) dipakai app & modul supaya tokennya sama.
- Library JS: Alpine (dari Livewire), Tiptap, Chart.js, ikon Lucide (SVG Blade). Tiptap & Chart.js dimuat sesuai kebutuhan (chunk terpisah), dipasang di `package.json` app.
- Sanitasi HTML editor: `symfony/html-sanitizer` (allowlist) lewat `Digitalku\Core\Support\HtmlSanitizer`.
