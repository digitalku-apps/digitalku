<?php

declare(strict_types=1);

namespace App\Shop\Pesanan\Http;

use App\Shop\Keranjang\Baris;
use App\Shop\Keranjang\Http\KeranjangController;
use App\Shop\Keranjang\Keranjang;
use App\Shop\Pelanggan\Http\AkunController;
use App\Shop\Pelanggan\Http\Pelanggan;
use App\Shop\Pelanggan\Models\Address;
use App\Shop\Pesanan\Pengiriman\Opsi;
use App\Shop\Pesanan\Pesanan;
use App\Shop\Pesanan\PesananException;
use App\Shop\Support\Rupiah;
use App\Shop\Support\Url;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Checkout (theme page "checkout"): contact, address, shipping, payment, summary. */
class CheckoutController
{
    public function __construct(private readonly Keranjang $keranjang, private readonly Pesanan $pesanan) {}

    public function form(Request $request): View|RedirectResponse
    {
        if (($r = $this->gerbang($request)) !== null) {
            return $r;
        }
        $baris = $this->keranjang->baris();
        if ($baris->isEmpty() || $baris->contains(fn (Baris $b) => $b->masalah() !== null)) {
            return redirect()->to(Url::to('keranjang'));
        }
        $c = Pelanggan::current();
        $subtotal = Keranjang::subtotal($baris);

        return view('theme::pages.checkout', [
            'title' => __('shop::shop.checkout.title'),
            'baris' => $baris->map(fn (Baris $b) => KeranjangController::baris($b))->all(),
            'subtotal' => Rupiah::format($subtotal),
            'perluKirim' => Keranjang::perluKirim($baris),
            'pengiriman' => collect($this->pesanan->opsiKirim($baris, null))->map(fn (Opsi $o) => [
                'kode' => $o->kode, 'label' => $o->label, 'biaya' => $o->biaya, 'biaya_label' => $o->biaya === 0 ? __('shop::shop.checkout.gratis') : Rupiah::format($o->biaya),
                'perlu_alamat' => $o->perluAlamat, 'total_label' => Rupiah::format($subtotal + $o->biaya),
            ])->all(),
            'metode' => collect(Pesanan::metodeBayar())->mapWithKeys(fn (string $m) => [$m => __('shop::shop.checkout.metode.'.$m)])->all(),
            'rekening' => Pesanan::rekening(),
            'alamatTersimpan' => $c !== null ? $c->addresses()->get()->map(fn (Address $a) => AkunController::alamat($a))->all() : [],
            'pelanggan' => $c !== null ? ['nama' => $c->nama, 'email' => $c->email, 'telepon' => $c->telepon] : null,
            'aksi' => Url::to('checkout.kirim'),
            'keranjang' => Url::to('keranjang'),
        ]);
    }

    public function kirim(Request $request): RedirectResponse
    {
        if (($r = $this->gerbang($request)) !== null) {
            return $r;
        }
        $key = 'shop-checkout:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            throw ValidationException::withMessages(['nama' => __('shop::shop.akun.terlalu_sering', ['detik' => RateLimiter::availableIn($key)])]);
        }
        $c = Pelanggan::current();
        $baris = $this->keranjang->baris();
        $perluKirim = Keranjang::perluKirim($baris);
        $kodePerluAlamat = collect($this->pesanan->opsiKirim($baris, null))->filter(fn (Opsi $o) => $o->perluAlamat)->pluck('kode')->all();

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'email' => [$c !== null ? 'nullable' : 'required', 'email', 'max:255'],
            'telepon' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{6,30}$/'],
            'pengiriman' => [$perluKirim ? 'required' : 'nullable', 'string', 'max:50'],
            'alamat_id' => ['nullable', 'integer'],
            'metode_bayar' => ['required', Rule::in(Pesanan::metodeBayar())],
            'catatan' => ['nullable', 'string', 'max:500'],
            'simpan_alamat' => ['nullable', 'boolean'],
        ]);

        $alamat = null;
        if ($perluKirim && in_array($data['pengiriman'] ?? null, $kodePerluAlamat, true)) {
            $tersimpan = $c !== null && ! empty($data['alamat_id']) ? $c->addresses()->whereKey((int) $data['alamat_id'])->first() : null;
            if ($tersimpan !== null) {
                $alamat = collect($tersimpan->only([...Address::FIELDS, 'kode_wilayah']))->except('label')->all();
            } else {
                $alamat = $request->validate([
                    'alamat.penerima' => ['required', 'string', 'max:150'],
                    'alamat.telepon' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{6,30}$/'],
                    'alamat.alamat' => ['required', 'string', 'max:500'],
                    'alamat.provinsi' => ['required', 'string', 'max:100'],
                    'alamat.kota' => ['required', 'string', 'max:100'],
                    'alamat.kecamatan' => ['nullable', 'string', 'max:100'],
                    'alamat.kode_pos' => ['nullable', 'string', 'max:10'],
                ])['alamat'];
                if ($c !== null && ($data['simpan_alamat'] ?? false)) {
                    $baru = $c->addresses()->create($alamat);
                    if ($c->addresses()->count() === 1) {
                        $baru->jadikanUtama();
                    }
                }
            }
        }

        RateLimiter::hit($key, 600);
        try {
            $order = $this->pesanan->buat($baris, [
                'nama' => $data['nama'],
                'email' => $c !== null ? $c->email : $data['email'],
                'telepon' => $data['telepon'],
                'alamat' => $alamat,
                'pengiriman' => $data['pengiriman'] ?? null,
                'metode_bayar' => $data['metode_bayar'],
                'catatan' => $data['catatan'] ?? null,
            ], $c);
        } catch (PesananException $e) {
            throw ValidationException::withMessages(['checkout' => $e->getMessage()]);
        }
        $this->keranjang->kosongkan();

        return redirect()->to($order->url())->with('status', __('shop::shop.checkout.berhasil'));
    }

    /** Guests may check out only when the store allows it. */
    private function gerbang(Request $request): ?RedirectResponse
    {
        if (Pelanggan::current() === null && ! (bool) setting('toko.pesanan.checkout_tamu', true)) {
            $request->session()->put(Pelanggan::INTENDED, Url::to('checkout'));

            return redirect()->to(Url::to('akun.masuk'))->with('status', __('shop::shop.checkout.harus_masuk'));
        }

        return null;
    }
}
