<?php

declare(strict_types=1);

namespace App\Shop\Laporan;

use App\Shop\Kasir\Models\OrderReturn;
use App\Shop\Kasir\Models\Shift;
use App\Shop\Katalog\Models\Category;
use App\Shop\Katalog\Models\Variant;
use App\Shop\Pesanan\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Store reports (spec 30 §1): sales per day, product, category and channel,
 * coupons, cash per shift and stock. A sale counts once it is paid
 * (dibayar → selesai); cashier returns are subtracted; fully returned,
 * cancelled, expired and unpaid orders are left out. Dates follow the
 * store's time zone.
 */
class Laporan
{
    /** Statuses that count as a sale. */
    public const TERJUAL = [Order::DIBAYAR, Order::DIPROSES, Order::DIKIRIM, Order::SELESAI];

    public const KANAL = ['online', Order::KASIR];

    public static function zona(): string
    {
        return (string) setting('general.regional.timezone', config('app.timezone'));
    }

    /**
     * Start and end (inclusive days, store time zone) as UTC instants.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function rentang(string $dari, string $sampai): array
    {
        $tz = self::zona();

        return [Carbon::parse($dari, $tz)->startOfDay()->utc(), Carbon::parse($sampai, $tz)->endOfDay()->utc()];
    }

    /** @return Builder<Order> */
    public function terjual(string $dari, string $sampai, ?string $kanal = null): Builder
    {
        [$a, $b] = self::rentang($dari, $sampai);

        return Order::query()->whereIn('status', self::TERJUAL)->whereBetween('created_at', [$a, $b])
            ->when($kanal !== null && $kanal !== '', fn (Builder $q) => $q->where('kanal', $kanal));
    }

    /** @return array{transaksi: int, omzet: int, diskon: int, pajak: int, ongkir: int, retur: int, bersih: int, rata: int} */
    public function ringkasan(string $dari, string $sampai, ?string $kanal = null): array
    {
        $row = $this->terjual($dari, $sampai, $kanal)
            ->selectRaw('COUNT(*) as n, COALESCE(SUM(total),0) as omzet, COALESCE(SUM(diskon),0) as diskon, COALESCE(SUM(pajak),0) as pajak, COALESCE(SUM(ongkir),0) as ongkir')
            ->toBase()->first();
        $retur = $this->retur($dari, $sampai, $kanal);
        $n = (int) ($row->n ?? 0);
        $omzet = (int) ($row->omzet ?? 0);

        return [
            'transaksi' => $n, 'omzet' => $omzet, 'diskon' => (int) ($row->diskon ?? 0), 'pajak' => (int) ($row->pajak ?? 0),
            'ongkir' => (int) ($row->ongkir ?? 0), 'retur' => $retur, 'bersih' => $omzet - $retur, 'rata' => $n > 0 ? intdiv($omzet, $n) : 0,
        ];
    }

    /** Money refunded on returns of sales that still count (partial cashier returns). */
    public function retur(string $dari, string $sampai, ?string $kanal = null): int
    {
        [$a, $b] = self::rentang($dari, $sampai);

        return (int) OrderReturn::query()->whereBetween('created_at', [$a, $b])
            ->whereHas('order', fn (Builder $q) => $q->whereIn('status', self::TERJUAL)->when($kanal !== null && $kanal !== '', fn (Builder $w) => $w->where('kanal', $kanal)))
            ->sum('total');
    }

    /**
     * One row per day of the range, empty days included.
     *
     * @return list<array{tanggal: string, transaksi: int, omzet: int}>
     */
    public function harian(string $dari, string $sampai, ?string $kanal = null): array
    {
        $tz = self::zona();
        $hari = [];
        for ($d = Carbon::parse($dari, $tz); $d->lte(Carbon::parse($sampai, $tz)); $d = $d->copy()->addDay()) {
            $hari[$d->toDateString()] = ['tanggal' => $d->toDateString(), 'transaksi' => 0, 'omzet' => 0];
        }
        foreach ($this->terjual($dari, $sampai, $kanal)->toBase()->select(['created_at', 'total'])->cursor() as $o) {
            $k = Carbon::parse((string) $o->created_at, 'UTC')->timezone($tz)->toDateString();
            if (isset($hari[$k])) {
                $hari[$k]['transaksi']++;
                $hari[$k]['omzet'] += (int) $o->total;
            }
        }

        return array_values($hari);
    }

    /** @return list<array{kanal: string, transaksi: int, omzet: int}> */
    public function perKanal(string $dari, string $sampai): array
    {
        $rows = $this->terjual($dari, $sampai)->toBase()->selectRaw('kanal, COUNT(*) as n, COALESCE(SUM(total),0) as omzet')->groupBy('kanal')->get()->keyBy('kanal');

        return array_map(fn (string $k) => ['kanal' => $k, 'transaksi' => (int) ($rows[$k]->n ?? 0), 'omzet' => (int) ($rows[$k]->omzet ?? 0)], self::KANAL);
    }

    /** @return list<array{nama: string, sku: string, qty: int, omzet: int}> best sellers first */
    public function perProduk(string $dari, string $sampai, ?string $kanal = null, int $limit = 200): array
    {
        return $this->item($dari, $sampai, $kanal)
            ->selectRaw('i.product_id, MAX(i.nama) as nama, MIN(i.sku) as sku, SUM(i.qty - i.qty_retur) as qty, SUM(i.subtotal * (i.qty - i.qty_retur) * 1.0 / i.qty) as omzet')
            ->groupBy('i.product_id')->orderByDesc('omzet')->limit($limit)->get()
            ->map(fn ($r) => ['nama' => (string) $r->nama, 'sku' => (string) $r->sku, 'qty' => (int) $r->qty, 'omzet' => (int) round((float) $r->omzet)])->all();
    }

    /** @return list<array{kategori: string, qty: int, omzet: int}> a product in several categories counts in each */
    public function perKategori(string $dari, string $sampai, ?string $kanal = null): array
    {
        $rows = $this->item($dari, $sampai, $kanal)
            ->join('shop_category_product as cp', 'cp.product_id', '=', 'i.product_id')
            ->selectRaw('cp.category_id, SUM(i.qty - i.qty_retur) as qty, SUM(i.subtotal * (i.qty - i.qty_retur) * 1.0 / i.qty) as omzet')
            ->groupBy('cp.category_id')->orderByDesc('omzet')->get();
        $nama = Category::options();

        return $rows->map(fn ($r) => ['kategori' => $nama[(int) $r->category_id] ?? '#'.$r->category_id, 'qty' => (int) $r->qty, 'omzet' => (int) round((float) $r->omzet)])->all();
    }

    /** @return list<array{kode: string, dipakai: int, potongan: int, omzet: int}> */
    public function perKupon(string $dari, string $sampai): array
    {
        [$a, $b] = self::rentang($dari, $sampai);

        return DB::table('shop_coupon_usages as u')->join('shop_coupons as c', 'c.id', '=', 'u.coupon_id')->join('shop_orders as o', 'o.id', '=', 'u.order_id')
            ->whereIn('o.status', self::TERJUAL)->whereBetween('o.created_at', [$a, $b])
            ->selectRaw('c.kode, COUNT(*) as n, SUM(u.potongan) as potongan, SUM(o.total) as omzet')->groupBy('c.kode')->orderByDesc('n')->get()
            ->map(fn ($r) => ['kode' => (string) $r->kode, 'dipakai' => (int) $r->n, 'potongan' => (int) $r->potongan, 'omzet' => (int) round((float) $r->omzet)])->all();
    }

    /** @return list<array{kasir: string, dibuka: Carbon, ditutup: Carbon|null, kas_awal: int, transaksi: int, penjualan: int, kas_seharusnya: int|null, kas_dihitung: int|null, selisih: int|null}> */
    public function perShift(string $dari, string $sampai): array
    {
        [$a, $b] = self::rentang($dari, $sampai);

        return Shift::query()->with('user')->withCount(['orders as transaksi' => fn (Builder $q) => $q->whereIn('status', [...self::TERJUAL, Order::DIKEMBALIKAN])])
            ->withSum('orders as penjualan', 'total')->whereBetween('dibuka_at', [$a, $b])->orderByDesc('dibuka_at')->get()
            ->map(fn (Shift $s) => [
                'kasir' => (string) ($s->user->name ?? '—'), 'dibuka' => $s->dibuka_at, 'ditutup' => $s->ditutup_at, 'kas_awal' => $s->kas_awal,
                'transaksi' => (int) $s->getAttribute('transaksi'), 'penjualan' => (int) $s->getAttribute('penjualan'),
                'kas_seharusnya' => $s->kas_seharusnya, 'kas_dihitung' => $s->kas_dihitung, 'selisih' => $s->selisih,
            ])->all();
    }

    /**
     * Stock now: units, low stock and value at cost (where the cost is known).
     *
     * @return array{varian: int, unit: int, menipis: int, habis: int, nilai: int, daftar: list<array{nama: string, sku: string, stok: int, menipis: bool, nilai: int|null}>}
     */
    public function stok(): array
    {
        $batas = (int) setting('toko.stok.menipis', 5);
        $rows = Variant::query()->with(['product', 'values'])->where('kelola_stok', true)->whereHas('product')->orderBy('stok')->get();

        return [
            'varian' => $rows->count(),
            'unit' => (int) $rows->sum('stok'),
            'menipis' => $rows->filter(fn (Variant $v) => $v->stok > 0 && $v->stok <= $batas)->count(),
            'habis' => $rows->filter(fn (Variant $v) => $v->stok <= 0)->count(),
            'nilai' => (int) $rows->sum(fn (Variant $v) => max(0, $v->stok) * (int) ($v->harga_modal ?? 0)),
            'daftar' => $rows->map(fn (Variant $v) => [
                'nama' => $v->fullName(), 'sku' => $v->sku, 'stok' => $v->stok, 'menipis' => $v->stok <= $batas,
                'nilai' => $v->harga_modal !== null ? max(0, $v->stok) * $v->harga_modal : null,
            ])->values()->all(),
        ];
    }

    /** @return \Illuminate\Database\Query\Builder order items of counted sales */
    private function item(string $dari, string $sampai, ?string $kanal): \Illuminate\Database\Query\Builder
    {
        [$a, $b] = self::rentang($dari, $sampai);

        return DB::table('shop_order_items as i')->join('shop_orders as o', 'o.id', '=', 'i.order_id')
            ->whereIn('o.status', self::TERJUAL)->whereBetween('o.created_at', [$a, $b])
            ->when($kanal !== null && $kanal !== '', fn ($q) => $q->where('o.kanal', $kanal));
    }
}
