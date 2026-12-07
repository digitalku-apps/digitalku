<?php

declare(strict_types=1);

namespace App\Desa\Kabar\Models;

use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Village event (spec 50 §5). Past events stay listed in the archive.
 *
 * @property int $id
 * @property string $judul
 * @property string|null $deskripsi
 * @property Carbon $mulai
 * @property Carbon|null $selesai
 * @property string|null $lokasi
 * @property string|null $penyelenggara
 */
class Agenda extends Model
{
    use Auditable;

    protected $table = 'desa_agenda';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['mulai' => 'datetime', 'selesai' => 'datetime'];
    }

    /**
     * Not over yet (running or upcoming).
     *
     * @param  Builder<self>  $query
     */
    public function scopeMendatang(Builder $query): void
    {
        $query->where(fn ($q) => $q->where('mulai', '>=', now())->orWhere('selesai', '>=', now()));
    }

    /** @param  Builder<self>  $query */
    public function scopeLewat(Builder $query): void
    {
        $query->where('mulai', '<', now())->where(fn ($q) => $q->whereNull('selesai')->orWhere('selesai', '<', now()));
    }
}
