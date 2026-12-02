<?php

declare(strict_types=1);

namespace App\Siakad\Presensi;

use App\Siakad\Perkuliahan\Models\Kelas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Attendance access (spec 20 §3, §8):
 * - lecturer (siakad.presensi.isi): only classes they teach;
 * - BAAK (siakad.presensi.update): any class within their program scope;
 * - viewers (siakad.presensi.view, e.g. kaprodi): read-only within scope;
 * - students see only their own attendance (Presensi saya).
 */
class Akses
{
    public function isPengampu(?Model $user, Kelas $kelas): bool
    {
        if ($user === null || ! $this->can($user, 'siakad.presensi.isi')) {
            return false;
        }

        return DB::table('sia_kelas_dosen as kd')->join('sia_dosen as d', 'd.id', '=', 'kd.dosen_id')
            ->where('kd.kelas_id', $kelas->id)->where('d.user_id', $user->getKey())->exists();
    }

    public function canView(?Model $user, Kelas $kelas): bool
    {
        return $this->isPengampu($user, $kelas)
            || ($user !== null && ($this->can($user, 'siakad.presensi.view') || $this->can($user, 'siakad.presensi.update')) && $kelas->isWithinDataScope($user));
    }

    public function canEdit(?Model $user, Kelas $kelas): bool
    {
        return $this->isPengampu($user, $kelas)
            || ($user !== null && $this->can($user, 'siakad.presensi.update') && $kelas->isWithinDataScope($user));
    }

    private function can(Model $user, string $ability): bool
    {
        return method_exists($user, 'can') && $user->can($ability);
    }
}
