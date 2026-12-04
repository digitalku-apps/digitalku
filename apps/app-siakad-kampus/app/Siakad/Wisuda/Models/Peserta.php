<?php

declare(strict_types=1);

namespace App\Siakad\Wisuda\Models;

use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Orang\Models\Mahasiswa;
use Digitalku\Core\Access\Scopes\HasDataScope;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Graduation participant. Students apply (diajukan), staff approve or refuse;
 * yudisium sets the decree on approved participants and makes them graduates.
 *
 * @property int $id
 * @property int $periode_id
 * @property int $mahasiswa_id
 * @property int|null $prodi_id
 * @property int|null $user_id
 * @property string $status
 * @property string $judul_ta
 * @property string|null $ipk
 * @property int $sks
 * @property string|null $predikat
 * @property string|null $catatan
 * @property string|null $nomor_sk
 * @property Carbon|null $tanggal_yudisium
 * @property Carbon|null $created_at
 * @property-read Periode|null $periode
 * @property-read Mahasiswa|null $mahasiswa
 * @property-read Prodi|null $prodi
 */
class Peserta extends Model
{
    use Auditable, HasDataScope;

    public const DIAJUKAN = 'diajukan';

    public const DISETUJUI = 'disetujui';

    public const DITOLAK = 'ditolak';

    public const STATUS = [self::DIAJUKAN, self::DISETUJUI, self::DITOLAK];

    public const PREDIKAT = ['dengan_pujian', 'sangat_memuaskan', 'memuaskan'];

    protected $table = 'sia_wisuda_peserta';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['tanggal_yudisium' => 'date', 'sks' => 'integer'];
    }

    public function dataScopeColumns(): array
    {
        return ['prodi' => 'prodi_id', 'self' => 'user_id'];
    }

    /** @return BelongsTo<Periode, $this> */
    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }

    /** @return BelongsTo<Mahasiswa, $this> */
    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class)->withoutGlobalScopes();
    }

    /** @return BelongsTo<Prodi, $this> */
    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class)->withoutGlobalScopes();
    }

    public function sudahYudisium(): bool
    {
        return $this->tanggal_yudisium !== null;
    }

    /** Status key for display: diajukan | disetujui | ditolak | lulus (after yudisium). */
    public function tahap(): string
    {
        return $this->sudahYudisium() ? 'lulus' : $this->status;
    }
}
