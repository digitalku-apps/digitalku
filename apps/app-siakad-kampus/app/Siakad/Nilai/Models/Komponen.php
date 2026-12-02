<?php

declare(strict_types=1);

namespace App\Siakad\Nilai\Models;

use App\Siakad\Perkuliahan\Models\Kelas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Grade component of a class (e.g. Tugas 20%).
 *
 * @property int $id
 * @property int $kelas_id
 * @property string $nama
 * @property string $bobot
 * @property string|null $sumber
 * @property int $urutan
 */
class Komponen extends Model
{
    protected $table = 'sia_kelas_komponen';

    protected $guarded = ['id'];

    /** @return BelongsTo<Kelas, $this> */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class)->withoutGlobalScopes();
    }

    /** Weight without trailing zeros ("20", "12.5"); the database may return 20 or "20.00". */
    public function persen(): string
    {
        return rtrim(rtrim(number_format((float) $this->bobot, 2, '.', ''), '0'), '.');
    }
}
