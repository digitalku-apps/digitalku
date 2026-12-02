<?php

declare(strict_types=1);

namespace App\Siakad\Orang\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $mahasiswa_id
 * @property int|null $semester_id
 * @property string|null $dari
 * @property string $ke
 * @property Carbon $tanggal
 * @property string|null $keterangan
 */
class MahasiswaStatus extends Model
{
    protected $table = 'sia_mahasiswa_status';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }
}
