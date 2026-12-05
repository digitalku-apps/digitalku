<?php

declare(strict_types=1);

namespace App\Shop\Promo\Models;

use App\Shop\Pesanan\Models\Order;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One order that used a coupon. Removed when the order is cancelled or expires,
 * so the coupon can be used again.
 *
 * @property int $id
 * @property int $coupon_id
 * @property int $order_id
 * @property int|null $customer_id
 * @property string|null $email
 * @property int $potongan
 * @property Carbon|null $created_at
 */
class CouponUsage extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'shop_coupon_usages';

    protected $guarded = ['id'];

    /** @return BelongsTo<Coupon, $this> */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
