<?php

declare(strict_types=1);

namespace App\Siakad\Krs\Models;

use App\Siakad\Akademik\Models\MataKuliah;
use App\Siakad\Perkuliahan\Models\Kelas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One class in a KRS. Grade columns are filled by the grades feature.
 *
 * @property int $id
 * @property int $krs_id
 * @property int $kelas_id
 * @property int $mata_kuliah_id
 * @property int $sks
 * @property string|null $nilai_angka
 * @property string|null $nilai_huruf
 * @property string|null $bobot
 * @property-read Krs|null $krs
 * @property-read Kelas|null $kelas
 * @property-read MataKuliah|null $mataKuliah
 */
class KrsDetail extends Model
{
    protected $table = 'sia_krs_detail';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['sks' => 'integer'];
    }

    /** @return BelongsTo<Krs, $this> */
    public function krs(): BelongsTo
    {
        return $this->belongsTo(Krs::class)->withoutGlobalScopes();
    }

    /** @return BelongsTo<Kelas, $this> */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class)->withoutGlobalScopes();
    }

    /** @return BelongsTo<MataKuliah, $this> */
    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class)->withoutGlobalScopes();
    }
}
