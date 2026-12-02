<?php

declare(strict_types=1);

namespace App\Siakad\Keuangan\Models;

use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Orang\Models\Mahasiswa;
use Digitalku\Core\Access\Scopes\HasDataScope;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Permission to fill in the KRS before the bill is paid off (spec 20 §10).
 *
 * @property int $id
 * @property int $mahasiswa_id
 * @property int $semester_id
 * @property int $prodi_id
 * @property int|null $user_id
 * @property string $alasan
 * @property Carbon $berlaku_sampai
 * @property int|null $dibuat_oleh
 * @property-read Mahasiswa|null $mahasiswa
 * @property-read Semester|null $semester
 */
class Dispensasi extends Model
{
    use Auditable, HasDataScope;

    protected $table = 'sia_dispensasi';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['berlaku_sampai' => 'date'];
    }

    /** @return array<string, string> */
    public function dataScopeColumns(): array
    {
        return ['prodi' => 'prodi_id', 'self' => 'user_id'];
    }

    /** @return BelongsTo<Mahasiswa, $this> */
    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class)->withoutGlobalScopes();
    }

    /** @return BelongsTo<Semester, $this> */
    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function berlaku(): bool
    {
        return $this->berlaku_sampai->endOfDay()->isFuture();
    }
}
