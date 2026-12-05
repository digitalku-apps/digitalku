<?php

declare(strict_types=1);

namespace App\Shop\Unduhan;

use App\Shop\Katalog\Models\Product;
use App\Shop\Laporan\Laporan;
use App\Shop\Pelanggan\Models\Customer;
use App\Shop\Pesanan\Models\Order;
use App\Shop\Pesanan\Models\OrderItem;
use App\Shop\Support\Url;
use App\Shop\Unduhan\Models\Download;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Digital downloads (spec 30 §4, §6). A paid order gets one download right per digital item:
 * a secret link, a counter, the product's download limit and an expiry counted from payment.
 * Rights are created on first need (order page, account page), so every way an order can become
 * paid (transfer, online, COD, cashier) is covered. Cancelled or returned orders lose access.
 */
final class Unduhan
{
    /** Order statuses that grant access. */
    public const array BERHAK = Laporan::TERJUAL;

    /**
     * Download rights of the order's digital items, created when the order is paid.
     *
     * @return Collection<int, Download>
     */
    public function siapkan(Order $order): Collection
    {
        $items = $order->items()->where('digital', true)->with('product')->get();
        if ($items->isEmpty()) {
            return collect();
        }
        if (in_array($order->status, self::BERHAK, true)) {
            $mulai = $order->dibayar_at ?? $order->selesai_at ?? $order->created_at;
            foreach ($items as $item) {
                /** @var OrderItem $item */
                $p = $item->product;
                Download::query()->createOrFirst(['order_item_id' => $item->id], [
                    'order_id' => $order->id,
                    'customer_id' => $order->customer_id,
                    'token' => Str::random(64),
                    'batas' => $p?->batas_unduh !== null ? (int) $p->batas_unduh * $item->qty : null,
                    'kedaluwarsa_at' => $p?->masa_unduh_hari !== null ? $mulai->copy()->addDays((int) $p->masa_unduh_hari) : null,
                ]);
            }
        }

        return Download::query()->where('order_id', $order->id)->with(['item.product', 'order'])->orderBy('order_item_id')->get();
    }

    /**
     * Download rights of all the customer's orders, newest first.
     *
     * @return Collection<int, Download>
     */
    public function milik(Customer $customer): Collection
    {
        foreach (Order::query()->where('customer_id', $customer->id)->whereIn('status', self::BERHAK)->whereHas('items', fn ($q) => $q->where('digital', true))->get() as $order) {
            $this->siapkan($order);
        }

        return Download::query()->whereHas('order', fn ($q) => $q->where('customer_id', $customer->id))
            ->with(['item.product', 'order'])->latest('id')->get();
    }

    public function status(Download $d): string
    {
        $p = $d->item->product;
        if (! in_array($d->order->status, self::BERHAK, true) || ! $p instanceof Product || (blank($p->file_digital) && blank($p->url_digital))) {
            return Download::DICABUT;
        }
        if ($d->kedaluwarsa_at !== null && $d->kedaluwarsa_at->isPast()) {
            return Download::KEDALUWARSA;
        }

        return $d->sisa() === 0 ? Download::HABIS : Download::TERSEDIA;
    }

    /**
     * View data for one download right.
     *
     * @return array{nama: string, varian: string|null, nomor: string, pesanan_url: string|null, url: string|null, status: string, status_label: string, sisa: int|null, jumlah: int, kedaluwarsa: string|null}
     */
    public function data(Download $d): array
    {
        $status = $this->status($d);
        $tz = (string) setting('general.regional.timezone', config('app.timezone'));

        return [
            'nama' => $d->item->nama,
            'varian' => $d->item->varian,
            'nomor' => $d->order->nomor,
            'pesanan_url' => $d->order->kanal !== Order::KASIR ? $d->order->url() : null,
            'url' => $status === Download::TERSEDIA ? Url::to('unduh', ['token' => $d->token]) : null,
            'status' => $status,
            'status_label' => __('shop::shop.unduhan.status.'.$status),
            'sisa' => $d->sisa(),
            'jumlah' => $d->jumlah,
            'kedaluwarsa' => $d->kedaluwarsa_at?->copy()->timezone($tz)->translatedFormat('j F Y H:i'),
        ];
    }

    /**
     * Count one download and return the right (locked while counting).
     *
     * @throws HttpException when the link is unknown, revoked, expired or used up
     */
    public function pakai(string $token): Download
    {
        return DB::transaction(function () use ($token) {
            $d = Download::query()->where('token', $token)->lockForUpdate()->first();
            abort_if($d === null, 404);
            $status = $this->status($d);
            abort_if($status === Download::DICABUT, 403, __('shop::shop.unduhan.err.dicabut'));
            abort_if($status !== Download::TERSEDIA, 410, __('shop::shop.unduhan.err.'.$status));
            $d->forceFill(['jumlah' => $d->jumlah + 1, 'terakhir_at' => now()])->save();

            return $d;
        });
    }
}
