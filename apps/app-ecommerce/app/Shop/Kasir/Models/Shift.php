<?php

declare(strict_types=1);

namespace App\Shop\Kasir\Models;

use App\Models\User;
use App\Shop\Pesanan\Models\Order;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A cashier's shift: opening cash, sales, cash movements, closing count.
 *
 * @property int $id
 * @property int $user_id
 * @property int $kas_awal
 * @property int|null $kas_seharusnya
 * @property int|null $kas_dihitung
 * @property int|null $selisih
 * @property string|null $catatan
 * @property Carbon $dibuka_at
 * @property Carbon|null $ditutup_at
 */
class Shift extends Model
{
    use Auditable;

    protected $table = 'shop_pos_shifts';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['dibuka_at' => 'datetime', 'ditutup_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** @return HasMany<CashMove, $this> */
    public function moves(): HasMany
    {
        return $this->hasMany(CashMove::class);
    }

    public function terbuka(): bool
    {
        return $this->ditutup_at === null;
    }
}
