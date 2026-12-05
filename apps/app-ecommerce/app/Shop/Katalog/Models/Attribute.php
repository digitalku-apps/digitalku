<?php

declare(strict_types=1);

namespace App\Shop\Katalog\Models;

use App\Shop\Support\BlocksDeletion;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

/**
 * Variant axis such as Color or Size, with its values.
 *
 * @property int $id
 * @property string $kode
 * @property int $urutan
 */
class Attribute extends Model implements BlocksDeletion
{
    use Auditable, HasTranslations;

    protected $table = 'shop_attributes';

    protected $guarded = ['id'];

    /** @var list<string> */
    public array $translatable = ['nama'];

    protected function casts(): array
    {
        return ['urutan' => 'integer'];
    }

    /** @return HasMany<AttributeValue, $this> */
    public function values(): HasMany
    {
        return $this->hasMany(AttributeValue::class)->orderBy('urutan')->orderBy('id');
    }

    /** @return BelongsToMany<Product, $this> */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'shop_product_attributes');
    }

    public function deletionBlocker(): ?string
    {
        return $this->products()->withTrashed()->exists() ? __('shop::shop.atribut.blocked_products') : null;
    }

    /** @return array<int, string> */
    public static function options(): array
    {
        return self::query()->orderBy('urutan')->get()->mapWithKeys(fn (self $a) => [$a->id => (string) $a->getTranslation('nama', app()->getLocale())])->all();
    }
}
