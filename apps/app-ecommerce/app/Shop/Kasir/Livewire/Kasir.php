<?php

declare(strict_types=1);

namespace App\Shop\Kasir\Livewire;

use App\Models\User;
use App\Shop\Kasir\Kasir as Layanan;
use App\Shop\Kasir\Models\CashMove;
use App\Shop\Kasir\Models\PosPayment;
use App\Shop\Kasir\Models\Shift;
use App\Shop\Katalog\Models\Variant;
use App\Shop\Pelanggan\Models\Customer;
use App\Shop\Pesanan\Models\Order;
use App\Shop\Pesanan\PesananException;
use App\Shop\Pesanan\Rincian;
use App\Shop\Support\Rupiah;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Component;

/**
 * Full-screen cashier (spec 30 §11): scan or search, cart, discounts,
 * optional customer, mixed payments with change, receipt; shift open/close,
 * cash in/out and returns.
 */
class Kasir extends Component
{
    public string $cari = '';

    /** @var array<int, array{qty: int, diskon: int}> variant id => line */
    public array $keranjang = [];

    public int $diskonTotal = 0;

    /** @var list<array{metode: string, jumlah: int|string, referensi: string}> */
    public array $bayar = [];

    public ?int $customerId = null;

    public string $cariPelanggan = '';

    public string $catatan = '';

    public ?int $terakhir = null;

    public ?string $pesan = null;

    public string $panel = ''; // '' | kas | tutup | retur | riwayat

    public int|string $kasAwal = 0;

    public string $jenisKas = CashMove::MASUK;

    public int|string $jumlahKas = '';

    public string $catatanKas = '';

    public int|string $kasDihitung = '';

    public string $catatanTutup = '';

    public string $nomorRetur = '';

    /** @var array<int|string, int|string> */
    public array $qtyRetur = [];

    public string $alasanRetur = '';

    public string $metodeRetur = PosPayment::TUNAI;

    public function mount(): void
    {
        abort_unless($this->user()->can('shop.pos.use'), 403);
        $this->resetBayar();
    }

    public function bukaShift(Layanan $kasir): void
    {
        $this->validate(['kasAwal' => ['required', 'integer', 'min:0', 'max:1000000000']]);
        $this->jalankan(fn () => $kasir->bukaShift($this->user(), (int) $this->kasAwal));
    }

    /** Enter in the search box: exact barcode/SKU adds at once, else the only match. */
    public function scan(): void
    {
        $kode = trim($this->cari);
        if ($kode === '') {
            return;
        }
        $v = Variant::query()->where('aktif', true)->where(fn (Builder $q) => $q->where('barcode', $kode)->orWhere('sku', $kode))
            ->whereHas('product')->first();
        if ($v === null) {
            $hasil = $this->hasil();
            $v = count($hasil) === 1 ? $hasil[0] : null;
        }
        if ($v === null) {
            $this->pesan = __('shop::shop.kasir.tidak_ditemukan', ['kode' => $kode]);

            return;
        }
        $this->tambah($v->id);
    }

    public function tambah(int $variantId): void
    {
        $this->keranjang[$variantId] = ['qty' => ($this->keranjang[$variantId]['qty'] ?? 0) + 1, 'diskon' => $this->keranjang[$variantId]['diskon'] ?? 0];
        $this->cari = '';
        $this->pesan = null;
        $this->terakhir = null;
    }

    public function ubahQty(int $variantId, int $qty): void
    {
        if ($qty <= 0) {
            unset($this->keranjang[$variantId]);
        } elseif (isset($this->keranjang[$variantId])) {
            $this->keranjang[$variantId]['qty'] = min($qty, 100000);
        }
    }

    public function updated(string $name): void
    {
        if (str_starts_with($name, 'keranjang.') || $name === 'diskonTotal') {
            foreach ($this->keranjang as $id => $l) {
                $this->keranjang[$id] = ['qty' => max(1, (int) $l['qty']), 'diskon' => max(0, (int) $l['diskon'])];
            }
            $this->diskonTotal = max(0, (int) $this->diskonTotal);
        }
    }

    public function pilihPelanggan(?int $id): void
    {
        $this->customerId = $id;
        $this->cariPelanggan = '';
    }

    public function tambahBayar(): void
    {
        $this->bayar[] = ['metode' => 'qris', 'jumlah' => '', 'referensi' => ''];
    }

    public function hapusBayar(int $i): void
    {
        unset($this->bayar[$i]);
        $this->bayar = array_values($this->bayar);
        if ($this->bayar === []) {
            $this->resetBayar();
        }
    }

    public function uangPas(): void
    {
        $this->resetBayar();
        $r = $this->rincian();
        $this->bayar[0]['jumlah'] = $r instanceof Rincian ? $r->total : 0;
    }

    public function proses(Layanan $kasir): void
    {
        $shift = $this->shift();
        if ($shift === null) {
            return;
        }
        $baris = collect($this->keranjang)->map(fn (array $l, int $id) => ['variant_id' => $id, 'qty' => (int) $l['qty'], 'diskon' => (int) $l['diskon']])->values()->all();
        $bayar = array_map(fn (array $b) => ['metode' => $b['metode'], 'jumlah' => (int) $b['jumlah'], 'referensi' => $b['referensi']], $this->bayar);
        $customer = $this->customerId !== null ? Customer::query()->find($this->customerId) : null;

        $order = $this->jalankan(fn () => $kasir->jual($shift, $this->user(), $baris, $this->diskonTotal, $bayar, $customer, $this->catatan));
        if ($order instanceof Order) {
            $this->reset(['keranjang', 'diskonTotal', 'customerId', 'catatan', 'cari']);
            $this->resetBayar();
            $this->terakhir = $order->id;
            $this->dispatch('dk-kasir-struk', url: route('dk.shop.admin.kasir.struk', ['order' => $order->id, 'cetak' => 1]));
        }
    }

    public function bukaPanel(string $panel): void
    {
        $this->panel = in_array($panel, ['kas', 'tutup', 'retur', 'riwayat'], true) && $this->panel !== $panel ? $panel : '';
        $this->pesan = null;
        $this->resetValidation();
    }

    public function simpanKas(Layanan $kasir): void
    {
        $this->validate(['jenisKas' => ['required', 'in:'.implode(',', CashMove::MANUAL)], 'jumlahKas' => ['required', 'integer', 'min:1', 'max:1000000000'], 'catatanKas' => ['nullable', 'string', 'max:255']]);
        if (($shift = $this->shift()) !== null && $this->jalankan(fn () => $kasir->gerakKas($shift, $this->jenisKas, (int) $this->jumlahKas, $this->catatanKas ?: null, $this->user())) !== null) {
            $this->reset(['jumlahKas', 'catatanKas', 'panel']);
            $this->pesan = __('shop::shop.kasir.kas_tersimpan');
        }
    }

    public function tutupShift(Layanan $kasir): void
    {
        $this->validate(['kasDihitung' => ['required', 'integer', 'min:0', 'max:1000000000'], 'catatanTutup' => ['nullable', 'string', 'max:500']]);
        if (($shift = $this->shift()) === null) {
            return;
        }
        $tutup = $this->jalankan(fn () => $kasir->tutupShift($shift, (int) $this->kasDihitung, $this->catatanTutup));
        if ($tutup instanceof Shift) {
            $this->reset(['kasDihitung', 'catatanTutup', 'panel', 'keranjang', 'diskonTotal', 'customerId', 'terakhir']);
            $this->resetBayar();
            $this->pesan = __('shop::shop.kasir.shift_ditutup', ['selisih' => Rupiah::format((int) $tutup->selisih)]);
        }
    }

    public function cariRetur(): void
    {
        $this->qtyRetur = [];
        $o = $this->orderRetur();
        if ($o === null) {
            $this->addError('nomorRetur', __('shop::shop.kasir.err.tidak_bisa_retur'));
        }
    }

    public function simpanRetur(Layanan $kasir): void
    {
        abort_unless($this->user()->can('shop.pos.refund'), 403);
        $this->validate(['alasanRetur' => ['required', 'string', 'max:500'], 'metodeRetur' => ['required', 'in:'.implode(',', PosPayment::METODE)]]);
        $o = $this->orderRetur();
        if ($o === null || ($shift = $this->shift()) === null) {
            return;
        }
        $retur = $this->jalankan(fn () => $kasir->retur($o, $this->qtyRetur, $this->alasanRetur, $this->metodeRetur, $shift, $this->user()));
        if ($retur !== null) {
            $this->reset(['nomorRetur', 'qtyRetur', 'alasanRetur', 'panel']);
            $this->pesan = __('shop::shop.kasir.retur_tersimpan', ['nomor' => $retur->nomor, 'jumlah' => Rupiah::format($retur->total)]);
        }
    }

    public function render(Layanan $kasir): View
    {
        $shift = $this->shift();
        $rincian = $this->rincian();
        $dibayar = (int) array_sum(array_map(fn ($b) => (int) $b['jumlah'], $this->bayar));
        $variants = Variant::query()->with(['product', 'values'])->whereIn('id', array_keys($this->keranjang))->get()->keyBy('id');

        return view('shop::kasir.layar', [
            'shift' => $shift,
            'hasil' => $shift !== null ? $this->hasil() : [],
            'variants' => $variants,
            'rincian' => $rincian,
            'dibayar' => $dibayar,
            'kembalian' => $rincian !== null ? max(0, $dibayar - $rincian->total) : 0,
            'kurang' => $rincian !== null ? max(0, $rincian->total - $dibayar) : 0,
            'customer' => $this->customerId !== null ? Customer::query()->find($this->customerId) : null,
            'pelanggan' => $this->cariPelanggan !== '' ? $this->pelanggan() : collect(),
            'batasDiskon' => $kasir->batasDiskon($this->user()),
            'ringkasan' => $shift !== null && $this->panel === 'tutup' ? $kasir->ringkasan($shift) : null,
            'riwayat' => $shift !== null && $this->panel === 'riwayat' ? $shift->orders()->latest('id')->limit(30)->get() : collect(),
            'orderRetur' => $this->panel === 'retur' ? $this->orderRetur() : null,
            'bisaRetur' => $this->user()->can('shop.pos.refund'),
            'metode' => PosPayment::METODE,
        ]);
    }

    private function rincian(): ?Rincian
    {
        if ($this->keranjang === []) {
            return null;
        }
        $harga = Variant::query()->whereIn('id', array_keys($this->keranjang))->pluck('harga', 'id');
        $subtotal = 0;
        $diskon = 0;
        foreach ($this->keranjang as $id => $l) {
            $kotor = (int) ($harga[$id] ?? 0) * (int) $l['qty'];
            $subtotal += $kotor;
            $diskon += min((int) $l['diskon'], $kotor);
        }

        return Rincian::hitung($subtotal, 0, min($subtotal, $diskon + $this->diskonTotal));
    }

    /** @return list<Variant> */
    private function hasil(): array
    {
        $q = trim($this->cari);
        if (mb_strlen($q) < 2) {
            return [];
        }
        $like = '%'.addcslashes($q, '%_').'%';

        return Variant::query()->with(['product', 'values'])->where('aktif', true)
            ->where(fn (Builder $w) => $w->where('sku', 'like', $like)->orWhere('barcode', $q)->orWhereHas('product', fn (Builder $p) => $p->where('nama', 'like', $like)))
            ->whereHas('product')->orderBy('product_id')->limit(24)->get()->all();
    }

    /** @return Collection<int, Customer> */
    private function pelanggan(): Collection
    {
        $like = '%'.addcslashes(trim($this->cariPelanggan), '%_').'%';

        return Customer::query()->where('aktif', true)
            ->where(fn (Builder $w) => $w->where('nama', 'like', $like)->orWhere('email', 'like', $like)->orWhere('telepon', 'like', $like))
            ->limit(6)->get();
    }

    private function orderRetur(): ?Order
    {
        $nomor = trim($this->nomorRetur);
        if ($nomor === '') {
            return null;
        }

        return Order::query()->with('items')->where('nomor', $nomor)->where('kanal', Order::KASIR)->where('status', Order::SELESAI)->first();
    }

    private function resetBayar(): void
    {
        $this->bayar = [['metode' => PosPayment::TUNAI, 'jumlah' => '', 'referensi' => '']];
    }

    private function shift(): ?Shift
    {
        return app(Layanan::class)->shiftAktif($this->user());
    }

    /** Runs a cashier action; errors become the on-screen message. */
    private function jalankan(callable $fn): mixed
    {
        try {
            $hasil = $fn();
            $this->pesan = null;

            return $hasil;
        } catch (PesananException $e) {
            $this->pesan = $e->getMessage();

            return null;
        }
    }

    private function user(): User
    {
        $u = auth()->user();
        abort_unless($u instanceof User, 403);

        return $u;
    }
}
