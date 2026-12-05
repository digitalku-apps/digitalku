<?php

declare(strict_types=1);

namespace App\Shop\Kasir;

use App\Models\User;
use App\Shop\Kasir\Models\CashMove;
use App\Shop\Kasir\Models\OrderReturn;
use App\Shop\Kasir\Models\PosPayment;
use App\Shop\Kasir\Models\Shift;
use App\Shop\Katalog\Models\Variant;
use App\Shop\Pelanggan\Models\Customer;
use App\Shop\Pesanan\Models\Order;
use App\Shop\Pesanan\Models\OrderItem;
use App\Shop\Pesanan\Pesanan;
use App\Shop\Pesanan\PesananException;
use App\Shop\Pesanan\Rincian;
use App\Shop\Stok\Models\StockMovement;
use App\Shop\Stok\Stok;
use App\Shop\Stok\StokException;
use App\Shop\Support\Rupiah;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Cashier (spec 30 §11): shifts with a cash count, sales recorded as orders on
 * channel "kasir" (status selesai straight away), mixed payments with change,
 * discounts within the role's limit, returns that put stock back and pay out.
 */
class Kasir
{
    public function __construct(private readonly Stok $stok, private readonly Pesanan $pesanan) {}

    public function shiftAktif(User $user): ?Shift
    {
        return Shift::query()->where('user_id', $user->id)->whereNull('ditutup_at')->latest('id')->first();
    }

    /** @throws PesananException */
    public function bukaShift(User $user, int $kasAwal): Shift
    {
        return DB::transaction(function () use ($user, $kasAwal) {
            User::query()->whereKey($user->id)->lockForUpdate()->first();
            if ($this->shiftAktif($user) !== null) {
                throw new PesananException(__('shop::shop.kasir.err.shift_terbuka'));
            }

            return Shift::query()->create(['user_id' => $user->id, 'kas_awal' => max(0, $kasAwal), 'dibuka_at' => now()]);
        });
    }

    /** Cash that should be in the drawer now. */
    public function kasSeharusnya(Shift $shift): int
    {
        $orderIds = $shift->orders()->pluck('id');
        $tunai = (int) PosPayment::query()->whereIn('order_id', $orderIds)->where('metode', PosPayment::TUNAI)->sum('jumlah');
        $kembalian = (int) $shift->orders()->sum('kembalian');
        $gerak = (int) $shift->moves()->get()->sum(fn (CashMove $m) => $m->efek());

        return $shift->kas_awal + $tunai - $kembalian + $gerak;
    }

    /**
     * Summary of a shift for the closing screen and reports.
     *
     * @return array{transaksi: int, penjualan: int, per_metode: array<string, int>, kembalian: int, masuk: int, keluar: int, setor: int, retur: int, kas_seharusnya: int}
     */
    public function ringkasan(Shift $shift): array
    {
        $orders = $shift->orders()->get(['id', 'total', 'kembalian']);
        $perMetode = PosPayment::query()->whereIn('order_id', $orders->pluck('id'))
            ->selectRaw('metode, SUM(jumlah) as total')->groupBy('metode')->pluck('total', 'metode')->map(fn ($v) => (int) $v)->all();
        $moves = $shift->moves()->get();
        $per = fn (string $jenis) => (int) $moves->where('jenis', $jenis)->sum('jumlah');

        return [
            'transaksi' => $orders->count(),
            'penjualan' => (int) $orders->sum('total'),
            'per_metode' => $perMetode,
            'kembalian' => (int) $orders->sum('kembalian'),
            'masuk' => $per(CashMove::MASUK),
            'keluar' => $per(CashMove::KELUAR),
            'setor' => $per(CashMove::SETOR),
            'retur' => $per(CashMove::RETUR),
            'kas_seharusnya' => $this->kasSeharusnya($shift),
        ];
    }

    /** @throws PesananException */
    public function tutupShift(Shift $shift, int $kasDihitung, ?string $catatan): Shift
    {
        return DB::transaction(function () use ($shift, $kasDihitung, $catatan) {
            /** @var Shift $locked */
            $locked = Shift::query()->lockForUpdate()->findOrFail($shift->id);
            if (! $locked->terbuka()) {
                throw new PesananException(__('shop::shop.kasir.err.shift_tertutup'));
            }
            $seharusnya = $this->kasSeharusnya($locked);
            $locked->forceFill([
                'kas_seharusnya' => $seharusnya, 'kas_dihitung' => max(0, $kasDihitung), 'selisih' => max(0, $kasDihitung) - $seharusnya,
                'catatan' => $catatan !== null && trim($catatan) !== '' ? mb_substr($catatan, 0, 500) : null, 'ditutup_at' => now(),
            ])->save();

            return $locked;
        });
    }

    /** @throws PesananException */
    public function gerakKas(Shift $shift, string $jenis, int $jumlah, ?string $catatan, User $user): CashMove
    {
        if (! in_array($jenis, CashMove::MANUAL, true) || $jumlah < 1) {
            throw new PesananException(__('shop::shop.kasir.err.jumlah'));
        }
        if (! $shift->terbuka()) {
            throw new PesananException(__('shop::shop.kasir.err.shift_tertutup'));
        }
        if ($jenis !== CashMove::MASUK && $jumlah > $this->kasSeharusnya($shift)) {
            throw new PesananException(__('shop::shop.kasir.err.kas_kurang'));
        }

        return $shift->moves()->create(['jenis' => $jenis, 'jumlah' => $jumlah, 'catatan' => $catatan, 'user_id' => $user->id]);
    }

    /** Most discount (percent of the subtotal) the user may give; null = no limit. */
    public function batasDiskon(User $user): ?float
    {
        return $user->can('shop.pos.discount') ? null : max(0.0, (float) setting('toko.kasir.batas_diskon', 10));
    }

    /**
     * Record a sale.
     *
     * @param  list<array{variant_id: int, qty: int, diskon?: int}>  $baris
     * @param  list<array{metode: string, jumlah: int, referensi?: string|null}>  $bayar
     *
     * @throws PesananException
     */
    public function jual(Shift $shift, User $user, array $baris, int $diskonTotal, array $bayar, ?Customer $customer = null, ?string $catatan = null): Order
    {
        if ($baris === []) {
            throw new PesananException(__('shop::shop.kasir.err.kosong'));
        }
        if (! $shift->terbuka() || $shift->user_id !== $user->id) {
            throw new PesananException(__('shop::shop.kasir.err.shift_tertutup'));
        }

        return DB::transaction(function () use ($shift, $user, $baris, $diskonTotal, $bayar, $customer, $catatan) {
            $lines = [];
            foreach ($baris as $b) {
                $v = Variant::query()->with('product')->find((int) $b['variant_id']);
                $qty = (int) $b['qty'];
                if ($v === null || ! $v->aktif || $v->product === null || $v->product->trashed() || $qty < 1) {
                    throw new PesananException(__('shop::shop.keranjang.tidak_tersedia'));
                }
                $kotor = $v->harga * $qty;
                $lines[] = [$v, $qty, max(0, min((int) ($b['diskon'] ?? 0), $kotor)), $kotor];
            }
            $subtotal = array_sum(array_column($lines, 3));
            $diskonBaris = array_sum(array_column($lines, 2));
            $diskon = min($subtotal, $diskonBaris + max(0, $diskonTotal));
            $batas = $this->batasDiskon($user);
            if ($batas !== null && $subtotal > 0 && $diskon * 100 > $subtotal * $batas) {
                throw new PesananException(__('shop::shop.kasir.err.diskon', ['batas' => rtrim(rtrim(number_format($batas, 2, ',', '.'), '0'), ',')]));
            }
            $r = Rincian::hitung($subtotal, 0, $diskon);

            [$pembayaran, $kembalian] = $this->bayaran($bayar, $r->total);
            $metode = count(array_unique(array_column($pembayaran, 'metode'))) > 1 ? Order::CAMPURAN : $pembayaran[0]['metode'];
            $now = now();

            $order = Order::query()->create([
                'nomor' => $this->pesanan->nomorBaru((string) setting('toko.kasir.format_nomor', 'POS/{Ymd}/{urut}')),
                'token' => Str::random(48),
                'customer_id' => $customer?->id,
                'shift_id' => $shift->id,
                'user_id' => $user->id,
                'kanal' => Order::KASIR,
                'status' => Order::SELESAI,
                'nama' => $customer !== null ? $customer->nama : __('shop::shop.kasir.pelanggan_umum'),
                'email' => $customer?->email,
                'telepon' => $customer?->telepon,
                'subtotal' => $r->subtotal,
                'ongkir' => 0,
                'diskon' => $r->diskon,
                'pajak' => $r->pajak,
                'pajak_tarif' => $r->pajakTarif,
                'pajak_termasuk' => $r->pajakTermasuk,
                'total' => $r->total,
                'dibayar' => $r->total,
                'kembalian' => $kembalian,
                'metode_bayar' => $metode,
                'catatan' => $catatan !== null && trim($catatan) !== '' ? mb_substr($catatan, 0, 500) : null,
                'dibayar_at' => $now,
                'selesai_at' => $now,
            ]);
            foreach ($lines as [$v, $qty, $d, $kotor]) {
                $order->items()->create([
                    'variant_id' => $v->id, 'product_id' => $v->product_id, 'nama' => $v->product->nama(),
                    'varian' => $v->label() !== '' ? $v->label() : null, 'sku' => $v->sku, 'harga' => $v->harga,
                    'qty' => $qty, 'diskon' => $d, 'subtotal' => $kotor - $d, 'berat' => $v->berat, 'digital' => $v->product->isDigital(),
                ]);
                try {
                    $this->stok->ubah($v, -$qty, StockMovement::PENJUALAN, $order->nomor, $order, $user);
                } catch (StokException $e) {
                    throw new PesananException($v->product->nama().': '.$e->getMessage(), 0, $e);
                }
            }
            foreach ($pembayaran as $p) {
                $order->payments()->create($p + ['created_at' => $now]);
            }
            $this->pesanan->catat($order, null, Order::SELESAI, null, 'kasir', $user);

            return $order;
        });
    }

    /**
     * Return items of a POS sale. $qty: order item id => quantity.
     *
     * @param  array<int|string, int|string>  $qty
     *
     * @throws PesananException
     */
    public function retur(Order $order, array $qty, string $alasan, string $metode, Shift $shift, User $user): OrderReturn
    {
        if (! in_array($metode, PosPayment::METODE, true)) {
            throw new PesananException(__('shop::shop.kasir.err.metode'));
        }
        if (! $shift->terbuka() || $shift->user_id !== $user->id) {
            throw new PesananException(__('shop::shop.kasir.err.shift_tertutup'));
        }
        if (trim($alasan) === '') {
            throw new PesananException(__('shop::shop.kasir.err.alasan'));
        }

        return DB::transaction(function () use ($order, $qty, $alasan, $metode, $shift, $user) {
            /** @var Order $o */
            $o = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($o->kanal !== Order::KASIR || $o->status !== Order::SELESAI) {
                throw new PesananException(__('shop::shop.kasir.err.tidak_bisa_retur'));
            }
            $items = $o->items()->get()->keyBy('id');
            $dasar = (int) $items->sum('subtotal');
            $faktor = $dasar > 0 ? $o->total / $dasar : 0;
            $hasil = [];
            foreach ($qty as $id => $n) {
                $n = (int) $n;
                if ($n <= 0) {
                    continue;
                }
                /** @var OrderItem|null $item */
                $item = $items->get((int) $id);
                if ($item === null || $n > $item->qty - $item->qty_retur) {
                    throw new PesananException(__('shop::shop.kasir.err.qty_retur'));
                }
                $jumlah = (int) round($item->subtotal * $n / $item->qty * $faktor);
                $item->increment('qty_retur', $n);
                $variant = $item->variant_id !== null ? Variant::query()->find($item->variant_id) : null;
                if ($variant !== null) {
                    $this->stok->ubah($variant, $n, StockMovement::RETUR, $o->nomor, $o, $user);
                }
                $hasil[] = ['order_item_id' => $item->id, 'nama' => $item->nama.($item->varian !== null ? ' ('.$item->varian.')' : ''), 'qty' => $n, 'jumlah' => $jumlah];
            }
            if ($hasil === []) {
                throw new PesananException(__('shop::shop.kasir.err.qty_retur'));
            }
            $total = min((int) array_sum(array_column($hasil, 'jumlah')), $o->dibayar);
            if ($metode === PosPayment::TUNAI && $total > $this->kasSeharusnya($shift)) {
                throw new PesananException(__('shop::shop.kasir.err.kas_kurang'));
            }
            $retur = $o->returns()->create([
                'shift_id' => $shift->id, 'user_id' => $user->id, 'nomor' => $this->nomorRetur(), 'total' => $total,
                'metode' => $metode, 'alasan' => mb_substr(trim($alasan), 0, 500), 'items' => $hasil,
            ]);
            if ($metode === PosPayment::TUNAI && $total > 0) {
                $shift->moves()->create(['jenis' => CashMove::RETUR, 'jumlah' => $total, 'catatan' => $retur->nomor, 'user_id' => $user->id]);
            }
            $o->forceFill(['dibayar' => max(0, $o->dibayar - $total)])->save();
            $semua = $o->items()->get()->every(fn (OrderItem $i) => $i->qty_retur >= $i->qty);
            if ($semua) {
                $o->forceFill(['status' => Order::DIKEMBALIKAN])->save();
            }
            $this->pesanan->catat($o, Order::SELESAI, $semua ? Order::DIKEMBALIKAN : Order::SELESAI,
                __('shop::shop.kasir.retur_catatan', ['nomor' => $retur->nomor, 'jumlah' => Rupiah::format($total), 'alasan' => $retur->alasan]), 'kasir', $user);
            $order->setRawAttributes($o->getAttributes(), true);

            return $retur;
        });
    }

    /**
     * Valid payment rows and the change. Non-cash may not exceed the total; change comes from cash only.
     *
     * @param  list<array{metode: string, jumlah: int, referensi?: string|null}>  $bayar
     * @return array{0: list<array{metode: string, jumlah: int, referensi: string|null}>, 1: int}
     *
     * @throws PesananException
     */
    private function bayaran(array $bayar, int $total): array
    {
        $rows = [];
        foreach ($bayar as $b) {
            $jumlah = (int) $b['jumlah'];
            if ($jumlah <= 0) {
                continue;
            }
            if (! in_array($b['metode'], PosPayment::METODE, true)) {
                throw new PesananException(__('shop::shop.kasir.err.metode'));
            }
            $ref = isset($b['referensi']) ? trim((string) $b['referensi']) : '';
            $rows[] = ['metode' => $b['metode'], 'jumlah' => $jumlah, 'referensi' => $ref !== '' ? mb_substr($ref, 0, 100) : null];
        }
        if ($rows === [] && $total === 0) {
            return [[['metode' => PosPayment::TUNAI, 'jumlah' => 0, 'referensi' => null]], 0];
        }
        $dibayar = (int) array_sum(array_column($rows, 'jumlah'));
        $tunai = (int) array_sum(array_column(array_filter($rows, fn ($r) => $r['metode'] === PosPayment::TUNAI), 'jumlah'));
        if ($rows === [] || $dibayar < $total) {
            throw new PesananException(__('shop::shop.kasir.err.kurang_bayar', ['kurang' => Rupiah::format(max(0, $total - $dibayar))]));
        }
        if ($dibayar - $tunai > $total) {
            throw new PesananException(__('shop::shop.kasir.err.non_tunai_lebih'));
        }

        return [$rows, $dibayar - $total];
    }

    private function nomorRetur(): string
    {
        $depan = 'RTR/'.now()->format('Ymd').'/';
        $last = OrderReturn::query()->lockForUpdate()->where('nomor', 'like', $depan.'%')->pluck('nomor')
            ->map(fn (string $n) => (int) substr($n, strlen($depan)))->max() ?? 0;

        return $depan.str_pad((string) ($last + 1), 4, '0', STR_PAD_LEFT);
    }
}
