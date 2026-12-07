<?php

declare(strict_types=1);

namespace App\News\Halaman\Models;

use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Static page at /halaman/{slug} (spec 40 §10). With tampil_redaksi the
 * newsroom list (author profiles) is shown below the content.
 *
 * @property int $id
 * @property string $judul
 * @property string $slug
 * @property string|null $isi
 * @property string|null $layout
 * @property bool $tampil_redaksi
 * @property bool $tampil_menu
 * @property int $urutan
 * @property bool $terbit
 * @property Carbon|null $updated_at
 */
class Page extends Model
{
    use Auditable;

    protected $table = 'news_pages';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['tampil_redaksi' => 'boolean', 'tampil_menu' => 'boolean', 'terbit' => 'boolean', 'urutan' => 'integer'];
    }

    /** @param  Builder<self>  $query */
    public function scopeTerbit(Builder $query): void
    {
        $query->where('terbit', true);
    }
}
