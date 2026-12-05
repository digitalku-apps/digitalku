<?php

declare(strict_types=1);

namespace App\Shop\Katalog\Models;

use App\Shop\Stok\Models\StockMovement;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Sellable unit with its own SKU, price and stock. Stock only changes
 * through App\Shop\Stok\Stok (every change is a movement).
 *
 * @property int $id
 * @property int $product_id
 * @property string $sku
 * @property string|null $barcode
 * @property int $harga
 * @property int|null $harga_coret
 * @property int|null $harga_modal
 * @property int $berat
 * @property int|null $panjang
 * @property int|null $lebar
 * @property int|null $tinggi
 * @property int $stok
 * @property bool $kelola_stok
 * @property bool $izinkan_habis
 * @property bool $aktif
 * @property int $urutan
 */
class Variant extends Model
{
    use Auditable;

    protected $table = 'shop_variants';

    protected $guarded = ['id', 'stok'];

    protected function casts(): array
    {
        return [
            'harga' => 'integer', 'harga_coret' => 'integer', 'harga_modal' => 'integer', 'berat' => 'integer',
            'panjang' => 'integer', 'lebar' => 'integer', 'tinggi' => 'integer', 'stok' => 'integer',
            'kelola_stok' => 'boolean', 'izinkan_habis' => 'boolean', 'aktif' => 'boolean', 'urutan' => 'integer',
        ];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    /** @return BelongsToMany<AttributeValue, $this> */
    public function values(): BelongsToMany
    {
        return $this->belongsToMany(AttributeValue::class, 'shop_variant_values');
    }

    /** @return HasMany<StockMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /** "Merah / XL" (empty for the single variant of a simple product). */
    public function label(): string
    {
        return $this->values->sortBy(fn (AttributeValue $v) => $v->attribute_id)->pluck('nilai')->implode(' / ');
    }

    /** Product name plus the variant label. */
    public function fullName(): string
    {
        $label = $this->label();

        return $this->product->nama().($label !== '' ? ' — '.$label : '');
    }

    /** Can $qty units be sold right now? */
    public function available(int $qty = 1): bool
    {
        return $this->aktif && (! $this->kelola_stok || $this->izinkan_habis || $this->stok >= $qty);
    }

    public function menipis(): bool
    {
        return $this->kelola_stok && $this->stok <= (int) setting('toko.stok.menipis', 5);
    }
}
