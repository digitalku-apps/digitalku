<?php

declare(strict_types=1);

namespace App\News\Taksonomi\Models;

use App\News\Support\BlocksDeletion;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * News section (rubrik), at most two levels deep (spec 40 §6).
 *
 * @property int $id
 * @property int|null $parent_id
 * @property string $nama
 * @property string $slug
 * @property string|null $deskripsi
 * @property string|null $warna
 * @property int $urutan
 * @property bool $tampil_menu
 * @property bool $aktif
 * @property Carbon|null $updated_at
 */
class Category extends Model implements BlocksDeletion
{
    use Auditable;

    protected $table = 'news_categories';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'tampil_menu' => 'boolean', 'urutan' => 'integer'];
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
    public function scopeAktif(Builder $query): void
    {
        $query->where('aktif', true);
    }

    public function deletionBlocker(): ?string
    {
        return $this->children()->exists() ? __('news::news.rubrik.blocked_children') : null;
    }

    /** "Nasional › Politik" */
    public function path(): string
    {
        return $this->parent !== null ? $this->parent->nama.' › '.$this->nama : $this->nama;
    }

    /**
     * Top-level sections that may become a parent (two levels only), without $exclude.
     *
     * @return array<int, string>
     */
    public static function parentOptions(?int $exclude = null): array
    {
        return self::query()->whereNull('parent_id')->whereKeyNot($exclude ?? 0)
            ->orderBy('urutan')->orderBy('nama')->pluck('nama', 'id')->all();
    }

    /**
     * All sections for selects, nested names.
     *
     * @return array<int, string>
     */
    public static function options(): array
    {
        return self::query()->with('parent')->orderBy('urutan')->get()
            ->mapWithKeys(fn (self $c) => [$c->id => $c->path()])->sort()->all();
    }
}
