<?php

declare(strict_types=1);

namespace App\Shop\Kasir\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One payment of a POS sale (mixed payments = several rows). Non-cash payments are recorded, not processed.
 *
 * @property int $id
 * @property int $order_id
 * @property string $metode
 * @property int $jumlah
 * @property string|null $referensi
 * @property Carbon|null $created_at
 */
class PosPayment extends Model
{
    public const TUNAI = 'tunai';

    public const METODE = [self::TUNAI, 'qris', 'transfer', 'kartu'];

    public const UPDATED_AT = null;

    protected $table = 'shop_pos_payments';

    protected $guarded = ['id'];
}
