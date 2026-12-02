<?php

declare(strict_types=1);

namespace App\Siakad\Orang\Models;

use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Support\BlocksDeletion;
use Digitalku\Core\Access\Scopes\HasDataScope;
use Digitalku\Core\Audit\Auditable;
use Digitalku\Core\Auth\Users;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property int|null $user_id
 * @property int|null $prodi_id
 * @property string|null $nidn
 * @property string|null $nidk
 * @property string|null $nuptk
 * @property string|null $nip
 * @property string $nama
 * @property string|null $gelar_depan
 * @property string|null $gelar_belakang
 * @property string|null $jabatan_fungsional
 * @property string $status
 * @property string|null $email
 */
class Dosen extends Model implements BlocksDeletion
{
    use Auditable, HasDataScope;

    public const STATUS = ['aktif', 'tugas_belajar', 'cuti', 'keluar', 'pensiun'];

    public const JABATAN = ['Tenaga Pengajar', 'Asisten Ahli', 'Lektor', 'Lektor Kepala', 'Profesor'];

    /** Statuses that keep the sign-in account active. */
    public const CAN_SIGN_IN = ['aktif', 'tugas_belajar', 'cuti'];

    protected $table = 'sia_dosen';

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'aktif'];

    protected $guarded = ['id', 'user_id'];

    public function dataScopeColumns(): array
    {
        return ['prodi' => 'prodi_id', 'self' => 'user_id'];
    }

    /** @return BelongsTo<Prodi, $this> */
    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    /** @return BelongsTo<Model, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(Users::model());
    }

    /** @return HasMany<Mahasiswa, $this> */
    public function perwalian(): HasMany
    {
        return $this->hasMany(Mahasiswa::class, 'dosen_wali_id');
    }

    /** Username: NIDN, else NIDK, NUPTK or NIP. */
    public function username(): ?string
    {
        return $this->nidn ?: ($this->nidk ?: ($this->nuptk ?: ($this->nip ?: null)));
    }

    /** "Dr. Budi Santoso, M.Kom." */
    public function namaLengkap(): string
    {
        return trim(($this->gelar_depan ? $this->gelar_depan.' ' : '').$this->nama.($this->gelar_belakang ? ', '.$this->gelar_belakang : ''));
    }

    public function deletionBlocker(): ?string
    {
        $used = Mahasiswa::withoutDataScope()->where('dosen_wali_id', $this->id)->exists()
            || DB::table('sia_kelas_dosen')->where('dosen_id', $this->id)->exists();

        return $used ? __('siakad::siakad.dosen.in_use') : null;
    }

    /** @return array<int, string> active lecturers, id → full name */
    public static function options(?int $prodiId = null): array
    {
        return static::withoutDataScope()->where('status', 'aktif')
            ->when($prodiId !== null, fn ($q) => $q->orderByRaw('CASE WHEN prodi_id = ? THEN 0 ELSE 1 END', [$prodiId]))
            ->orderBy('nama')->get()->mapWithKeys(fn (self $d) => [$d->id => $d->namaLengkap()])->all();
    }
}
