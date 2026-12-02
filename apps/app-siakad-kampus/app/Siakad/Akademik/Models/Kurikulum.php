<?php

declare(strict_types=1);

namespace App\Siakad\Akademik\Models;

use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Support\BlocksDeletion;
use Digitalku\Core\Access\Scopes\HasDataScope;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property int $prodi_id
 * @property string $nama
 * @property int $tahun_mulai
 * @property bool $aktif
 */
class Kurikulum extends Model implements BlocksDeletion
{
    use Auditable, HasDataScope;

    protected $table = 'sia_kurikulum';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'tahun_mulai' => 'integer'];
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

    /** @return BelongsToMany<MataKuliah, $this> */
    public function mataKuliah(): BelongsToMany
    {
        return $this->belongsToMany(MataKuliah::class, 'sia_kurikulum_mk')->withPivot(['id', 'semester', 'wajib']);
    }

    public function deletionBlocker(): ?string
    {
        return Mahasiswa::withoutDataScope()->where('kurikulum_id', $this->id)->exists() ? __('siakad::siakad.kurikulum.in_use') : null;
    }
}
