<?php

declare(strict_types=1);

namespace App\Shop\Keranjang;

use App\Shop\Katalog\Models\Variant;
use App\Shop\Pelanggan\Http\Pelanggan;
use App\Shop\Pelanggan\Models\Customer;
use App\Shop\Support\Rupiah;
use Illuminate\Support\Collection;

/**
 * Shopping cart (spec 30 §7): in the session for guests, in the database for
 * signed-in customers; merged when a guest signs in. Prices are never stored
 * here — they are read from the catalog every time.
 */
class Keranjang
{
    public const SESSION = 'shop.keranjang';

    public const MAX_QTY = 999;

    public const MAX_BARIS = 50;

    /** @return array<int, int> variant id => qty */
    public function items(): array
    {
        $c = Pelanggan::current();
        if ($c !== null) {
            return CartItem::query()->where('customer_id', $c->id)->orderBy('id')->pluck('qty', 'variant_id')
                ->map(fn ($q) => (int) $q)->all();
        }

        /** @var array<int, int> $items */
        $items = (array) session(self::SESSION, []);

        return $items;
    }

    public function jumlah(): int
    {
        return array_sum($this->items());
    }

    public function tambah(int $variantId, int $qty): void
    {
        $items = $this->items();
        $this->atur($variantId, ($items[$variantId] ?? 0) + $qty);
    }

    /** Set the quantity of a line (0 removes it). */
    public function atur(int $variantId, int $qty): void
    {
        $qty = max(0, min(self::MAX_QTY, $qty));
        $c = Pelanggan::current();
        $items = $this->items();
        if ($qty > 0 && ! isset($items[$variantId]) && count($items) >= self::MAX_BARIS) {
            return;
        }

        if ($c !== null) {
            $qty === 0
                ? CartItem::query()->where('customer_id', $c->id)->where('variant_id', $variantId)->delete()
                : CartItem::query()->updateOrCreate(['customer_id' => $c->id, 'variant_id' => $variantId], ['qty' => $qty]);

            return;
        }

        if ($qty === 0) {
            unset($items[$variantId]);
        } else {
            $items[$variantId] = $qty;
        }
        session()->put(self::SESSION, $items);
    }

    public function kosongkan(): void
    {
        $c = Pelanggan::current();
        $c !== null ? CartItem::query()->where('customer_id', $c->id)->delete() : session()->forget(self::SESSION);
    }

    /** Move the guest (session) cart into the customer's cart after sign-in. */
    public function gabung(Customer $customer): void
    {
        /** @var array<int, int> $guest */
        $guest = (array) session()->pull(self::SESSION, []);
        foreach ($guest as $variantId => $qty) {
            $row = CartItem::query()->firstOrNew(['customer_id' => $customer->id, 'variant_id' => (int) $variantId]);
            $row->qty = min(self::MAX_QTY, max((int) $row->qty, (int) $qty));
            if (Variant::query()->whereKey((int) $variantId)->exists()) {
                $row->save();
            }
        }
    }

    /**
     * Lines with current catalog data. A line is "ok" when the product is
     * published, the variant active and enough stock is available.
     *
     * @return Collection<int, Baris>
     */
    public function baris(): Collection
    {
        $items = $this->items();
        if ($items === []) {
            return collect();
        }
        $variants = Variant::query()->with(['product' => fn ($q) => $q->withTrashed(), 'values'])->whereKey(array_keys($items))->get()->keyBy('id');

        return collect($items)
            ->map(fn (int $qty, int $id) => ($v = $variants->get($id)) instanceof Variant ? new Baris($v, $qty) : null)
            ->filter()->values();
    }

    /** @param  Collection<int, Baris>  $baris */
    public static function subtotal(Collection $baris): int
    {
        return (int) $baris->sum(fn (Baris $b) => $b->subtotal());
    }

    /** @param  Collection<int, Baris>  $baris */
    public static function perluKirim(Collection $baris): bool
    {
        return $baris->contains(fn (Baris $b) => ! $b->variant->product->isDigital());
    }

    /** @param  Collection<int, Baris>  $baris */
    public static function berat(Collection $baris): int
    {
        return (int) $baris->sum(fn (Baris $b) => $b->variant->product->isDigital() ? 0 : $b->variant->berat * $b->qty);
    }

    public static function rupiah(int $n): string
    {
        return Rupiah::format($n);
    }
}
