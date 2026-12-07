<?php

declare(strict_types=1);

namespace App\Desa\Kabar\Models;

use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * News category (one level).
 *
 * @property int $id
 * @property string $nama
 * @property string $slug
 * @property int $urutan
 */
class Kategori extends Model
{
    use Auditable;

    protected $table = 'desa_kabar_kategori';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['urutan' => 'integer'];
    }

    /** @return HasMany<Kabar, $this> */
    public function kabar(): HasMany
    {
        return $this->hasMany(Kabar::class);
    }

    /** @return array<int, string> */
    public static function options(): array
    {
        return self::query()->orderBy('urutan')->orderBy('nama')->pluck('nama', 'id')->all();
    }
}
