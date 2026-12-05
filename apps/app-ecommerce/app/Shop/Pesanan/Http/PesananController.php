<?php

declare(strict_types=1);

namespace App\Shop\Pesanan\Http;

use App\Shop\Pelanggan\Http\Pelanggan;
use App\Shop\Pesanan\Models\Order;
use App\Shop\Pesanan\Models\OrderHistory;
use App\Shop\Pesanan\Models\OrderItem;
use App\Shop\Pesanan\Models\PaymentProof;
use App\Shop\Pesanan\Pembayaran\BayarOnline;
use App\Shop\Pesanan\Pengiriman\Resi;
use App\Shop\Pesanan\Pesanan;
use App\Shop\Pesanan\PesananException;
use App\Shop\Pesanan\Transfer;
use App\Shop\Support\Rupiah;
use App\Shop\Support\Url;
use App\Shop\Unduhan\Models\Download;
use App\Shop\Unduhan\Unduhan;
use Digitalku\Modules\ImportExport\Files\Pdf;
use Digitalku\Modules\Payment\PaymentException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Buyer's order page by secret link (theme page "order"), receipt upload, cancel, invoice, guest lookup. */
class PesananController
{
    public function lihat(Request $request): View
    {
        $o = $this->order($request);

        return view('theme::pages.order', ['title' => __('shop::shop.pesanan.title_nomor', ['nomor' => $o->nomor])] + self::data($o));
    }

    public function bukti(Request $request, Transfer $transfer): RedirectResponse
    {
        $o = $this->order($request);
        $data = $request->validateWithBag('bukti', [
            'nama_pengirim' => ['required', 'string', 'max:150'],
            'bank_tujuan' => ['nullable', 'string', 'max:150'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:1000000000000'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'berkas' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);
        try {
            $transfer->unggah($o, $request->file('berkas'), ['nama_pengirim' => $data['nama_pengirim'], 'bank_tujuan' => $data['bank_tujuan'] ?? null, 'jumlah' => (int) $data['jumlah'], 'tanggal' => $data['tanggal']]);
        } catch (PesananException $e) {
            throw ValidationException::withMessages(['berkas' => $e->getMessage()])->errorBag('bukti');
        }

        return redirect()->to($o->url())->with('status', __('shop::shop.pesanan.bukti_terkirim'));
    }

    /** Pay online (module-payment): off to the gateway, back to this page afterwards. */
    public function bayar(Request $request): RedirectResponse
    {
        $o = $this->order($request);
        abort_unless(BayarOnline::tersedia() && BayarOnline::bolehBayar($o), 403);
        try {
            return redirect()->away(BayarOnline::mulai($o));
        } catch (PaymentException $e) {
            throw ValidationException::withMessages(['bayar' => $e->getMessage()]);
        }
    }

    public function batal(Request $request, Pesanan $pesanan): RedirectResponse
    {
        $o = $this->order($request);
        // Buyers may cancel only while the order is unpaid (spec 30 §7).
        abort_unless($o->status === Order::MENUNGGU_BAYAR, 403);
        try {
            $pesanan->ubahStatus($o, Order::DIBATALKAN, __('shop::shop.pesanan.dibatalkan_pembeli'), 'pelanggan');
        } catch (PesananException $e) {
            throw ValidationException::withMessages(['batal' => $e->getMessage()]);
        }

        return redirect()->to($o->url())->with('status', __('shop::shop.pesanan.dibatalkan'));
    }

    public function invoice(Request $request): Response
    {
        $o = $this->order($request);

        return self::pdf($o);
    }

    public function cek(): View
    {
        return view('theme::pages.order-check', ['title' => __('shop::shop.pesanan.cek'), 'aksi' => Url::to('pesanan.cek.kirim')]);
    }

    public function cekKirim(Request $request): RedirectResponse
    {
        $data = $request->validate(['nomor' => ['required', 'string', 'max:40'], 'email' => ['required', 'email', 'max:255']]);
        $key = 'shop-cek-pesanan:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            throw ValidationException::withMessages(['nomor' => __('shop::shop.akun.terlalu_sering', ['detik' => RateLimiter::availableIn($key)])]);
        }
        RateLimiter::hit($key, 600);
        $o = Order::query()->where('nomor', trim($data['nomor']))->where('email', Str::lower($data['email']))->first();
        if ($o === null) {
            throw ValidationException::withMessages(['nomor' => __('shop::shop.pesanan.tidak_ditemukan')]);
        }

        return redirect()->to($o->url());
    }

    /** Invoice PDF (also used by admin). */
    public static function pdf(Order $o): Response
    {
        $o->loadMissing('items');
        $pdf = app('dompdf.wrapper');
        $pdf->setOptions(['isRemoteEnabled' => false, 'defaultFont' => 'DejaVu Sans']);
        $pdf->loadView('shop::invoice', ['o' => $o, 'kop' => app(Pdf::class)->letterhead(), 'rekening' => Pesanan::rekening()]);

        return $pdf->download(str_replace('/', '-', $o->nomor).'.pdf');
    }

    /** @return array<string, mixed> data for the order page */
    public static function data(Order $o): array
    {
        $o->loadMissing(['items', 'histories', 'proofs']);
        $tz = (string) setting('general.regional.timezone', config('app.timezone'));
        $waktu = fn ($d) => $d?->copy()->timezone($tz)->translatedFormat('j F Y H:i');
        $menunggu = $o->status === Order::MENUNGGU_BAYAR;
        $online = $menunggu && $o->metode_bayar === Order::ONLINE;
        $trx = $online ? BayarOnline::transaksi($o) : null;
        $buktiMenunggu = $o->proofs->contains(fn (PaymentProof $p) => $p->status === PaymentProof::MENUNGGU);

        return [
            'pesanan' => [
                'nomor' => $o->nomor,
                'status' => $o->status,
                'status_label' => $o->statusLabel(),
                'tanggal' => $waktu($o->created_at),
                'nama' => $o->nama,
                'email' => $o->email,
                'telepon' => $o->telepon,
                'alamat' => $o->alamat,
                'pengiriman' => $o->pengiriman_label,
                'resi' => $o->resi,
                'metode' => $o->metode_bayar,
                'metode_bayar' => __('shop::shop.checkout.metode.'.$o->metode_bayar),
                'subtotal' => Rupiah::format($o->subtotal),
                'ongkir' => Rupiah::format($o->ongkir),
                'diskon' => $o->diskon > 0 ? Rupiah::format($o->diskon) : null,
                'pajak' => $o->pajak > 0 ? Rupiah::format($o->pajak) : null,
                'pajak_label' => $o->pajakLabel(),
                'kupon' => $o->kupon_kode,
                'total' => Rupiah::format($o->total),
                'batas_bayar' => $menunggu ? $waktu($o->batas_bayar_at) : null,
                'catatan' => $o->catatan,
            ],
            'item' => $o->items->map(fn (OrderItem $i) => ['nama' => $i->nama, 'varian' => $i->varian, 'sku' => $i->sku, 'harga' => Rupiah::format($i->harga), 'qty' => $i->qty, 'subtotal' => Rupiah::format($i->subtotal)])->all(),
            'riwayat' => $o->histories->map(fn (OrderHistory $h) => ['status' => __('shop::shop.pesanan.status.'.$h->ke), 'waktu' => $waktu($h->created_at), 'catatan' => $h->catatan])->all(),
            'bukti' => $o->proofs->map(fn (PaymentProof $p) => ['status' => $p->status, 'status_label' => __('shop::shop.pesanan.bukti_status.'.$p->status), 'jumlah' => Rupiah::format($p->jumlah), 'tanggal' => $p->tanggal->translatedFormat('j F Y'), 'catatan' => $p->catatan])->all(),
            'rekening' => $menunggu && $o->metode_bayar === Order::TRANSFER ? Pesanan::rekening() : [],
            'lacak' => app(Resi::class)->lacak($o),
            'unduhan' => app(Unduhan::class)->siapkan($o)->map(fn (Download $d) => app(Unduhan::class)->data($d))->values()->all(),
            'online' => $trx !== null ? ['status' => $trx->status, 'status_label' => __('payment::payment.statuses.'.$trx->status)] : null,
            'aksi' => [
                'bukti' => $menunggu && $o->metode_bayar === Order::TRANSFER && ! $buktiMenunggu ? Url::to('pesanan.bukti', ['token' => $o->token]) : null,
                'bayar' => $online && BayarOnline::tersedia() && BayarOnline::bolehBayar($o) ? Url::to('pesanan.bayar', ['token' => $o->token]) : null,
                'batal' => $menunggu ? Url::to('pesanan.batal', ['token' => $o->token]) : null,
                'invoice' => Url::to('pesanan.invoice', ['token' => $o->token]),
                'akun' => Pelanggan::current() !== null ? Url::to('akun.pesanan') : null,
            ],
        ];
    }

    private function order(Request $request): Order
    {
        $token = (string) $request->route('token');
        abort_unless(strlen($token) >= 40, 404);

        $o = Order::query()->where('token', $token)->where('kanal', 'online')->firstOrFail();
        BayarOnline::izinkan($o); // the secret link is the key, also for paying online

        return $o;
    }
}
