<?php

declare(strict_types=1);

namespace App\Desa\Halaman\Models;

use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Static page at /halaman/{slug} (spec 50 §12); published pages with tampil_menu join the site menu.
 *
 * @property int $id
 * @property string $judul
 * @property string $slug
 * @property string|null $isi
 * @property string|null $layout
 * @property bool $tampil_menu
 * @property int $urutan
 * @property bool $terbit
 * @property Carbon|null $updated_at
 */
class Halaman extends Model
{
    use Auditable;

    protected $table = 'desa_halaman';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['tampil_menu' => 'boolean', 'terbit' => 'boolean', 'urutan' => 'integer'];
    }

    /** @param  Builder<self>  $query */
    public function scopeTerbit(Builder $query): void
    {
        $query->where('terbit', true);
    }
}
