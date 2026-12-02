<?php

declare(strict_types=1);

namespace App\Siakad\Keuangan;

use App\Siakad\Keuangan\Models\Dispensasi;
use App\Siakad\Keuangan\Models\Pembayaran;
use App\Siakad\Keuangan\Models\Tagihan;
use App\Siakad\Keuangan\Models\Tarif;
use App\Siakad\Orang\Models\Mahasiswa;
use Illuminate\Database\Eloquent\Model;

/**
 * Who may see / change finance data (spec 20 §3, §10):
 * - the student (siakad.tagihan.self): only their own bills and payments; may upload a transfer proof;
 * - finance staff (siakad.tagihan.*, tarif.*, dispensasi.*): within their program scope;
 * - viewers (siakad.tagihan.view, e.g. BAAK / kaprodi): read-only within their program scope.
 * Always checked explicitly (records are loaded without the global data scope).
 */
class Akses
{
    public function mahasiswaOf(?Model $user): ?Mahasiswa
    {
        return $user === null ? null : Mahasiswa::withoutDataScope()->where('user_id', $user->getKey())->first();
    }

    public function isOwner(?Model $user, Tagihan|Pembayaran|Dispensasi $record): bool
    {
        return $user !== null && $record->user_id !== null && (int) $record->user_id === (int) $user->getKey()
            && $this->can($user, 'siakad.tagihan.self');
    }

    public function canViewTagihan(?Model $user, Tagihan $tagihan): bool
    {
        return $this->isOwner($user, $tagihan) || $this->staff($user, 'siakad.tagihan.view', $tagihan);
    }

    public function canManageTagihan(?Model $user, Tagihan $tagihan): bool
    {
        return $this->staff($user, 'siakad.tagihan.update', $tagihan);
    }

    /** Create a bill (manual or bulk) for a student. */
    public function canBill(?Model $user, Mahasiswa $mahasiswa): bool
    {
        return $this->staff($user, 'siakad.tagihan.create', $mahasiswa);
    }

    /** The student uploads a transfer proof for an open bill. */
    public function canUpload(?Model $user, Tagihan $tagihan): bool
    {
        return $tagihan->terbuka() && $this->isOwner($user, $tagihan);
    }

    /** Record a cash payment. */
    public function canRecord(?Model $user, Tagihan $tagihan): bool
    {
        return $tagihan->terbuka() && $this->staff($user, 'siakad.tagihan.verify', $tagihan);
    }

    public function canViewPembayaran(?Model $user, Pembayaran $pembayaran): bool
    {
        return $this->isOwner($user, $pembayaran) || $this->staff($user, 'siakad.tagihan.view', $pembayaran);
    }

    public function canVerify(?Model $user, Pembayaran $pembayaran): bool
    {
        return $pembayaran->status === Pembayaran::MENUNGGU && $this->staff($user, 'siakad.tagihan.verify', $pembayaran);
    }

    public function canManageTarif(?Model $user, Tarif $tarif): bool
    {
        return $this->staff($user, 'siakad.tarif.update', $tarif);
    }

    public function canManageDispensasi(?Model $user, Mahasiswa|Dispensasi $record): bool
    {
        return $this->staff($user, 'siakad.dispensasi.update', $record);
    }

    private function staff(?Model $user, string $ability, Tagihan|Pembayaran|Dispensasi|Tarif|Mahasiswa $record): bool
    {
        return $user !== null && $this->can($user, $ability) && $record->isWithinDataScope($user);
    }

    private function can(Model $user, string $ability): bool
    {
        return method_exists($user, 'can') && $user->can($ability);
    }
}
