<?php

declare(strict_types=1);

namespace App\News\Iklan\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Daily impressions and clicks of one ad.
 *
 * @property int $id
 * @property int $ad_id
 * @property Carbon $tanggal
 * @property int $tayang
 * @property int $klik
 */
class AdStat extends Model
{
    public $timestamps = false;

    protected $table = 'news_ad_stats';

    protected $fillable = ['ad_id', 'tanggal', 'tayang', 'klik'];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'tayang' => 'integer', 'klik' => 'integer'];
    }
}
