<?php

declare(strict_types=1);

namespace App\Desa\Profil\Models;

use App\Desa\Support\BlocksDeletion;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Administrative area: dusun → RW → RT (spec 50 §4).
 *
 * @property int $id
 * @property int|null $parent_id
 * @property string $tingkat
 * @property string $nama
 * @property string|null $ketua
 * @property int $urutan
 * @property-read Wilayah|null $parent
 */
class Wilayah extends Model implements BlocksDeletion
{
    use Auditable;

    public const DUSUN = 'dusun';

    public const RW = 'rw';

    public const RT = 'rt';

    /** Level => parent level. */
    public const INDUK = [self::DUSUN => null, self::RW => self::DUSUN, self::RT => self::RW];

    protected $table = 'desa_wilayah';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['urutan' => 'integer', 'parent_id' => 'integer'];
    }

    /** @return BelongsTo<self, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<self, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** @param  Builder<self>  $query */
    public function scopeTingkat(Builder $query, string $tingkat): void
    {
        $query->where('tingkat', $tingkat);
    }

    public function label(): string
    {
        return __('desa::desa.wilayah.tingkat_'.$this->tingkat).' '.$this->nama;
    }

    /** "Dusun Krajan › RW 01 › RT 02" */
    public function path(): string
    {
        $parts = [];
        for ($w = $this; $w !== null; $w = $w->parent) {
            array_unshift($parts, $w->label());
        }

        return implode(' › ', $parts);
    }

    /**
     * Options for the parent select of a level.
     *
     * @return array<int, string>
     */
    public static function options(string $tingkat): array
    {
        return self::query()->tingkat($tingkat)->with('parent.parent')->orderBy('urutan')->orderBy('nama')->get()
            ->mapWithKeys(fn (self $w) => [$w->id => $w->path()])->all();
    }

    public function deletionBlocker(): ?string
    {
        return $this->children()->exists() ? __('desa::desa.wilayah.punya_anak') : null;
    }
}
