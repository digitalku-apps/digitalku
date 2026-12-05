<?php

declare(strict_types=1);

namespace App\Shop\Keranjang;

use Illuminate\Database\Eloquent\Model;

/**
 * Cart line of a signed-in customer.
 *
 * @property int $id
 * @property int $customer_id
 * @property int $variant_id
 * @property int $qty
 */
class CartItem extends Model
{
    protected $table = 'shop_cart_items';

    protected $guarded = ['id'];
}
