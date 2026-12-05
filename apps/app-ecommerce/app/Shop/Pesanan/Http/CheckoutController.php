<?php

declare(strict_types=1);

namespace App\Shop\Pesanan\Http;

use App\Shop\Keranjang\Baris;
use App\Shop\Keranjang\Http\KeranjangController;
use App\Shop\Keranjang\Keranjang;
use App\Shop\Pelanggan\Http\AkunController;
use App\Shop\Pelanggan\Http\Pelanggan;
use App\Shop\Pelanggan\Models\Address;
use App\Shop\Pelanggan\Models\Customer;
use App\Shop\Pesanan\Models\Order;
use App\Shop\Pesanan\Pembayaran\BayarOnline;
use App\Shop\Pesanan\Pengiriman\Opsi;
use App\Shop\Pesanan\Pesanan;
use App\Shop\Pesanan\PesananException;
use App\Shop\Pesanan\Rincian;
use App\Shop\Promo\Kupon;
use App\Shop\Promo\Models\Coupon;
use App\Shop\Support\Rupiah;
use App\Shop\Support\Url;
use Digitalku\Modules\Payment\PaymentException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Checkout (theme page "checkout"): contact, address, shipping, payment, summary. */
class CheckoutController
{
    public const DRAFT = 'shop.checkout.alamat';

    /** Session key: coupon code applied at checkout. */
    public const KUPON = 'shop.checkout.kupon';

    public function __construct(private readonly Keranjang $keranjang, private readonly Pesanan $pesanan, private readonly Kupon $kupon) {}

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
        $draft = $this->alamatDraft($request);
        $perluKirim = Keranjang::perluKirim($baris);
        [$kupon, $kuponError] = $this->kuponAktif($request, $baris, $c);
        $rincian = fn (int $ongkir): Rincian => $this->rincian($baris, $ongkir, $kupon);
        $opsi = $this->pesanan->opsiKirim($baris, $draft);
        $terpilih = collect($opsi)->first(fn (Opsi $o) => $o->kode === old('pengiriman')) ?? ($opsi[0] ?? null);

        return view('theme::pages.checkout', [
            'title' => __('shop::shop.checkout.title'),
            'baris' => $baris->map(fn (Baris $b) => KeranjangController::baris($b))->all(),
            'subtotal' => Rupiah::format($subtotal),
            'perluKirim' => $perluKirim,
            // Zone/courier rates need the destination: the buyer fills the address and presses "hitung".
            'perluHitung' => $perluKirim && $this->pesanan->ongkirPerluAlamat() && $draft === null,
            'alamatDraft' => $draft,
            'pengiriman' => collect($opsi)->map(fn (Opsi $o) => [
                'kode' => $o->kode, 'label' => $o->label, 'biaya' => $o->biaya, 'biaya_label' => $o->biaya === 0 ? __('shop::shop.checkout.gratis') : Rupiah::format($o->biaya),
                'perlu_alamat' => $o->perluAlamat, 'total_label' => Rupiah::format($rincian($o->biaya)->total),
            ])->all(),
            'ringkasan' => $rincian($terpilih instanceof Opsi ? $terpilih->biaya : 0)->label(),
            'kupon' => $kupon !== null ? ['kode' => $kupon->kode, 'label' => $kupon->nilaiLabel(), 'deskripsi' => $kupon->deskripsi] : null,
            'kuponError' => $kuponError,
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

        if ($request->boolean('hitung')) {
            $request->session()->put(self::DRAFT, $this->alamatDariRequest($request, $c, false));

            return redirect()->to(Url::to('checkout'))->withInput($request->except('hitung'));
        }
        if ($request->boolean('hapus_kupon')) {
            $request->session()->forget(self::KUPON);

            return redirect()->to(Url::to('checkout'))->withInput($request->except(['hapus_kupon', 'kupon']));
        }
        if ($request->boolean('pakai_kupon')) {
            return $this->pakaiKupon($request, $baris, $c);
        }
        $pickup = collect($this->pesanan->opsiKirim($baris, null))->filter(fn (Opsi $o) => ! $o->perluAlamat)->pluck('kode')->all();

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

        $alamat = $perluKirim && ! in_array($data['pengiriman'] ?? null, $pickup, true)
            ? $this->alamatDariRequest($request, $c, (bool) ($data['simpan_alamat'] ?? false))
            : null;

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
                'kupon' => $request->session()->get(self::KUPON),
            ], $c);
        } catch (PesananException $e) {
            throw ValidationException::withMessages(['checkout' => $e->getMessage()]);
        }
        $this->keranjang->kosongkan();
        $request->session()->forget([self::DRAFT, self::KUPON]);

        if ($order->metode_bayar === Order::ONLINE) {
            try {
                return redirect()->away(BayarOnline::mulai($order));
            } catch (PaymentException $e) {
                report($e);

                return redirect()->to($order->url())->withErrors(['bayar' => __('shop::shop.pesanan.online_gagal_mulai')]);
            }
        }

        return redirect()->to($order->url())->with('status', __('shop::shop.checkout.berhasil'));
    }

    /** @param  Collection<int, Baris>  $baris */
    private function pakaiKupon(Request $request, Collection $baris, ?Customer $c): RedirectResponse
    {
        $kode = (string) $request->validate(['kupon' => ['required', 'string', 'max:40']])['kupon'];
        $kembali = redirect()->to(Url::to('checkout'))->withInput($request->except(['pakai_kupon']));
        $key = 'shop-kupon:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 20)) {
            return $kembali->withErrors(['kupon' => __('shop::shop.akun.terlalu_sering', ['detik' => RateLimiter::availableIn($key)])]);
        }
        RateLimiter::hit($key, 600);
        try {
            $kupon = $this->kupon->periksa($kode, $baris, $c, $c !== null ? $c->email : (string) $request->input('email', ''));
        } catch (PesananException $e) {
            return $kembali->withErrors(['kupon' => $e->getMessage()]);
        }
        $request->session()->put(self::KUPON, $kupon->kode);

        return $kembali->with('status', __('shop::shop.kupon.terpasang', ['kode' => $kupon->kode]));
    }

    /**
     * The coupon in the session, checked against the current cart: [coupon|null, error|null].
     *
     * @param  Collection<int, Baris>  $baris
     * @return array{0: Coupon|null, 1: string|null}
     */
    private function kuponAktif(Request $request, Collection $baris, ?Customer $c): array
    {
        $kode = $request->session()->get(self::KUPON);
        if (! is_string($kode) || $kode === '') {
            return [null, null];
        }
        try {
            return [$this->kupon->periksa($kode, $baris, $c, $c?->email), null];
        } catch (PesananException $e) {
            $request->session()->forget(self::KUPON);

            return [null, $e->getMessage()];
        }
    }

    /** @param  Collection<int, Baris>  $baris */
    private function rincian(Collection $baris, int $ongkir, ?Coupon $kupon): Rincian
    {
        [$barang, $kirim] = $kupon !== null ? $this->kupon->potongan($kupon, $baris, $ongkir) : [0, 0];

        return Rincian::hitung(Keranjang::subtotal($baris), $ongkir, $barang, $kirim);
    }

    /**
     * Address from a saved one (alamat_id) or the typed fields (alamat[...]).
     *
     * @return array<string, mixed>
     */
    private function alamatDariRequest(Request $request, ?Customer $c, bool $simpan): array
    {
        $tersimpan = $c !== null && $request->filled('alamat_id') ? $c->addresses()->whereKey((int) $request->input('alamat_id'))->first() : null;
        if ($tersimpan !== null) {
            return collect($tersimpan->only([...Address::FIELDS, 'kode_wilayah']))->except('label')->all();
        }
        $alamat = $request->validate([
            'alamat.penerima' => ['required', 'string', 'max:150'],
            'alamat.telepon' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{6,30}$/'],
            'alamat.alamat' => ['required', 'string', 'max:500'],
            'alamat.provinsi' => ['required', 'string', 'max:100'],
            'alamat.kota' => ['required', 'string', 'max:100'],
            'alamat.kecamatan' => ['nullable', 'string', 'max:100'],
            'alamat.kode_pos' => ['nullable', 'string', 'max:10'],
        ])['alamat'];
        if ($c !== null && $simpan) {
            $baru = $c->addresses()->create($alamat);
            if ($c->addresses()->count() === 1) {
                $baru->jadikanUtama();
            }
        }

        return $alamat;
    }

    /**
     * Destination used to price shipping on the form: the one the buyer just
     * entered ("hitung"), else the customer's main address.
     *
     * @return array<string, mixed>|null
     */
    private function alamatDraft(Request $request): ?array
    {
        $draft = $request->session()->get(self::DRAFT);
        if (is_array($draft)) {
            return $draft;
        }
        $utama = Pelanggan::current()?->alamatUtama();

        return $utama !== null ? collect($utama->only([...Address::FIELDS, 'kode_wilayah']))->except('label')->all() : null;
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
