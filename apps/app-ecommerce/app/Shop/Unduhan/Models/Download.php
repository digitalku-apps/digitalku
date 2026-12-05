<?php

declare(strict_types=1);

namespace App\Shop\Unduhan\Models;

use App\Shop\Pelanggan\Models\Customer;
use App\Shop\Pesanan\Models\Order;
use App\Shop\Pesanan\Models\OrderItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Download right for one digital order item.
 *
 * @property int $id
 * @property int $order_item_id
 * @property int $order_id
 * @property int|null $customer_id
 * @property string $token
 * @property int $jumlah
 * @property int|null $batas
 * @property Carbon|null $kedaluwarsa_at
 * @property Carbon|null $terakhir_at
 */
class Download extends Model
{
    public const string TERSEDIA = 'tersedia';

    public const string HABIS = 'habis';

    public const string KEDALUWARSA = 'kedaluwarsa';

    public const string DICABUT = 'dicabut';

    protected $table = 'shop_downloads';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['kedaluwarsa_at' => 'datetime', 'terakhir_at' => 'datetime', 'jumlah' => 'integer', 'batas' => 'integer'];
    }

    /** @return BelongsTo<OrderItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function sisa(): ?int
    {
        return $this->batas === null ? null : max(0, $this->batas - $this->jumlah);
    }
}
