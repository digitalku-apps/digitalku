<?php

declare(strict_types=1);

namespace App\Siakad\Keuangan\Models;

use Digitalku\Core\Access\Scopes\HasDataScope;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A payment towards a bill: uploaded transfer proof (waits for verification)
 * or cash recorded by finance staff (accepted at once). Instalments allowed.
 *
 * @property int $id
 * @property string|null $nomor
 * @property int $tagihan_id
 * @property int $prodi_id
 * @property int|null $user_id
 * @property string $jumlah
 * @property string $metode
 * @property Carbon $tanggal
 * @property string|null $bukti_path
 * @property string|null $catatan
 * @property string $status
 * @property string|null $alasan_tolak
 * @property int|null $dicatat_oleh
 * @property int|null $diverifikasi_oleh
 * @property Carbon|null $diverifikasi_at
 * @property-read Tagihan|null $tagihan
 */
class Pembayaran extends Model
{
    use Auditable, HasDataScope;

    public const MENUNGGU = 'menunggu';

    public const DITERIMA = 'diterima';

    public const DITOLAK = 'ditolak';

    public const TRANSFER = 'transfer';

    public const TUNAI = 'tunai';

    /** Paid through the online payment gateway (module-payment). */
    public const ONLINE = 'online';

    protected $table = 'sia_pembayaran';

    protected $guarded = ['id'];

    /** @var array<string, mixed> */
    protected $attributes = ['status' => self::MENUNGGU];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'diverifikasi_at' => 'datetime'];
    }

    /** @return array<string, string> */
    public function dataScopeColumns(): array
    {
        return ['prodi' => 'prodi_id', 'self' => 'user_id'];
    }

    /** @return BelongsTo<Tagihan, $this> */
    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(Tagihan::class)->withoutGlobalScopes();
    }
}
