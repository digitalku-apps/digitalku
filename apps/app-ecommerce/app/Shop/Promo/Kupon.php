<?php

declare(strict_types=1);

namespace App\Shop\Promo;

use App\Shop\Katalog\Models\Category;
use App\Shop\Keranjang\Baris;
use App\Shop\Keranjang\Keranjang;
use App\Shop\Pelanggan\Models\Customer;
use App\Shop\Pesanan\Models\Order;
use App\Shop\Pesanan\PesananException;
use App\Shop\Promo\Models\Coupon;
use App\Shop\Promo\Models\CouponUsage;
use App\Shop\Support\Rupiah;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Coupon rules (spec 30 §10). One coupon per order; checked again when the
 * order is placed, with the coupon row locked so limits hold under load.
 */
class Kupon
{
    /**
     * The usable coupon for a code, or an exception with the reason.
     *
     * @param  Collection<int, Baris>  $baris
     *
     * @throws PesananException
     */
    public function periksa(string $kode, Collection $baris, ?Customer $customer, ?string $email, bool $kunci = false): Coupon
    {
        $q = Coupon::query()->where('kode', Coupon::normal($kode));
        $c = ($kunci ? $q->lockForUpdate() : $q)->first();
        if ($c === null || ! $c->aktif) {
            throw new PesananException(__('shop::shop.kupon.err.tidak_ada'));
        }
        if ($c->mulai_at !== null && $c->mulai_at->isFuture()) {
            throw new PesananException(__('shop::shop.kupon.err.belum_mulai'));
        }
        if ($c->selesai_at !== null && $c->selesai_at->isPast()) {
            throw new PesananException(__('shop::shop.kupon.err.berakhir'));
        }
        if ($c->batas_total !== null && $c->usages()->count() >= $c->batas_total) {
            throw new PesananException(__('shop::shop.kupon.err.habis'));
        }
        if ($c->batas_per_pelanggan !== null && $this->pemakaian($c, $customer, $email) >= $c->batas_per_pelanggan) {
            throw new PesananException(__('shop::shop.kupon.err.sudah_dipakai'));
        }
        $dasar = $this->dasar($c, $baris);
        if ($dasar <= 0) {
            throw new PesananException(__('shop::shop.kupon.err.tidak_berlaku'));
        }
        if ($dasar < $c->min_belanja) {
            throw new PesananException(__('shop::shop.kupon.err.min_belanja', ['nilai' => Rupiah::format($c->min_belanja)]));
        }
        if ($c->jenis === Coupon::ONGKIR && ! Keranjang::perluKirim($baris)) {
            throw new PesananException(__('shop::shop.kupon.err.tanpa_kirim'));
        }

        return $c;
    }

    /**
     * Discount as [on goods, on shipping].
     *
     * @param  Collection<int, Baris>  $baris
     * @return array{0: int, 1: int}
     */
    public function potongan(Coupon $c, Collection $baris, int $ongkir): array
    {
        $dasar = $this->dasar($c, $baris);
        $maks = $c->maks_potongan !== null && $c->maks_potongan > 0 ? $c->maks_potongan : PHP_INT_MAX;

        return match ($c->jenis) {
            Coupon::PERSEN => [min((int) floor($dasar * min(100, $c->nilai) / 100), $maks), 0],
            Coupon::NOMINAL => [min($c->nilai, $dasar), 0],
            default => [0, min($ongkir, $maks)],
        };
    }

    public function catat(Coupon $c, Order $o, int $potongan, ?Customer $customer): void
    {
        CouponUsage::query()->create([
            'coupon_id' => $c->id, 'order_id' => $o->id, 'customer_id' => $customer?->id,
            'email' => $o->email !== null ? Str::lower($o->email) : null, 'potongan' => $potongan,
        ]);
    }

    /** A cancelled or expired order gives its use back. */
    public function lepas(Order $o): void
    {
        CouponUsage::query()->where('order_id', $o->id)->delete();
    }

    private function pemakaian(Coupon $c, ?Customer $customer, ?string $email): int
    {
        $email = $email !== null && $email !== '' ? Str::lower($email) : null;
        if ($customer === null && $email === null) {
            return 0;
        }

        return $c->usages()->where(function ($q) use ($customer, $email) {
            if ($customer !== null) {
                $q->orWhere('customer_id', $customer->id);
            }
            if ($email !== null) {
                $q->orWhere('email', $email);
            }
        })->count();
    }

    /**
     * Subtotal of the cart lines the coupon applies to.
     *
     * @param  Collection<int, Baris>  $baris
     */
    private function dasar(Coupon $c, Collection $baris): int
    {
        $produk = array_map('intval', $c->produk ?? []);
        $kategori = $this->denganTurunan($c->kategori ?? []);
        $kecualiProduk = array_map('intval', $c->kecuali_produk ?? []);
        $kecualiKategori = $this->denganTurunan($c->kecuali_kategori ?? []);
        $perluKategori = $kategori !== [] || $kecualiKategori !== [];

        return (int) $baris->sum(function (Baris $b) use ($produk, $kategori, $kecualiProduk, $kecualiKategori, $perluKategori) {
            $pid = $b->variant->product_id;
            $kats = $perluKategori ? $b->variant->product->categories()->pluck('shop_categories.id')->map(fn ($v) => (int) $v)->all() : [];
            $masuk = ($produk === [] && $kategori === []) || in_array($pid, $produk, true) || array_intersect($kats, $kategori) !== [];
            $keluar = in_array($pid, $kecualiProduk, true) || array_intersect($kats, $kecualiKategori) !== [];

            return $masuk && ! $keluar ? $b->subtotal() : 0;
        });
    }

    /**
     * Category ids with all their sub-categories.
     *
     * @param  array<int|string>  $ids
     * @return list<int>
     */
    private function denganTurunan(array $ids): array
    {
        $hasil = array_values(array_unique(array_map('intval', $ids)));
        if ($hasil === []) {
            return [];
        }
        $semua = Category::query()->get(['id', 'parent_id']);
        do {
            $baru = $semua->whereIn('parent_id', $hasil)->pluck('id')->map(fn ($v) => (int) $v)->diff($hasil)->values()->all();
            $hasil = [...$hasil, ...$baru];
        } while ($baru !== []);

        return $hasil;
    }
}
