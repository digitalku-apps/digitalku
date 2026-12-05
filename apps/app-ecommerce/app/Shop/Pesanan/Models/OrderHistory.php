<?php

declare(strict_types=1);

namespace App\Shop\Pesanan\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $order_id
 * @property string|null $dari
 * @property string $ke
 * @property string|null $catatan
 * @property string $oleh pelanggan | admin | sistem
 * @property int|null $user_id
 * @property Carbon $created_at
 * @property-read User|null $user
 */
class OrderHistory extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'shop_order_histories';

    protected $guarded = ['id'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
