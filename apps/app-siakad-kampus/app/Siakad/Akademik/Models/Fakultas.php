<?php

declare(strict_types=1);

namespace App\Siakad\Akademik\Models;

use App\Siakad\Support\BlocksDeletion;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

/**
 * @property int $id
 * @property string $kode
 * @property string|null $singkatan
 * @property bool $aktif
 */
class Fakultas extends Model implements BlocksDeletion
{
    use Auditable, HasTranslations;

    protected $table = 'sia_fakultas';

    protected $guarded = ['id'];

    /** @var list<string> */
    public array $translatable = ['nama'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    /** @return HasMany<Prodi, $this> */
    public function prodi(): HasMany
    {
        return $this->hasMany(Prodi::class);
    }

    public function deletionBlocker(): ?string
    {
        return Prodi::withoutDataScope()->where('fakultas_id', $this->id)->exists() ? __('siakad::siakad.fakultas.in_use') : null;
    }

    /** @return array<int, string> id → name, for selects */
    public static function options(): array
    {
        return static::query()->orderBy('kode')->get()->mapWithKeys(fn (self $f) => [$f->id => $f->getTranslation('nama', app()->getLocale())])->all();
    }
}
