<?php

declare(strict_types=1);

namespace App\Siakad\Nilai\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Score (0–100) of one student for one component.
 *
 * @property int $id
 * @property int $krs_detail_id
 * @property int $komponen_id
 * @property string $nilai
 */
class Nilai extends Model
{
    protected $table = 'sia_nilai';

    protected $guarded = ['id'];
}
