<?php

declare(strict_types=1);

namespace App\Desa\Galeri\Models;

use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * YouTube/Vimeo video in the gallery (spec 50 §7).
 *
 * @property int $id
 * @property string $judul
 * @property string $url
 * @property Carbon|null $tanggal
 * @property bool $aktif
 */
class Video extends Model
{
    use Auditable;

    protected $table = 'desa_video';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'aktif' => 'boolean'];
    }

    /** @param  Builder<self>  $query */
    public function scopeAktif(Builder $query): void
    {
        $query->where('aktif', true);
    }
}
