<?php

declare(strict_types=1);

namespace App\Shop\Pesanan\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Bank transfer receipt uploaded by the buyer (private disk).
 *
 * @property int $id
 * @property int $order_id
 * @property string $path
 * @property string|null $bank_tujuan
 * @property string $nama_pengirim
 * @property int $jumlah
 * @property Carbon $tanggal
 * @property string $status menunggu | diterima | ditolak
 * @property string|null $catatan
 * @property int|null $diperiksa_oleh
 * @property Carbon|null $diperiksa_at
 * @property Carbon $created_at
 * @property-read Order $order
 * @property-read User|null $pemeriksa
 */
class PaymentProof extends Model
{
    public const DISK = 'local';

    public const MENUNGGU = 'menunggu';

    public const DITERIMA = 'diterima';

    public const DITOLAK = 'ditolak';

    protected $table = 'shop_payment_proofs';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'diperiksa_at' => 'datetime'];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<User, $this> */
    public function pemeriksa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diperiksa_oleh');
    }

    protected static function booted(): void
    {
        static::deleted(fn (self $p) => Storage::disk(self::DISK)->delete($p->path));
    }
}
