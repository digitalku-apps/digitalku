<?php

declare(strict_types=1);

namespace App\Siakad\Presensi\Models;

use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Perkuliahan\Models\Kelas;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One meeting of a class (spec 20 §8).
 *
 * @property int $id
 * @property int $kelas_id
 * @property int $ke
 * @property string $jenis
 * @property Carbon $tanggal
 * @property string $topik
 * @property string|null $catatan
 * @property int|null $dosen_id
 * @property int|null $user_id
 * @property-read Kelas|null $kelas
 * @property-read Dosen|null $dosen
 * @property-read Collection<int, Presensi> $presensi
 */
class Pertemuan extends Model
{
    use Auditable;

    public const JENIS = ['kuliah', 'uts', 'uas'];

    protected $table = 'sia_pertemuan';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'ke' => 'integer'];
    }

    /** @return BelongsTo<Kelas, $this> */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class)->withoutGlobalScopes();
    }

    /** @return BelongsTo<Dosen, $this> */
    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class)->withoutGlobalScopes();
    }

    /** @return HasMany<Presensi, $this> */
    public function presensi(): HasMany
    {
        return $this->hasMany(Presensi::class);
    }
}
