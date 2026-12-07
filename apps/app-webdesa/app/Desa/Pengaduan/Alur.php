<?php

declare(strict_types=1);

namespace App\Desa\Pengaduan;

use App\Desa\Pengaduan\Models\Pengaduan;
use App\Desa\Pengaduan\Notifications\PengaduanMasuk;
use App\Desa\Pengaduan\Notifications\PengaduanWarga;
use App\Desa\Support\Kode;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

/** Complaint workflow (spec 50 §11): baru → diproses → selesai / ditolak, with a response the reporter sees. */
class Alur
{
    /** Staff get a summary at most once an hour. */
    private const JEDA_KABAR = 3600;

    /**
     * @param  array{nama: string, telepon?: string|null, email?: string|null, kategori: string, judul: string, isi: string, publik?: bool}  $data
     * @param  list<string>  $foto  paths on the private disk
     */
    public function terima(array $data, array $foto): Pengaduan
    {
        $pengaduan = Pengaduan::query()->create([
            'nama' => trim($data['nama']), 'telepon' => $data['telepon'] ?? null, 'email' => $data['email'] ?? null,
            'kategori' => $data['kategori'], 'judul' => trim($data['judul']), 'isi' => trim($data['isi']),
            'publik' => (bool) ($data['publik'] ?? false), 'foto' => $foto ?: null, 'status' => Pengaduan::BARU,
        ]);
        if (Cache::add('desa.pengaduan.kabar', true, self::JEDA_KABAR)) {
            $petugas = Kode::pemegang('desa.pengaduan.update');
            if ($petugas->isNotEmpty()) {
                rescue(fn () => Notification::send($petugas, new PengaduanMasuk(Pengaduan::query()->where('status', Pengaduan::BARU)->count())));
            }
        }

        return $pengaduan;
    }

    /** Save status, response and public flag; the reporter gets an e-mail when the response changes. */
    public function tanggapi(Pengaduan $pengaduan, User $petugas, string $status, ?string $tanggapan, bool $publik): void
    {
        $tanggapan = filled($tanggapan) ? trim((string) $tanggapan) : null;
        $berubah = $tanggapan !== null && $tanggapan !== $pengaduan->tanggapan;
        $pengaduan->fill(['status' => $status, 'tanggapan' => $tanggapan, 'publik' => $publik]);
        $pengaduan->petugas_id ??= $petugas->id;
        if ($berubah) {
            $pengaduan->ditanggapi_at = now();
        }
        $pengaduan->save();

        if ($berubah && $pengaduan->email !== null) {
            rescue(fn () => Notification::route('mail', $pengaduan->email)->notify(new PengaduanWarga($pengaduan)));
        }
    }
}
