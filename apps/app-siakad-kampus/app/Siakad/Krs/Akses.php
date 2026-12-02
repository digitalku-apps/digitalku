<?php

declare(strict_types=1);

namespace App\Siakad\Krs;

use App\Siakad\Krs\Models\Krs;
use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Orang\Models\Mahasiswa;
use Illuminate\Database\Eloquent\Model;

/**
 * Who may see / change / decide a KRS (spec 20 §3, §7):
 * - the student: only their own, while open and inside the KRS/revision window;
 * - the academic advisor: only KRS of their current advisees (approve / return);
 * - BAAK (siakad.krs.update): any KRS within their program scope, at any time;
 * - viewers (siakad.krs.view, e.g. kaprodi): read-only within their program scope.
 */
class Akses
{
    public function mahasiswaOf(?Model $user): ?Mahasiswa
    {
        return $user === null ? null : Mahasiswa::withoutDataScope()->where('user_id', $user->getKey())->first();
    }

    public function dosenOf(?Model $user): ?Dosen
    {
        return $user === null ? null : Dosen::withoutDataScope()->where('user_id', $user->getKey())->first();
    }

    public function isOwner(?Model $user, Krs $krs): bool
    {
        return $user !== null && $krs->user_id !== null && (int) $krs->user_id === (int) $user->getKey()
            && $this->can($user, 'siakad.krs.isi');
    }

    public function isWali(?Model $user, Krs $krs): bool
    {
        if ($user === null || ! $this->can($user, 'siakad.krs.approve')) {
            return false;
        }
        $dosen = $this->dosenOf($user);
        $waliId = $krs->mahasiswa?->dosen_wali_id;

        return $dosen !== null && $waliId !== null && (int) $waliId === $dosen->id;
    }

    public function isManager(?Model $user, Krs $krs): bool
    {
        return $user !== null && $this->can($user, 'siakad.krs.update') && $krs->isWithinDataScope($user);
    }

    public function canView(?Model $user, Krs $krs): bool
    {
        return $this->isOwner($user, $krs) || $this->isWali($user, $krs)
            || ($user !== null && $this->can($user, 'siakad.krs.view') && $krs->isWithinDataScope($user));
    }

    public function canEdit(?Model $user, Krs $krs): bool
    {
        if ($this->isManager($user, $krs)) {
            return true;
        }

        return $this->isOwner($user, $krs) && $krs->isOpen() && $krs->semester !== null && Periode::open($krs->semester);
    }

    public function canDecide(?Model $user, Krs $krs): bool
    {
        return $krs->status === Krs::DIAJUKAN && ($this->isWali($user, $krs) || $this->isManager($user, $krs));
    }

    private function can(Model $user, string $ability): bool
    {
        return method_exists($user, 'can') && $user->can($ability);
    }
}
