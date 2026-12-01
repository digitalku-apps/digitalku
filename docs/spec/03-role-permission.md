# 03 — Role, Permission, Data Scope & Impersonate

Status: disepakati · 2026-11-30
Lokasi: `core/src/Access/` · Basis: `spatie/laravel-permission`

## 1. Role
### Role bawaan core
| Role | Hak | Aturan |
|---|---|---|
| `super-admin` | Semua (bypass semua permission & scope) | Tidak bisa dihapus/diubah. Minimal 1 user aktif. |
| `admin` | Semua kecuali: kelola modul, backup/restore, kelola Super Admin | Tidak bisa dihapus. Permission bisa diubah. |
| `user` | Profil & dashboard | Role default untuk akun baru. |

- App menambah role sendiri lewat registry. Contoh Siakad kampus: `baak`, `kaprodi`, `dosen`, `mahasiswa`, `keuangan`.
- Role dari app/modul ditandai `is_system`: tidak bisa dihapus, tapi permission-nya boleh diubah admin.
- Admin bisa membuat role kustom dari UI.
- **Satu user boleh punya banyak role.** Hak akhirnya = gabungan (union) semua role.

## 2. Permission
- Format: `{modul}.{resource}.{aksi}`
  - `core.users.create`
  - `payment.transactions.view`
  - `siakad.nilai.update`
- Aksi standar: `view`, `create`, `update`, `delete`, `export`, `import`. Aksi khusus boleh ditambah (mis. `siakad.krs.approve`).

### Pendaftaran
```php
public function permissions(PermissionRegistry $p): void
{
    $p->group('payment', ['id' => 'Pembayaran', 'en' => 'Payment'])
      ->resource('transactions', ['view', 'export'])
      ->resource('gateways', ['view', 'update']);

    $p->grant('admin', 'payment.*');   // default untuk role
}
```

### Sinkronisasi
- Dijalankan saat modul diaktifkan/di-update dan lewat `php artisan dk:permissions:sync`.
- Menambah permission baru dan memberi default ke role.
- Permission milik modul yang di-uninstall ikut dihapus.
- **Tidak menimpa** perubahan yang sudah dibuat admin.

### UI
- Halaman role: daftar role dan jumlah user per role.
- Edit role (drawer kanan): matriks centang yang dikelompokkan per modul → resource → aksi, dengan centang per grup.

## 3. Data scope
Membatasi **data mana** yang boleh dilihat, di luar soal **aksi apa** yang boleh dilakukan.

### Konsep
- **Jenis scope** didaftarkan oleh app.
  - Siakad kampus: `fakultas`, `prodi`
  - Siakad sekolah: `kelas`
  - Web desa: `dusun`
- **Penugasan scope** menempel pada pasangan user + role.
  - User A, role `kaprodi`, scope `prodi` = [Informatika]
  - User A, role `dosen`, tanpa scope (= semua yang diizinkan role)
- **Scope `self`** (bawaan core): hanya data milik sendiri. Contoh: mahasiswa hanya melihat KRS miliknya.

### Pendaftaran jenis scope
```php
$scopes->type('prodi', ['id' => 'Program Studi', 'en' => 'Study Program'])
       ->options(fn () => Prodi::pluck('nama', 'id'));

$scopes->type('fakultas', ['id' => 'Fakultas', 'en' => 'Faculty'])
       ->options(fn () => Fakultas::pluck('nama', 'id'))
       ->expandsTo('prodi', fn (array $ids) =>               // hierarki
           Prodi::whereIn('fakultas_id', $ids)->pluck('id')->all());
```

### Pemakaian di model
```php
class Mahasiswa extends Model
{
    use HasDataScope;

    public function dataScopeColumns(): array
    {
        return ['prodi' => 'prodi_id', 'self' => 'user_id'];   // jenis scope → kolom
    }

    // opsional: hanya role pemegang permission ini yang dihitung
    public function dataScopePermission(): ?string
    {
        return 'siakad.mahasiswa.view';
    }
}
```
- Global scope otomatis memfilter query sesuai scope user yang sedang login.
- Beberapa role: hasilnya gabungan (OR) dari semua scope.
- Role tanpa scope untuk model itu = tidak dibatasi.
- `super-admin` selalu bypass.
- Bisa dimatikan sementara untuk proses sistem (job, CLI): `Mahasiswa::withoutDataScope()`.
- Policy/gate juga memeriksa scope untuk satu record (mis. edit nilai mahasiswa prodi lain → ditolak).

### Skema
`dk_role_scopes`

| Kolom | Catatan |
|---|---|
| `user_id` | |
| `role_id` | |
| `scope_type` | `prodi`, `fakultas`, `self`, ... |
| `scope_ids` | JSON array, mis. `[3, 7]` |

### UI
- Saat memberi role ke user (drawer kanan), muncul pilihan scope jika role itu memakai scope.
- Contoh: role Kaprodi → pilih prodi.

## 4. Impersonate (login sebagai user lain)
### Aturan
- Butuh permission `core.users.impersonate`. Default hanya `super-admin` dan `admin`.
- **Tidak bisa** impersonate `super-admin`.
- `admin` tidak bisa impersonate `admin` lain.
- Butuh konfirmasi password sebelum mulai.
- Tidak melewati tantangan 2FA user target (admin sudah terverifikasi dengan 2FA-nya sendiri).
- Berhenti otomatis setelah 30 menit.

### Selama impersonate
- Banner merah permanen: "Anda masuk sebagai {nama} — Kembali ke akun saya".
- Aksi yang **diblokir**:
  - ganti password/email
  - mengubah 2FA
  - melihat recovery code
  - impersonate lagi
  - mengelola role
- Audit log mencatat setiap aksi dengan `causer` = user target dan `impersonator_id` = admin asli.
- Mulai dan selesai impersonate juga dicatat di audit log.
- Notifikasi login perangkat baru tidak dikirim ke user target.

## 5. Halaman
| Halaman | Bentuk |
|---|---|
| Daftar role | Tabel |
| Buat/edit role + matriks permission | Drawer kanan (lebar) |
| Hapus role | Konfirmasi (modal tengah) |
| Beri role + scope ke user | Drawer kanan (dari halaman user) |
| Mulai impersonate | Konfirmasi password (modal tengah) |

## 6. Perintah CLI
| Perintah | Fungsi |
|---|---|
| `dk:permissions:sync` | Sinkronisasi permission dari registry |
| `dk:role:assign {username} {role}` | Beri role (darurat / skrip) |
