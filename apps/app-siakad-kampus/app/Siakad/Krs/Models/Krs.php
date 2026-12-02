<?php

declare(strict_types=1);

namespace App\Siakad\Krs\Models;

use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Orang\Models\Mahasiswa;
use Digitalku\Core\Access\Scopes\HasDataScope;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Study plan of one student in one term (spec 20 §7).
 *
 * @property int $id
 * @property int $mahasiswa_id
 * @property int $semester_id
 * @property int $prodi_id
 * @property int|null $user_id
 * @property string $status
 * @property int $batas_sks
 * @property string|null $ips_lalu
 * @property int|null $dosen_wali_id
 * @property string|null $catatan
 * @property Carbon|null $diajukan_at
 * @property Carbon|null $disetujui_at
 * @property int|null $disetujui_oleh
 * @property-read Mahasiswa|null $mahasiswa
 * @property-read Semester|null $semester
 * @property-read Dosen|null $dosenWali
 * @property-read Collection<int, KrsDetail> $detail
 */
class Krs extends Model
{
    use Auditable, HasDataScope;

    public const DRAF = 'draf';

    public const DIAJUKAN = 'diajukan';

    public const DISETUJUI = 'disetujui';

    public const DIKEMBALIKAN = 'dikembalikan';

    public const STATUS = [self::DRAF, self::DIAJUKAN, self::DISETUJUI, self::DIKEMBALIKAN];

    protected $table = 'sia_krs';

    protected $guarded = ['id'];

    /** @var array<string, mixed> */
    protected $attributes = ['status' => self::DRAF];

    protected function casts(): array
    {
        return ['batas_sks' => 'integer', 'diajukan_at' => 'datetime', 'disetujui_at' => 'datetime'];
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

    /** @return BelongsTo<Dosen, $this> */
    public function dosenWali(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_wali_id')->withoutGlobalScopes();
    }

    /** @return HasMany<KrsDetail, $this> */
    public function detail(): HasMany
    {
        return $this->hasMany(KrsDetail::class);
    }

    public function totalSks(): int
    {
        return (int) $this->detail()->sum('sks');
    }

    /** Draft or returned: the student may still change it. */
    public function isOpen(): bool
    {
        return in_array($this->status, [self::DRAF, self::DIKEMBALIKAN], true);
    }
}
