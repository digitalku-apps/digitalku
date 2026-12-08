# 08 — Referensi CLI

Semua perintah dijalankan dari folder app: `php artisan <perintah>`. Tambahkan `--help` untuk opsi lengkap.

## Instalasi & pembaruan
| Perintah | Fungsi |
|---|---|
| `dk:install` | Pasang aplikasi (interaktif, atau `--answers=install.json`; `--force` pasang ulang) |
| `dk:install:status` | Progres instalasi |
| `dk:demo:remove` | Hapus semua data demo dari installer |
| `dk:update:check` | Cek rilis baru di GitHub |
| `dk:update` | Perbarui ke rilis terbaru |
| `dk:update:finish` | Selesaikan update yang filenya sudah diganti (migrasi, cache) |
| `dk:about` | Info core, modul, versi |

## User & akses
| Perintah | Fungsi |
|---|---|
| `dk:user:password {username}` | Atur password baru |
| `dk:user:unlock {username}` | Buka kunci akibat gagal login |
| `dk:2fa:reset {username}` | Matikan 2FA user (darurat) |
| `dk:role:assign` | Beri role ke user |
| `dk:permissions:sync` | Buat role & izin terdaftar, terapkan izin bawaan |

## Modul & theme
| Perintah | Fungsi |
|---|---|
| `dk:module:list` | Daftar modul terpasang |
| `dk:module:sync` | Daftarkan modul baru, perbarui versi, bangun cache |
| `dk:module:enable {nama}` / `dk:module:disable {nama}` | Aktifkan / nonaktifkan (data tetap) |
| `dk:module:uninstall {nama}` | Rollback migrasi modul (data terhapus), hapus izin |
| `dk:module:cache` / `dk:module:clear` | Bangun / hapus cache modul |
| `dk:theme:list` | Daftar theme + hasil validasi |
| `dk:theme:activate {nama}` | Aktifkan theme frontend |
| `dk:theme:publish` | Salin aset theme ke `public/themes` |
| `dk:custom-code:disable` | Darurat: hentikan CSS/JS kustom frontend (kode tetap disimpan) |

## Settings & bahasa
| Perintah | Fungsi |
|---|---|
| `dk:settings:get {kunci}` / `dk:settings:set {kunci} {nilai}` | Baca / ubah setting |
| `dk:settings:export` / `dk:settings:import` | Ekspor / impor JSON (impor menampilkan pratinjau) |
| `dk:settings:cache-clear` | Bersihkan cache settings |
| `dk:lang:export` / `dk:lang:import` | Ekspor / impor teks satu bahasa (JSON) |
| `dk:lang:missing` | Teks yang belum diterjemahkan (exit code 1 bila ada) |

## Operasional
| Perintah | Fungsi |
|---|---|
| `dk:health:check` | Jalankan pemeriksaan kesehatan |
| `dk:mail:test` | Kirim email uji dengan SMTP saat ini |
| `dk:backup:run` / `dk:backup:list` / `dk:backup:restore` / `dk:backup:prune` | Backup, riwayat, restore, buang backup lama |
| `dk:media:move` | Pindahkan berkas media ke disk lain |
| `dk:seo:sitemap` | Bangun ulang / hapus cache sitemap |
| `dk:payment:check-pending` | Cek ulang transaksi tertunda di penyedia pembayaran |
| `dk:feeder:sync` | Antrekan sinkron Neo Feeder |

## Pembersihan (dijadwalkan otomatis)
`dk:audit:prune`, `dk:logs:prune`, `dk:notifications:prune`, `dk:api:prune`, `dk:import-export:prune`.

## Skrip monorepo (`tools/build/`)
| Skrip | Fungsi |
|---|---|
| `check.sh` | Pint + Larastan + Pest untuk core, semua modul, semua app; cek CSS logis |
| `check-logical-css.sh` | Tolak properti CSS fisik (`margin-left`, dll.) |
| `release.sh <app> <versi>` | Bangun zip rilis + checksum + manifest (+ tanda tangan bila `DK_SIGNING_KEY` ada) |
| `sign.php keygen \| sign <file> \| verify <file> <kunci-publik>` | Kunci & tanda tangan Ed25519 |
