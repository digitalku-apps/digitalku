<?php

declare(strict_types=1);

namespace App\Siakad\Presensi\Models;

use App\Siakad\Orang\Models\Mahasiswa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Attendance of one student at one meeting.
 *
 * @property int $id
 * @property int $pertemuan_id
 * @property int $mahasiswa_id
 * @property string $status hadir | izin | sakit | alpa
 * @property string|null $keterangan
 * @property-read Pertemuan|null $pertemuan
 * @property-read Mahasiswa|null $mahasiswa
 */
class Presensi extends Model
{
    public const STATUS = ['hadir', 'izin', 'sakit', 'alpa'];

    protected $table = 'sia_presensi';

    protected $guarded = ['id'];

    /** @return BelongsTo<Pertemuan, $this> */
    public function pertemuan(): BelongsTo
    {
        return $this->belongsTo(Pertemuan::class);
    }

    /** @return BelongsTo<Mahasiswa, $this> */
    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class)->withoutGlobalScopes();
    }
}
