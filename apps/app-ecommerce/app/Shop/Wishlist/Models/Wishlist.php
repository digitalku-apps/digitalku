<?php

declare(strict_types=1);

namespace App\Shop\Wishlist\Models;

use App\Shop\Katalog\Models\Product;
use App\Shop\Pelanggan\Models\Customer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A product a customer saved for later.
 *
 * @property int $id
 * @property int $customer_id
 * @property int $product_id
 */
class Wishlist extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'shop_wishlists';

    protected $guarded = ['id'];

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
