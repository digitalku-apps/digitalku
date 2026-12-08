# 15 — Arsitektur

## Lapisan paket

```mermaid
flowchart TB
    subgraph Theme["Theme (Blade/CSS, tanpa PHP)"]
        T1[theme-siakad-kampus]
        T2[theme-ecommerce]
        T3[theme-berita]
        T4[theme-webdesa]
    end
    subgraph Apps["App (proyek Laravel)"]
        A1[app-siakad-kampus]
        A2[app-ecommerce]
        A3[app-berita]
        A4[app-webdesa]
    end
    subgraph Modules["Modul"]
        M1[installer] & M2[updater] & M3[backup] & M4[media]
        M5[import-export] & M6[seo] & M7[api]
        M8[payment] & M9[shipping] & M10[feeder] & M11[attendance]
    end
    Core[core]

    A1 --> T1
    A2 --> T2
    A3 --> T3
    A4 --> T4
    Apps --> Modules
    Apps --> Core
    Modules --> Core
```

Arah ketergantungan hanya ke bawah. Modul tidak tahu app; theme tidak tahu database.

## Pemakaian modul per app

| Modul | Siakad Kampus | Toko Online | Berita | Web Desa |
|---|:-:|:-:|:-:|:-:|
| installer, updater, backup, media, import-export, seo, api | ✓ | ✓ | ✓ | ✓ |
| payment | ✓ | ✓ | | |
| shipping | | ✓ | | |
| feeder | ✓ | | | |
| attendance | ✓ | | | |

## Boot sebuah request

```mermaid
sequenceDiagram
    participant B as Browser
    participant L as Laravel
    participant C as Core
    participant M as Modul & domain app
    participant T as Theme
    L->>C: CoreServiceProvider (settings, locale, branding, theme)
    C->>M: ModuleManager memuat provider dari cache dk-modules.php
    M->>C: daftar menu, izin, settings, widget, rute
    B->>L: GET /kabar
    L->>M: controller menyiapkan data
    M->>T: view theme::pages/kabar-list (fallback view app)
    T-->>B: HTML + credit footer
```

## Alur pengembangan sampai rilis

```mermaid
flowchart LR
    Dev[Commit ke monorepo] --> CI[CI: Pint, Larastan, Pest × 4 DB]
    Dev --> Split[split.yml]
    Split --> Repos[repo read-only core/app/module/theme/index]
    Tag[Tag app-x-v1.2.0] --> Split
    Split --> AppTag[tag v1.2.0 di repo app]
    Build[release.sh + DK_SIGNING_KEY] --> Zip[zip + sha256 + sig + json]
    Zip --> Rel[GitHub Release repo app]
```

## Alur self-update di instalasi

```mermaid
flowchart TD
    Cek[Cek rilis harian / tombol] --> Ada{Versi baru?}
    Ada -- tidak --> Selesai
    Ada -- ya --> Notif[Notifikasi Super Admin]
    Notif --> Klik[Tekan Update + konfirmasi password]
    Klik --> Pra[Pra-cek syarat & disk] --> MM[Maintenance] --> BK[Backup otomatis]
    BK --> DL[Unduh zip] --> V{sha256 & tanda tangan cocok?}
    V -- tidak --> Batal[Batal, tampilkan galat]
    V -- ya --> Ganti[Ganti file, pertahankan .env & storage]
    Ganti --> Mig[Migrasi, sinkron izin, cache]
    Mig --> OK{Berhasil?}
    OK -- ya --> Audit[Maintenance mati, catat audit]
    OK -- tidak --> RB[Rollback file & database dari backup]
```

## Data & penyimpanan

| Tempat | Isi |
|---|---|
| Database | Data aplikasi, settings (`dk_settings`), status modul (`dk_modules`), audit, notifikasi, antrean, sesi |
| `storage/app/public` | Berkas publik (foto, gambar artikel) |
| `storage/app/private` | Berkas privat (dokumen, PDF surat, lampiran) |
| `storage/dk-backups` | Backup lokal |
| Disk `dk-remote` (opsional) | S3/R2 untuk media dan backup |
| `bootstrap/cache/dk-modules.php` | Cache status modul (tanpa query saat boot) |
