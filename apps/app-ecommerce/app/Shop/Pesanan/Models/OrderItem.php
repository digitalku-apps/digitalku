<?php

declare(strict_types=1);

namespace App\Shop\Pesanan\Models;

use App\Shop\Katalog\Models\Product;
use App\Shop\Katalog\Models\Variant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $order_id
 * @property int|null $variant_id
 * @property int|null $product_id
 * @property string $nama
 * @property string|null $varian
 * @property string $sku
 * @property int $harga
 * @property int $qty
 * @property int $diskon
 * @property int $qty_retur
 * @property int $subtotal
 * @property int $berat
 * @property bool $digital
 */
class OrderItem extends Model
{
    public $timestamps = false;

    protected $table = 'shop_order_items';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['digital' => 'boolean'];
    }

    /** @return BelongsTo<Variant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(Variant::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function namaLengkap(): string
    {
        return $this->nama.($this->varian ? ' — '.$this->varian : '');
    }
}
