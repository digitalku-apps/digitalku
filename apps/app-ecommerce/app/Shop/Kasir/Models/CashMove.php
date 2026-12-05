<?php

declare(strict_types=1);

namespace App\Shop\Kasir\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Cash in or out of the drawer outside sales: masuk, keluar, setor (to the safe/bank), retur (cash refund).
 *
 * @property int $id
 * @property int $shift_id
 * @property string $jenis
 * @property int $jumlah
 * @property string|null $catatan
 * @property int|null $user_id
 * @property Carbon|null $created_at
 */
class CashMove extends Model
{
    public const MASUK = 'masuk';

    public const KELUAR = 'keluar';

    public const SETOR = 'setor';

    public const RETUR = 'retur';

    public const MANUAL = [self::MASUK, self::KELUAR, self::SETOR];

    public const UPDATED_AT = null;

    protected $table = 'shop_pos_cash_moves';

    protected $guarded = ['id'];

    /** @return BelongsTo<Shift, $this> */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    /** Effect on the cash drawer: + in, − out. */
    public function efek(): int
    {
        return $this->jenis === self::MASUK ? $this->jumlah : -$this->jumlah;
    }
}
