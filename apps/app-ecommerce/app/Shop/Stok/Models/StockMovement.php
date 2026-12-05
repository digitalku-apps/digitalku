<?php

declare(strict_types=1);

namespace App\Shop\Stok\Models;

use App\Models\User;
use App\Shop\Katalog\Models\Variant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One change of a variant's stock (spec 30 §5). Never edited or deleted.
 *
 * @property int $id
 * @property int $variant_id
 * @property int $jumlah
 * @property int $stok_setelah
 * @property string $jenis
 * @property string|null $referensi_type
 * @property int|null $referensi_id
 * @property string|null $catatan
 * @property int|null $user_id
 * @property Carbon|null $created_at
 */
class StockMovement extends Model
{
    public const AWAL = 'awal';

    public const MASUK = 'masuk';

    public const KELUAR = 'keluar';

    public const PENYESUAIAN = 'penyesuaian';

    public const PENJUALAN = 'penjualan';

    public const RETUR = 'retur';

    public const BATAL = 'batal';

    /** Kinds staff can enter by hand. */
    public const MANUAL = [self::MASUK, self::KELUAR, self::PENYESUAIAN];

    public const JENIS = [self::AWAL, self::MASUK, self::KELUAR, self::PENYESUAIAN, self::PENJUALAN, self::RETUR, self::BATAL];

    public const UPDATED_AT = null;

    protected $table = 'shop_stock_movements';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['jumlah' => 'integer', 'stok_setelah' => 'integer'];
    }

    /** @return BelongsTo<Variant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(Variant::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
