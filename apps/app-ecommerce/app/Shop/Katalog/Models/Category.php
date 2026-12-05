<?php

declare(strict_types=1);

namespace App\Shop\Katalog\Models;

use App\Shop\Support\BlocksDeletion;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

/**
 * Product category; may sit under a parent category.
 *
 * @property int $id
 * @property int|null $parent_id
 * @property string $slug
 * @property string|null $gambar
 * @property int $urutan
 * @property bool $aktif
 */
class Category extends Model implements BlocksDeletion
{
    use Auditable, HasTranslations;

    public const DISK = 'public';

    protected $table = 'shop_categories';

    protected $guarded = ['id'];

    /** @var list<string> */
    public array $translatable = ['nama', 'deskripsi'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'urutan' => 'integer'];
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

    /** @return BelongsToMany<Product, $this> */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'shop_category_product');
    }

    public function deletionBlocker(): ?string
    {
        if ($this->children()->exists()) {
            return __('shop::shop.kategori.blocked_children');
        }

        return $this->products()->exists() ? __('shop::shop.kategori.blocked_products') : null;
    }

    public function gambarUrl(): ?string
    {
        return Media::url($this->gambar, self::DISK);
    }

    /** "Pakaian › Kaos" */
    public function path(): string
    {
        $names = [];
        $seen = [];
        for ($c = $this; $c !== null && ! isset($seen[$c->id]); $c = $c->parent) {
            $seen[$c->id] = true;
            array_unshift($names, (string) $c->getTranslation('nama', app()->getLocale()));
        }

        return implode(' › ', $names);
    }

    /**
     * Options for selects, nested names, optionally without $exclude and its descendants.
     *
     * @return array<int, string>
     */
    public static function options(?int $exclude = null): array
    {
        $all = self::query()->with('parent')->orderBy('urutan')->get();
        $blocked = [];
        if ($exclude !== null) {
            $blocked = [$exclude];
            do {
                $more = $all->whereIn('parent_id', $blocked)->pluck('id')->diff($blocked)->all();
                $blocked = [...$blocked, ...$more];
            } while ($more !== []);
        }

        return $all->reject(fn (self $c) => in_array($c->id, $blocked, true))
            ->mapWithKeys(fn (self $c) => [$c->id => $c->path()])->sort()->all();
    }

    protected static function booted(): void
    {
        static::deleted(fn (self $c) => Media::delete($c->gambar, self::DISK));
    }
}
