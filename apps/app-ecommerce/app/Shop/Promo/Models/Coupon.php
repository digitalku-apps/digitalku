<?php

declare(strict_types=1);

namespace App\Shop\Promo\Models;

use App\Shop\Support\BlocksDeletion;
use App\Shop\Support\Rupiah;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Coupon (spec 30 §10): percent, fixed amount or free shipping, with a
 * minimum spend, product/category scope, usage limits and a period.
 *
 * @property int $id
 * @property string $kode
 * @property string|null $deskripsi
 * @property string $jenis
 * @property int $nilai
 * @property int|null $maks_potongan
 * @property int $min_belanja
 * @property list<int>|null $produk
 * @property list<int>|null $kategori
 * @property list<int>|null $kecuali_produk
 * @property list<int>|null $kecuali_kategori
 * @property int|null $batas_total
 * @property int|null $batas_per_pelanggan
 * @property Carbon|null $mulai_at
 * @property Carbon|null $selesai_at
 * @property bool $aktif
 */
class Coupon extends Model implements BlocksDeletion
{
    use Auditable;

    public const PERSEN = 'persen';

    public const NOMINAL = 'nominal';

    public const ONGKIR = 'ongkir';

    public const JENIS = [self::PERSEN, self::NOMINAL, self::ONGKIR];

    protected $table = 'shop_coupons';

    protected $guarded = ['id'];

    protected $attributes = ['aktif' => true, 'min_belanja' => 0, 'nilai' => 0];

    protected function casts(): array
    {
        return [
            'produk' => 'array',
            'kategori' => 'array',
            'kecuali_produk' => 'array',
            'kecuali_kategori' => 'array',
            'mulai_at' => 'datetime',
            'selesai_at' => 'datetime',
            'aktif' => 'boolean',
        ];
    }

    /** @return Attribute<string, string> */
    protected function kode(): Attribute
    {
        return Attribute::make(set: fn (string $v) => self::normal($v));
    }

    public static function normal(string $kode): string
    {
        return Str::upper(trim($kode));
    }

    /** @return HasMany<CouponUsage, $this> */
    public function usages(): HasMany
    {
        return $this->hasMany(CouponUsage::class);
    }

    public function deletionBlocker(): ?string
    {
        return $this->usages()->exists() ? __('shop::shop.kupon.blocked_dipakai') : null;
    }

    /** "10% (maks. Rp 50.000)", "Rp 25.000", "Gratis ongkir". */
    public function nilaiLabel(): string
    {
        $maks = $this->maks_potongan !== null && $this->maks_potongan > 0 ? ' '.__('shop::shop.kupon.maks', ['nilai' => Rupiah::format($this->maks_potongan)]) : '';

        return match ($this->jenis) {
            self::PERSEN => $this->nilai.'%'.$maks,
            self::NOMINAL => Rupiah::format($this->nilai),
            default => __('shop::shop.kupon.jenis_ongkir').$maks,
        };
    }
}
