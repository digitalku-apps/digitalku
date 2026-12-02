<?php

declare(strict_types=1);

namespace App\Siakad\Keuangan\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $tagihan_id
 * @property string $nama
 * @property string $nominal
 */
class TagihanItem extends Model
{
    public $timestamps = false;

    protected $table = 'sia_tagihan_item';

    protected $guarded = ['id'];
}
