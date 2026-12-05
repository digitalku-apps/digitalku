<?php

declare(strict_types=1);

namespace App\Shop\Pesanan;

use App\Models\User;
use App\Shop\Katalog\Models\Variant;
use App\Shop\Keranjang\Baris;
use App\Shop\Keranjang\Keranjang;
use App\Shop\Pelanggan\Models\Customer;
use App\Shop\Pesanan\Models\Order;
use App\Shop\Pesanan\Models\OrderItem;
use App\Shop\Pesanan\Notifications\PembayaranOnline;
use App\Shop\Pesanan\Notifications\PesananBaru;
use App\Shop\Pesanan\Notifications\StatusPesanan;
use App\Shop\Pesanan\Pembayaran\BayarOnline;
use App\Shop\Pesanan\Pengiriman\Opsi;
use App\Shop\Pesanan\Pengiriman\PenyediaOngkir;
use App\Shop\Promo\Kupon;
use App\Shop\Promo\Models\Coupon;
use App\Shop\Stok\Models\StockMovement;
use App\Shop\Stok\Stok;
use App\Shop\Stok\StokException;
use App\Shop\Support\Kabar;
use App\Shop\Support\Rupiah;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Order lifecycle (spec 30 §7): create from the cart with prices recomputed on
 * the server, move through the allowed statuses, keep stock in step, record
 * history and tell the buyer.
 */
class Pesanan
{
    public function __construct(private readonly Stok $stok, private readonly PenyediaOngkir $ongkir, private readonly Kupon $kupon) {}

    /** @return list<string> */
    public static function metodeBayar(): array
    {
        $m = [];
        if (self::rekening() !== []) {
            $m[] = Order::TRANSFER;
        }
        if ((bool) setting('toko.pembayaran.cod', false)) {
            $m[] = Order::COD;
        }
        if ((bool) setting('toko.pembayaran.online', true) && BayarOnline::tersedia()) {
            $m[] = Order::ONLINE;
        }

        return $m;
    }

    /** @return list<string> bank accounts, one per line in settings */
    public static function rekening(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) setting('toko.pembayaran.rekening', '')) ?: [])));
    }

    /**
     * Shipping options for the cart.
     *
     * @param  Collection<int, Baris>  $baris
     * @param  array<string, string|null>|null  $alamat
     * @return list<Opsi>
     */
    public function opsiKirim(Collection $baris, ?array $alamat): array
    {
        return Keranjang::perluKirim($baris) ? $this->ongkir->opsi($alamat, Keranjang::berat($baris), Keranjang::subtotal($baris)) : [];
    }

    public function ongkirPerluAlamat(): bool
    {
        return $this->ongkir->perluAlamatDulu();
    }

    /**
     * Place an order. $data: nama, email, telepon, alamat (array|null), pengiriman (code|null), metode_bayar, catatan, kupon (code|null).
     *
     * @param  Collection<int, Baris>  $baris
     * @param  array<string, mixed>  $data
     *
     * @throws PesananException
     */
    public function buat(Collection $baris, array $data, ?Customer $customer): Order
    {
        if ($baris->isEmpty()) {
            throw new PesananException(__('shop::shop.keranjang.kosong'));
        }
        if (($masalah = $baris->map(fn (Baris $b) => $b->masalah())->filter()->first()) !== null) {
            throw new PesananException($masalah);
        }
        $metode = (string) $data['metode_bayar'];
        if (! in_array($metode, self::metodeBayar(), true)) {
            throw new PesananException(__('shop::shop.checkout.err.metode'));
        }

        $perluKirim = Keranjang::perluKirim($baris);
        $alamat = $perluKirim ? ($data['alamat'] ?? null) : null;
        $opsi = null;
        if ($perluKirim) {
            $opsi = collect($this->opsiKirim($baris, $alamat))->first(fn (Opsi $o) => $o->kode === ($data['pengiriman'] ?? null));
            if ($opsi === null) {
                throw new PesananException(__('shop::shop.checkout.err.pengiriman'));
            }
            if (! $opsi->perluAlamat) {
                $alamat = null; // pickup at the store
            } elseif (! is_array($alamat)) {
                throw new PesananException(__('shop::shop.checkout.err.alamat'));
            }
        }

        $order = DB::transaction(function () use ($baris, $data, $customer, $metode, $alamat, $opsi) {
            $subtotal = Keranjang::subtotal($baris);
            $ongkir = $opsi instanceof Opsi ? $opsi->biaya : 0;
            $cod = $metode === Order::COD;
            $email = isset($data['email']) ? Str::lower((string) $data['email']) : null;

            $kupon = null;
            $potongan = [0, 0];
            if (($kode = trim((string) ($data['kupon'] ?? ''))) !== '') {
                $kupon = $this->kupon->periksa($kode, $baris, $customer, $email, kunci: true);
                $potongan = $this->kupon->potongan($kupon, $baris, $ongkir);
                if ($kupon->jenis === Coupon::ONGKIR && $potongan[1] <= 0) {
                    throw new PesananException(__('shop::shop.kupon.err.tanpa_ongkir'));
                }
            }
            $r = Rincian::hitung($subtotal, $ongkir, $potongan[0], $potongan[1]);

            $order = Order::query()->create([
                'nomor' => $this->nomorBaru(),
                'token' => Str::random(48),
                'customer_id' => $customer?->id,
                'kanal' => 'online',
                // COD is paid on delivery: the order goes straight to processing.
                'status' => $cod ? Order::DIPROSES : Order::MENUNGGU_BAYAR,
                'nama' => (string) $data['nama'],
                'email' => $email,
                'telepon' => $data['telepon'] ?? null,
                'alamat' => $alamat,
                'pengiriman_kode' => $opsi?->kode,
                'pengiriman_label' => $opsi?->label,
                'kurir' => $opsi?->kurir,
                'layanan' => $opsi?->layanan,
                'berat' => Keranjang::berat($baris),
                'subtotal' => $r->subtotal,
                'ongkir' => $r->ongkir,
                'diskon' => $r->diskon,
                'pajak' => $r->pajak,
                'pajak_tarif' => $r->pajakTarif,
                'pajak_termasuk' => $r->pajakTermasuk,
                'total' => $r->total,
                'kupon_kode' => $kupon?->kode,
                'metode_bayar' => $metode,
                'catatan' => $data['catatan'] ?? null,
                'batas_bayar_at' => $cod ? null : now()->addHours(max(1, (int) setting('toko.pesanan.batas_bayar_jam', 24))),
            ]);

            foreach ($baris as $b) {
                $v = $b->variant;
                $order->items()->create([
                    'variant_id' => $v->id,
                    'product_id' => $v->product_id,
                    'nama' => $v->product->nama(),
                    'varian' => $v->label() !== '' ? $v->label() : null,
                    'sku' => $v->sku,
                    'harga' => $v->harga,
                    'qty' => $b->qty,
                    'subtotal' => $b->subtotal(),
                    'berat' => $v->berat,
                    'digital' => $v->product->isDigital(),
                ]);
                try {
                    $this->stok->ubah($v, -$b->qty, StockMovement::PENJUALAN, $order->nomor, $order);
                } catch (StokException $e) {
                    throw new PesananException($e->getMessage(), 0, $e);
                }
            }

            if ($kupon !== null) {
                $this->kupon->catat($kupon, $order, $r->diskon, $customer);
            }
            $this->catat($order, null, $order->status, null, 'pelanggan');

            return $order;
        });

        DB::afterCommit(function () use ($order) {
            $this->kabariPembeli($order);
            $this->kabariAdmin(new PesananBaru($order->id, $order->nomor, $order->nama, $order->totalLabel()));
        });

        return $order;
    }

    /**
     * Move an order to another status. Stock comes back when an order is
     * cancelled, expires or is returned.
     *
     * @throws PesananException
     */
    public function ubahStatus(Order $order, string $ke, ?string $catatan = null, string $oleh = 'admin', ?User $user = null): Order
    {
        DB::transaction(function () use ($order, $ke, $catatan, $oleh, $user) {
            /** @var Order $locked */
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            if (! $locked->bisaKe($ke)) {
                throw new PesananException(__('shop::shop.pesanan.err.alur', [
                    'dari' => __('shop::shop.pesanan.status.'.$locked->status), 'ke' => __('shop::shop.pesanan.status.'.$ke),
                ]));
            }
            if ($ke === Order::SELESAI && $locked->status !== Order::DIKIRIM && $locked->perluKirim()) {
                throw new PesananException(__('shop::shop.pesanan.err.belum_dikirim'));
            }
            $dari = $locked->status;
            $now = now();
            $locked->status = $ke;
            match ($ke) {
                Order::DIBAYAR => $locked->forceFill(['dibayar' => $locked->total, 'dibayar_at' => $now]),
                Order::DIKIRIM => $locked->forceFill(['dikirim_at' => $now]),
                Order::SELESAI => $locked->forceFill(['selesai_at' => $now] + ($locked->metode_bayar === Order::COD && $locked->dibayar < $locked->total ? ['dibayar' => $locked->total, 'dibayar_at' => $now] : [])),
                Order::DIBATALKAN, Order::KEDALUWARSA => $locked->forceFill(['dibatalkan_at' => $now]),
                default => null,
            };
            $locked->save();

            if (in_array($ke, [Order::DIBATALKAN, Order::KEDALUWARSA, Order::DIKEMBALIKAN], true)) {
                $this->kembalikanStok($locked, $ke === Order::DIKEMBALIKAN ? StockMovement::RETUR : StockMovement::BATAL, $user);
            }
            if (in_array($ke, [Order::DIBATALKAN, Order::KEDALUWARSA], true)) {
                $this->kupon->lepas($locked); // the coupon can be used again
            }
            $this->catat($locked, $dari, $ke, $catatan, $oleh, $user);
            $order->setRawAttributes($locked->getAttributes(), true);
        });

        // Paid orders with only digital items need no shipping.
        if ($ke === Order::DIBAYAR && ! $order->perluKirim() && $order->items()->where('digital', false)->doesntExist()) {
            return $this->ubahStatus($order, Order::SELESAI, null, 'sistem');
        }

        DB::afterCommit(fn () => $this->kabariPembeli($order, $catatan));

        return $order;
    }

    /**
     * Money received online (module-payment). Normally the order becomes paid;
     * money arriving for an order that is already paid, expired or cancelled is
     * recorded and staff are told, so they can refund or reopen it by hand.
     */
    public function bayarOnline(Order $order, int $jumlah, string $ref): void
    {
        $terlambat = false;
        DB::transaction(function () use ($order, $jumlah, $ref, &$terlambat) {
            /** @var Order $locked */
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($locked->status === Order::MENUNGGU_BAYAR && $jumlah >= $locked->sisaBayar()) {
                $order->setRawAttributes($locked->getAttributes(), true);

                return;
            }
            $terlambat = true;
            $locked->forceFill(['dibayar' => $locked->dibayar + $jumlah])->save();
            $this->catat($locked, $locked->status, $locked->status, __('shop::shop.pesanan.online_terlambat', ['jumlah' => Rupiah::format($jumlah), 'ref' => $ref]), 'sistem');
            $order->setRawAttributes($locked->getAttributes(), true);
        });

        if (! $terlambat) {
            $this->ubahStatus($order, Order::DIBAYAR, __('shop::shop.pesanan.online_dibayar', ['ref' => $ref]), 'sistem');
        }
        DB::afterCommit(fn () => $this->kabariAdmin(new PembayaranOnline($order->id, $order->nomor, Rupiah::format($jumlah), $terlambat)));
    }

    /** Unpaid orders past their payment deadline expire (scheduled). */
    public function kedaluwarsakan(): int
    {
        $n = 0;
        Order::query()->where('status', Order::MENUNGGU_BAYAR)->where('batas_bayar_at', '<', now())
            ->whereDoesntHave('proofs', fn ($q) => $q->where('status', 'menunggu')) // a receipt is waiting for review
            ->orderBy('id')->each(function (Order $o) use (&$n) {
                if ($this->masihDibayarOnline($o)) {
                    return; // the gateway may still confirm; payment:check-pending settles it
                }
                try {
                    $this->ubahStatus($o, Order::KEDALUWARSA, null, 'sistem');
                    $n++;
                } catch (PesananException) {
                    // changed meanwhile
                }
            });

        return $n;
    }

    /** An online payment is still open (or just closed: the gateway may confirm a little late). */
    private function masihDibayarOnline(Order $o): bool
    {
        if ($o->metode_bayar !== Order::ONLINE) {
            return false;
        }
        $trx = BayarOnline::transaksi($o);

        return $trx !== null && $trx->isPending() && $trx->expires_at !== null && $trx->expires_at->gt(now()->subMinutes(15));
    }

    /** Next order number from the format in settings, e.g. INV/20261205/0001 (or $format, e.g. the cashier's). */
    public function nomorBaru(?string $format = null): string
    {
        $format ??= (string) setting('toko.pesanan.format_nomor', 'INV/{Ymd}/{urut}');
        $prefix = (string) preg_replace_callback('/\{([A-Za-z]+)\}/', fn ($m) => $m[1] === 'urut' ? '{urut}' : now()->format($m[1]), $format);
        [$depan, $belakang] = array_pad(explode('{urut}', $prefix, 2), 2, '');

        $last = Order::query()->lockForUpdate()->where('nomor', 'like', addcslashes($depan, '%_').'%')
            ->orderByDesc('id')->limit(50)->pluck('nomor')
            ->map(fn (string $n) => (int) substr($n, strlen($depan), strlen($n) - strlen($depan) - strlen($belakang)))->max() ?? 0;

        return $depan.str_pad((string) ($last + 1), 4, '0', STR_PAD_LEFT).$belakang;
    }

    /** Guest orders with the customer's (verified) email become theirs. */
    public static function tautkan(Customer $customer): int
    {
        return Order::query()->whereNull('customer_id')->where('email', Str::lower($customer->email))->update(['customer_id' => $customer->id]);
    }

    private function kembalikanStok(Order $order, string $jenis, ?User $user): void
    {
        foreach ($order->items()->get() as $item) {
            /** @var OrderItem $item */
            $variant = $item->variant_id !== null ? Variant::query()->find($item->variant_id) : null;
            $qty = $item->qty - $item->qty_retur; // items already returned at the cashier are back in stock
            if ($variant !== null && $qty > 0) {
                $this->stok->ubah($variant, $qty, $jenis, $order->nomor, $order, $user);
            }
        }
    }

    /** Add a history line (no status change logic). */
    public function catat(Order $order, ?string $dari, string $ke, ?string $catatan, string $oleh, ?User $user = null): void
    {
        $order->histories()->create([
            'dari' => $dari,
            'ke' => $ke,
            'catatan' => $catatan !== null ? mb_substr($catatan, 0, 500) : null,
            'oleh' => $oleh,
            'user_id' => $user?->id,
        ]);
    }

    /** Email to the buyer; a failing mail server never breaks the order. */
    public function kabariPembeli(Order $order, ?string $catatan = null): void
    {
        if ($order->email === null || $order->kanal !== 'online' || ! Kabar::aktif()) {
            return;
        }
        rescue(fn () => Notification::route('mail', $order->email)->notify(new StatusPesanan($order->id, $catatan)));
    }

    /** In-app/email notice to staff who handle orders. */
    public function kabariAdmin(object $notification): void
    {
        if (! Kabar::aktif()) {
            return;
        }
        $users = User::query()->whereHas('roles')->get()->filter(fn (User $u) => $u->can('shop.pesanan.update'));
        if ($users->isNotEmpty()) {
            rescue(fn () => Notification::send($users, $notification));
        }
    }
}
