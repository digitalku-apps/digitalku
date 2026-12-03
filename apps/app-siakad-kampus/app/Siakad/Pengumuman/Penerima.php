<?php

declare(strict_types=1);

namespace App\Siakad\Pengumuman;

use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Krs\Akses;
use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Pengumuman\Models\Pengumuman;
use Digitalku\Core\Auth\Users;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Who sees an announcement, and who is notified about it. */
class Penerima
{
    public function __construct(private readonly Akses $akses) {}

    /**
     * Announcements currently shown to the user, newest first.
     *
     * @return Builder<Pengumuman>
     */
    public function untuk(?Model $user): Builder
    {
        $query = Pengumuman::withoutDataScope()->tayang()->latest('terbit_at')->latest('id');
        if ($user === null) {
            return $query->whereRaw('1 = 0');
        }

        if (($mahasiswa = $this->akses->mahasiswaOf($user)) !== null) {
            return $query->where(fn (Builder $q) => $q->whereNull('peran')->orWhere('peran', 'mahasiswa'))
                ->where(fn (Builder $q) => $q->whereNull('prodi_id')->orWhere('prodi_id', $mahasiswa->prodi_id))
                ->where(fn (Builder $q) => $q->whereNull('angkatan')->orWhere('angkatan', $mahasiswa->angkatan));
        }

        if (($dosen = $this->akses->dosenOf($user)) !== null) {
            return $query->whereNull('angkatan')->where(fn (Builder $q) => $q->whereNull('peran')->orWhere('peran', 'dosen'))
                ->where(fn (Builder $q) => $q->whereNull('prodi_id')->when($dosen->prodi_id !== null, fn (Builder $q) => $q->orWhere('prodi_id', $dosen->prodi_id)));
        }

        // Staff: announcements for everyone, or for a program within their scope.
        return $query->whereNull('angkatan')->whereNull('peran')
            ->where(fn (Builder $q) => $q->whereNull('prodi_id')->orWhereIn('prodi_id', Prodi::query()->select('id')));
    }

    /**
     * Sign-in accounts of the students and lecturers the announcement is for.
     *
     * @return Builder<Model>
     */
    public function akun(Pengumuman $pengumuman): Builder
    {
        $ids = collect();
        if ($pengumuman->peran !== 'dosen') {
            $ids = $ids->merge(Mahasiswa::withoutDataScope()->whereNotNull('user_id')->whereIn('status', Mahasiswa::CAN_SIGN_IN)
                ->when($pengumuman->prodi_id !== null, fn ($q) => $q->where('prodi_id', $pengumuman->prodi_id))
                ->when($pengumuman->angkatan !== null, fn ($q) => $q->where('angkatan', $pengumuman->angkatan))
                ->pluck('user_id'));
        }
        if ($pengumuman->peran !== 'mahasiswa' && $pengumuman->angkatan === null) {
            $ids = $ids->merge(Dosen::withoutDataScope()->whereNotNull('user_id')->whereIn('status', Dosen::CAN_SIGN_IN)
                ->when($pengumuman->prodi_id !== null, fn ($q) => $q->where('prodi_id', $pengumuman->prodi_id))
                ->pluck('user_id'));
        }

        return Users::model()::query()->whereIn((new (Users::model()))->getKeyName(), $ids->unique()->values()->all())->where('is_active', true);
    }
}
