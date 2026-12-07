<?php

declare(strict_types=1);

namespace App\Desa\Potensi\Models;

use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Category of village potential (tourism, farming, …).
 *
 * @property int $id
 * @property string $nama
 * @property string $slug
 * @property string|null $ikon
 * @property int $urutan
 */
class KategoriPotensi extends Model
{
    use Auditable;

    protected $table = 'desa_potensi_kategori';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['urutan' => 'integer'];
    }

    /** @return HasMany<Potensi, $this> */
    public function potensi(): HasMany
    {
        return $this->hasMany(Potensi::class, 'kategori_id');
    }

    /** @return array<int, string> */
    public static function options(): array
    {
        return self::query()->orderBy('urutan')->orderBy('nama')->pluck('nama', 'id')->all();
    }
}
