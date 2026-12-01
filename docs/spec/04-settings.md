# 04 — Settings Registry

Status: disepakati · 2026-11-30
Lokasi: `core/src/Settings/`

## 1. Struktur
**Kategori → Card → Field**

Kategori bawaan core:

| Kategori | Card |
|---|---|
| Umum | Identitas (nama institusi, alamat, kontak), Regional (zona waktu, format tanggal, mata uang) |
| Branding | Logo & favicon, Warna, Font |
| Tampilan | Theme frontend, Footer |
| Keamanan | Password, Two-Factor, Sesi, Login (lihat [02](02-auth-2fa.md)) |
| Email | SMTP, Pengirim, Tes kirim |
| Bahasa | Bahasa default, Bahasa aktif |
| Notifikasi | Kanal default per jenis notifikasi |
| Sistem | Maintenance, Log |

Modul dan app menambah kategori atau card sendiri, mis. Akademik (Siakad) atau Pembayaran (`module-payment`).

### Yang **tidak** masuk settings (tetap di `.env`)
- `APP_KEY`, `APP_ENV`, `APP_DEBUG`, `APP_URL`
- Kredensial database
- Driver cache/session/queue

Settings SMTP dan sejenisnya menimpa config Laravel saat boot.

## 2. Pendaftaran
```php
public function settings(SettingsRegistry $s): void
{
    $s->category('payment', ['id' => 'Pembayaran', 'en' => 'Payment'])
      ->icon('credit-card')
      ->order(50)
      ->permission('payment.settings.update')
      ->card('midtrans', ['id' => 'Midtrans', 'en' => 'Midtrans'], function (Card $c) {
          $c->description(['id' => 'Kunci API Midtrans', 'en' => 'Midtrans API keys']);
          $c->toggle('enabled')->label([...])->default(false);
          $c->select('mode')->options(['sandbox', 'production'])->default('sandbox')
            ->visibleWhen('enabled', true);
          $c->secret('server_key')->rules('required_if:enabled,true');
          $c->action('test', ['id' => 'Tes koneksi', 'en' => 'Test connection'], TestMidtrans::class);
          $c->keywords(['gateway', 'api key']);          // untuk pencarian
      });
}
```
Key akhir: `{kategori}.{card}.{field}`, mis. `payment.midtrans.server_key`.

## 3. Tipe field
| Tipe | Catatan |
|---|---|
| `text`, `textarea`, `number`, `email`, `url` | |
| `toggle` | |
| `select`, `multiselect`, `radio` | opsi statis atau closure |
| `color` | dengan preview |
| `image`, `file` | disimpan via media manager |
| `secret` | terenkripsi, tidak pernah ditampilkan ulang (hanya "sudah diisi") |
| `json`, `key-value`, `repeater` | |
| `timezone`, `locale`, `currency` | daftar bawaan |
| `custom` | komponen Livewire sendiri |

Setiap field bisa diberi:
- `label`, `help` (multi-bahasa)
- `default`
- `rules` (validasi Laravel)
- `visibleWhen` (tampil berdasarkan field lain)
- `readonly`
- `userOverridable` (lihat bagian 5)

## 4. Penyimpanan & akses
### Tabel `dk_settings`
| Kolom | Catatan |
|---|---|
| `key` | unique, `{kategori}.{card}.{field}` |
| `value` | JSON |
| `is_encrypted` | |
| `updated_by` | |
| `updated_at` | |

- **Hanya nilai yang diubah yang disimpan.** Nilai default berasal dari registry. Reset ke default = hapus baris.
- Semua settings dimuat sekali per request dari cache, lalu cache dibersihkan setiap kali ada yang disimpan.

### Akses di kode
```php
setting('general.identity.name');
setting('payment.midtrans.enabled', false);
settings()->set('general.identity.name', 'Universitas X');
```

## 5. Preferensi per user
- Field yang ditandai `userOverridable` punya nilai global (default) dan **boleh ditimpa oleh tiap user**.
- Preferensi per user bawaan core:

| Preferensi | Default diambil dari |
|---|---|
| Bahasa | `language.default.locale` |
| Mode tampilan (terang/gelap/ikut sistem) | `branding.colors.mode` |
| Zona waktu | `general.regional.timezone` |
| Format tanggal | `general.regional.date_format` |
| Kepadatan tabel (padat/normal) | `appearance.admin.density` |
| Notifikasi (kanal per jenis) | `notifications.defaults.*` |

- Modul/app boleh menambah preferensi sendiri.
- Diatur user di **Profil → Preferensi**, dengan tombol "pakai default sistem" per item.

### Tabel `dk_user_settings`
| Kolom | Catatan |
|---|---|
| `user_id` | |
| `key` | sama dengan key settings global |
| `value` | JSON |

### Akses
```php
preference('general.regional.timezone');           // user login → fallback global
preference('general.regional.timezone', $user);
```

## 6. Halaman settings
- Kiri: daftar kategori (difilter sesuai permission). Kanan: card-card kategori terpilih.
- **Tiap card punya tombol Simpan sendiri** dan validasi sendiri.
- Ada indikator "belum disimpan" saat ada perubahan.
- Menu titik tiga di tiap card berisi **Kembalikan ke default** (dengan konfirmasi modal tengah).
- Aksi card (mis. "Tes kirim email") ditampilkan sebagai tombol di card. Hasilnya muncul di toast.

### Pencarian
- Kotak cari di atas daftar kategori. Shortcut: `/`.
- Mencari di label kategori, card, field, teks bantuan, dan `keywords`, dalam semua bahasa aktif.
- Hasil berupa daftar `Kategori › Card › Field`. Klik → pindah ke kategori itu, scroll ke card, field disorot.
- Hanya menampilkan settings yang boleh diakses user.

## 7. Export & import
### Export
- Pilih kategori yang mau diekspor (default: semua) → file `settings-{tanggal}.json`.
- **Secret tidak ikut diekspor secara default**, karena terenkripsi dengan `APP_KEY` instalasi asal.
- Opsi "sertakan secret": butuh konfirmasi password. Secret diekspor dalam bentuk terbuka dengan peringatan bahwa file harus dijaga.

Format:
```json
{
  "format": "digitalku-settings",
  "version": 1,
  "app": "app-siakad-kampus",
  "core": "1.0.0",
  "exported_at": "2026-11-30T10:00:00+07:00",
  "settings": {
    "general.identity.name": "Universitas X",
    "branding.colors.primary": "#1d4ed8"
  }
}
```

### Import
- Upload file JSON → **preview perbedaan** di drawer kanan (nilai lama → nilai baru) dengan centang per item.
- Validasi dengan aturan field masing-masing. Key yang tidak dikenal (modul belum terpasang) ditampilkan dan dilewati.
- Diterapkan setelah konfirmasi, lalu dicatat di audit log.

## 8. Keamanan & audit
- Hak akses per kategori (mis. `core.settings.security`, `core.settings.email`).
- Setiap perubahan tercatat di audit log: key, nilai lama, nilai baru, pengubah. **Nilai secret tidak dicatat**, hanya "diubah".
- Kategori Keamanan & Sistem butuh konfirmasi password sebelum menyimpan.

## 9. Perintah CLI
| Perintah | Fungsi |
|---|---|
| `dk:settings:get {key}` | Lihat nilai |
| `dk:settings:set {key} {value}` | Ubah nilai |
| `dk:settings:export {file}` | Export |
| `dk:settings:import {file}` | Import |
| `dk:settings:cache-clear` | Bersihkan cache |
