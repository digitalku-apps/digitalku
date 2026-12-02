<?php

declare(strict_types=1);

namespace App\Siakad\Nilai;

use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Perkuliahan\Models\Kelas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Grade access (spec 20 §3, §9):
 * - lecturer (siakad.nilai.isi): only classes they teach, while not locked;
 * - BAAK (siakad.nilai.update): classes within program scope; unlocks with a reason;
 * - viewers (siakad.nilai.view, e.g. kaprodi): read-only within scope;
 * - students (siakad.nilai.self): only their own, only published grades;
 * - academic advisors may see KHS / transcript of their advisees.
 */
class Akses
{
    public function isPengampu(?Model $user, Kelas $kelas): bool
    {
        if ($user === null || ! $this->can($user, 'siakad.nilai.isi')) {
            return false;
        }

        return DB::table('sia_kelas_dosen as kd')->join('sia_dosen as d', 'd.id', '=', 'kd.dosen_id')
            ->where('kd.kelas_id', $kelas->id)->where('d.user_id', $user->getKey())->exists();
    }

    public function isManager(?Model $user, Kelas $kelas): bool
    {
        return $user !== null && $this->can($user, 'siakad.nilai.update') && $kelas->isWithinDataScope($user);
    }

    public function canView(?Model $user, Kelas $kelas): bool
    {
        return $this->isPengampu($user, $kelas) || $this->isManager($user, $kelas)
            || ($user !== null && $this->can($user, 'siakad.nilai.view') && $kelas->isWithinDataScope($user));
    }

    public function canEdit(?Model $user, Kelas $kelas): bool
    {
        return ! $kelas->nilaiTerkunci() && ($this->isPengampu($user, $kelas) || $this->isManager($user, $kelas));
    }

    public function canUnlock(?Model $user, Kelas $kelas): bool
    {
        return $kelas->nilaiTerkunci() && $this->isManager($user, $kelas);
    }

    /** KHS / transcript of a student. */
    public function canViewMahasiswa(?Model $user, Mahasiswa $mahasiswa): bool
    {
        if ($user === null) {
            return false;
        }
        if ($mahasiswa->user_id !== null && (int) $mahasiswa->user_id === (int) $user->getKey()) {
            return $this->can($user, 'siakad.nilai.self');
        }
        if ($this->can($user, 'siakad.krs.approve') && $mahasiswa->dosen_wali_id !== null
            && DB::table('sia_dosen')->where('id', $mahasiswa->dosen_wali_id)->where('user_id', $user->getKey())->exists()) {
            return true;
        }

        return ($this->can($user, 'siakad.nilai.view') || $this->can($user, 'siakad.nilai.update')) && $mahasiswa->isWithinDataScope($user);
    }

    private function can(Model $user, string $ability): bool
    {
        return method_exists($user, 'can') && $user->can($ability);
    }
}
