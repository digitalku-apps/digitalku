<?php

declare(strict_types=1);

namespace App\Shop\Katalog\Models;

use App\Shop\Support\BlocksDeletion;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $nama
 * @property string $slug
 * @property string|null $logo
 */
class Brand extends Model implements BlocksDeletion
{
    use Auditable;

    public const DISK = 'public';

    protected $table = 'shop_brands';

    protected $guarded = ['id'];

    /** @return HasMany<Product, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function deletionBlocker(): ?string
    {
        return $this->products()->withTrashed()->exists() ? __('shop::shop.merek.blocked_products') : null;
    }

    public function logoUrl(): ?string
    {
        return Media::url($this->logo, self::DISK);
    }

    /** @return array<int, string> */
    public static function options(): array
    {
        return self::query()->orderBy('nama')->pluck('nama', 'id')->all();
    }

    protected static function booted(): void
    {
        static::deleted(fn (self $b) => Media::delete($b->logo, self::DISK));
    }
}
