<?php

declare(strict_types=1);

namespace App\Shop\Pesanan\Models;

use App\Models\User;
use App\Shop\Kasir\Models\OrderReturn;
use App\Shop\Kasir\Models\PosPayment;
use App\Shop\Pelanggan\Models\Customer;
use App\Shop\Pesanan\Pajak;
use App\Shop\Support\Rupiah;
use App\Shop\Support\Url;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Store order (spec 30 §7). Amounts in whole rupiah.
 *
 * @property int $id
 * @property string $nomor
 * @property string $token
 * @property int|null $customer_id
 * @property int|null $shift_id
 * @property int|null $user_id
 * @property string $kanal
 * @property string $status
 * @property string $nama
 * @property string|null $email
 * @property string|null $telepon
 * @property array<string, string|null>|null $alamat
 * @property string|null $pengiriman_kode
 * @property string|null $pengiriman_label
 * @property string|null $kurir
 * @property string|null $layanan
 * @property string|null $resi
 * @property int $berat
 * @property int $subtotal
 * @property int $ongkir
 * @property int $diskon
 * @property int $pajak
 * @property float|null $pajak_tarif
 * @property bool $pajak_termasuk
 * @property int $total
 * @property int $dibayar
 * @property int $kembalian
 * @property string $metode_bayar
 * @property string|null $kupon_kode
 * @property string|null $catatan
 * @property string|null $catatan_admin
 * @property Carbon|null $batas_bayar_at
 * @property Carbon|null $dibayar_at
 * @property Carbon|null $dikirim_at
 * @property Carbon|null $selesai_at
 * @property Carbon|null $dibatalkan_at
 * @property Carbon $created_at
 * @property-read Customer|null $customer
 */
class Order extends Model
{
    use Auditable;

    public const MENUNGGU_BAYAR = 'menunggu-bayar';

    public const DIBAYAR = 'dibayar';

    public const DIPROSES = 'diproses';

    public const DIKIRIM = 'dikirim';

    public const SELESAI = 'selesai';

    public const DIBATALKAN = 'dibatalkan';

    public const KEDALUWARSA = 'kedaluwarsa';

    public const DIKEMBALIKAN = 'dikembalikan';

    public const STATUS = [self::MENUNGGU_BAYAR, self::DIBAYAR, self::DIPROSES, self::DIKIRIM, self::SELESAI, self::DIBATALKAN, self::KEDALUWARSA, self::DIKEMBALIKAN];

    /** Allowed transitions (spec 30 §7). */
    public const ALUR = [
        self::MENUNGGU_BAYAR => [self::DIBAYAR, self::DIBATALKAN, self::KEDALUWARSA],
        self::DIBAYAR => [self::DIPROSES, self::SELESAI, self::DIBATALKAN],
        self::DIPROSES => [self::DIKIRIM, self::SELESAI, self::DIBATALKAN],
        self::DIKIRIM => [self::SELESAI, self::DIKEMBALIKAN],
        self::SELESAI => [self::DIKEMBALIKAN],
        self::DIBATALKAN => [],
        self::KEDALUWARSA => [],
        self::DIKEMBALIKAN => [],
    ];

    /** Badge colors per status. */
    public const WARNA = [
        self::MENUNGGU_BAYAR => 'warning', self::DIBAYAR => 'info', self::DIPROSES => 'primary', self::DIKIRIM => 'primary',
        self::SELESAI => 'success', self::DIBATALKAN => 'gray', self::KEDALUWARSA => 'gray', self::DIKEMBALIKAN => 'danger',
    ];

    public const TRANSFER = 'transfer';

    public const COD = 'cod';

    /** Cashier sale paid with several methods. */
    public const CAMPURAN = 'campuran';

    public const KASIR = 'kasir';

    /** Paid online through module-payment (Midtrans). */
    public const ONLINE = 'online';

    protected $table = 'shop_orders';

    protected $guarded = ['id'];

    protected $hidden = ['token'];

    protected function casts(): array
    {
        return [
            'alamat' => 'array',
            'pajak_tarif' => 'float',
            'pajak_termasuk' => 'boolean',
            'batas_bayar_at' => 'datetime',
            'dibayar_at' => 'datetime',
            'dikirim_at' => 'datetime',
            'selesai_at' => 'datetime',
            'dibatalkan_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    /** @return HasMany<OrderHistory, $this> */
    public function histories(): HasMany
    {
        return $this->hasMany(OrderHistory::class)->orderBy('id');
    }

    /** @return HasMany<PaymentProof, $this> */
    public function proofs(): HasMany
    {
        return $this->hasMany(PaymentProof::class)->latest('id');
    }

    /** @return BelongsTo<User, $this> cashier of a POS sale */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<PosPayment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(PosPayment::class);
    }

    /** @return HasMany<OrderReturn, $this> */
    public function returns(): HasMany
    {
        return $this->hasMany(OrderReturn::class);
    }

    public function bisaKe(string $status): bool
    {
        return in_array($status, self::ALUR[$this->status] ?? [], true);
    }

    /** Still holding stock (not cancelled, expired or returned). */
    public function aktif(): bool
    {
        return ! in_array($this->status, [self::DIBATALKAN, self::KEDALUWARSA, self::DIKEMBALIKAN], true);
    }

    public function perluKirim(): bool
    {
        return $this->alamat !== null;
    }

    /** Tax line label, e.g. "PPN 11% (termasuk)"; null without tax. */
    public function pajakLabel(): ?string
    {
        if ($this->pajak <= 0 || $this->pajak_tarif === null) {
            return null;
        }

        return __($this->pajak_termasuk ? 'shop::shop.pajak.label_termasuk' : 'shop::shop.pajak.label', ['nama' => Pajak::nama(), 'tarif' => Pajak::format($this->pajak_tarif)]);
    }

    public function sisaBayar(): int
    {
        return max(0, $this->total - $this->dibayar);
    }

    public function statusLabel(): string
    {
        return __('shop::shop.pesanan.status.'.$this->status);
    }

    public function totalLabel(): string
    {
        return Rupiah::format($this->total);
    }

    /** Buyer's page (secret link, works for guests too). */
    public function url(): string
    {
        return Url::to('pesanan.lihat', ['token' => $this->token]);
    }

    public function adminUrl(): string
    {
        return route('dk.shop.admin.pesanan.show', $this->id);
    }

    /** The secret link never goes to the audit log. */
    protected function auditOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logExcept(['token', 'created_at', 'updated_at'])->logOnlyDirty()->dontLogEmptyChanges();
    }
}
