<?php

declare(strict_types=1);

namespace App\Shop\Kasir\Models;

use App\Shop\Pesanan\Models\Order;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Items brought back from a POS sale: stock returns, money goes back.
 *
 * @property int $id
 * @property int $order_id
 * @property int|null $shift_id
 * @property int|null $user_id
 * @property string $nomor
 * @property int $total
 * @property string $metode
 * @property string $alasan
 * @property list<array{order_item_id: int, nama: string, qty: int, jumlah: int}> $items
 */
class OrderReturn extends Model
{
    use Auditable;

    protected $table = 'shop_order_returns';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['items' => 'array'];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
