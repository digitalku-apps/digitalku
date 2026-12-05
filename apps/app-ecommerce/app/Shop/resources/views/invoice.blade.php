{{-- Invoice PDF (dompdf). Vars: $o (Order with items), $kop (letterhead), $rekening. --}}
@php($rp = fn (int $n) => \App\Shop\Support\Rupiah::format($n))
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<title>{{ $o->nomor }}</title>
<style>
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #111; }
    table { width: 100%; border-collapse: collapse; }
    .items th, .items td { border-bottom: 1px solid #ddd; padding: 6px 4px; text-align: start; }
    .num { text-align: end !important; }
    h1 { font-size: 18px; margin: 0; }
    .muted { color: #666; }
    .total td { font-weight: bold; font-size: 13px; }
</style>
</head>
<body>
<table>
    <tr>
        <td>
            @if ($kop['logo'])<img src="{{ $kop['logo'] }}" style="height: 40px"><br>@endif
            <strong>{{ $kop['name'] }}</strong><br>
            @if ($kop['address'])<span class="muted">{{ $kop['address'] }}</span><br>@endif
            @if ($kop['contact'])<span class="muted">{{ $kop['contact'] }}</span>@endif
        </td>
        <td class="num">
            <h1>{{ __('shop::shop.pesanan.invoice') }}</h1>
            {{ $o->nomor }}<br>
            <span class="muted">{{ $o->created_at->copy()->timezone((string) setting('general.regional.timezone', config('app.timezone')))->translatedFormat('j F Y H:i') }}</span><br>
            <strong>{{ $o->statusLabel() }}</strong>
        </td>
    </tr>
</table>
<br>
<table>
    <tr>
        <td style="vertical-align: top">
            <strong>{{ __('shop::shop.pesanan.pembeli') }}</strong><br>{{ $o->nama }}<br>{{ $o->email }}<br>{{ $o->telepon }}
        </td>
        @if ($o->alamat)
            <td style="vertical-align: top">
                <strong>{{ __('shop::shop.checkout.alamat') }}</strong><br>{{ $o->alamat['penerima'] ?? '' }} · {{ $o->alamat['telepon'] ?? '' }}<br>
                {{ implode(', ', array_filter([$o->alamat['alamat'] ?? null, $o->alamat['kecamatan'] ?? null, $o->alamat['kota'] ?? null, $o->alamat['provinsi'] ?? null, $o->alamat['kode_pos'] ?? null])) }}
            </td>
        @endif
    </tr>
</table>
<br>
<table class="items">
    <thead><tr><th>{{ __('shop::shop.keranjang.produk') }}</th><th>SKU</th><th class="num">{{ __('shop::shop.keranjang.harga') }}</th><th class="num">{{ __('shop::shop.keranjang.qty') }}</th><th class="num">{{ __('shop::shop.keranjang.subtotal') }}</th></tr></thead>
    <tbody>
        @foreach ($o->items as $i)
            <tr><td>{{ $i->namaLengkap() }}</td><td>{{ $i->sku }}</td><td class="num">{{ $rp($i->harga) }}</td><td class="num">{{ $i->qty }}</td><td class="num">{{ $rp($i->subtotal) }}</td></tr>
        @endforeach
    </tbody>
</table>
<table style="width: 50%; margin-inline-start: 50%">
    <tr><td>{{ __('shop::shop.keranjang.subtotal') }}</td><td class="num">{{ $rp($o->subtotal) }}</td></tr>
    <tr><td>{{ __('shop::shop.pesanan.ongkir') }}@if ($o->pengiriman_label) ({{ $o->pengiriman_label }})@endif</td><td class="num">{{ $rp($o->ongkir) }}</td></tr>
    @if ($o->diskon > 0)<tr><td>{{ __('shop::shop.pesanan.diskon') }}@if ($o->kupon_kode) ({{ $o->kupon_kode }})@endif</td><td class="num">−{{ $rp($o->diskon) }}</td></tr>@endif
    @if ($o->pajak > 0)<tr><td>{{ $o->pajakLabel() }}</td><td class="num">{{ $rp($o->pajak) }}</td></tr>@endif
    <tr class="total"><td>{{ __('shop::shop.checkout.total') }}</td><td class="num">{{ $rp($o->total) }}</td></tr>
    <tr><td>{{ __('shop::shop.pesanan.dibayar') }}</td><td class="num">{{ $rp($o->dibayar) }}</td></tr>
</table>
<p>{{ __('shop::shop.checkout.pembayaran') }}: {{ __('shop::shop.checkout.metode.'.$o->metode_bayar) }}</p>
@if ($o->status === \App\Shop\Pesanan\Models\Order::MENUNGGU_BAYAR && $rekening)
    <p>{{ __('shop::shop.pesanan.cara_bayar') }}:<br>@foreach ($rekening as $r){{ $r }}<br>@endforeach</p>
@endif
</body>
</html>
