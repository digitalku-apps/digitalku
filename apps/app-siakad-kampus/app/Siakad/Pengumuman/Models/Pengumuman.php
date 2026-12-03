<?php

declare(strict_types=1);

namespace App\Siakad\Pengumuman\Models;

use App\Siakad\Akademik\Models\Prodi;
use Digitalku\Core\Access\Scopes\HasDataScope;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Announcement by BAAK / kaprodi (spec 20 §11). Audience: every filter that
 * is set must match (program, intake year, role); none set = everyone.
 *
 * @property int $id
 * @property string $judul
 * @property string $isi
 * @property int|null $prodi_id
 * @property int|null $angkatan
 * @property string|null $peran mahasiswa | dosen | null (everyone)
 * @property bool $publik also shown on the public website
 * @property Carbon $terbit_at
 * @property Carbon|null $berakhir
 * @property Carbon|null $dikirim_at notifications sent
 * @property int|null $user_id author
 * @property Carbon|null $created_at
 * @property-read Prodi|null $prodi
 */
class Pengumuman extends Model
{
    use Auditable, HasDataScope;

    public const PERAN = ['mahasiswa', 'dosen'];

    protected $table = 'sia_pengumuman';

    protected $guarded = ['id', 'user_id', 'dikirim_at'];

    protected function casts(): array
    {
        return ['publik' => 'boolean', 'terbit_at' => 'datetime', 'berakhir' => 'date', 'dikirim_at' => 'datetime', 'angkatan' => 'integer'];
    }

    public function dataScopeColumns(): array
    {
        return ['prodi' => 'prodi_id'];
    }

    /** @return BelongsTo<Prodi, $this> */
    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    /**
     * Published and not expired.
     *
     * @param  Builder<self>  $query
     */
    public function scopeTayang(Builder $query): void
    {
        $query->where('terbit_at', '<=', now())
            ->where(fn (Builder $q) => $q->whereNull('berakhir')->orWhereDate('berakhir', '>=', now()->toDateString()));
    }

    /** "S1 Informatika · angkatan 2025 · mahasiswa", or "everyone". */
    public function sasaran(): string
    {
        $parts = array_filter([
            $this->prodi_id !== null ? Prodi::withoutDataScope()->find($this->prodi_id)?->label() : null,
            $this->angkatan !== null ? __('siakad::siakad.pengumuman.angkatan_n', ['n' => $this->angkatan]) : null,
            $this->peran !== null ? __('siakad::siakad.pengumuman.peran_list.'.$this->peran) : null,
        ]);

        return $parts === [] ? __('siakad::siakad.pengumuman.target_all') : implode(' · ', $parts);
    }
}
