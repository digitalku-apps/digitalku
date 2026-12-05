{{-- Thermal receipt (58/80 mm) printed from the browser's print dialog. --}}
@php
    $rp = fn ($n) => \App\Shop\Support\Rupiah::format((int) $n);
    $lebar = (int) setting('toko.kasir.struk_lebar', 58) === 80 ? 80 : 58;
    $tz = (string) setting('general.regional.timezone', config('app.timezone'));
@endphp
<x-dk::layouts.blank :title="$o->nomor">
    <style>
        @page { size: {{ $lebar }}mm auto; margin: 0; }
        body { background: #fff; }
        .struk { width: {{ $lebar - 6 }}mm; margin: 0 auto; padding: 3mm 0; font: 11px/1.35 ui-monospace, Menlo, Consolas, monospace; color: #000; }
        .struk table { width: 100%; border-collapse: collapse; }
        .struk td { padding: 0; vertical-align: top; }
        .struk .r { text-align: right; white-space: nowrap; }
        .struk .c { text-align: center; }
        .struk hr { border: 0; border-top: 1px dashed #000; margin: 4px 0; }
        @media print { .no-print { display: none; } .dk-credit { font-size: 9px; } }
    </style>
    <div class="struk" data-struk>
        @if ($kop['logo'] && (bool) setting('toko.kasir.struk_logo', true))<p class="c"><img src="{{ $kop['logo'] }}" alt="" style="max-height:40px;margin:0 auto"></p>@endif
        <p class="c"><strong>{{ $kop['name'] }}</strong></p>
        @if ($kop['address'])<p class="c">{{ $kop['address'] }}</p>@endif
        @if ($kop['contact'])<p class="c">{{ $kop['contact'] }}</p>@endif
        @if (filled(setting('toko.kasir.struk_header')))<p class="c">{!! nl2br(e((string) setting('toko.kasir.struk_header'))) !!}</p>@endif
        <hr>
        <p>{{ $o->nomor }}<br>{{ $o->created_at->timezone($tz)->format('d/m/Y H:i') }} · {{ $o->user?->name }}@if ($o->customer)<br>{{ $o->customer->nama }}@endif</p>
        <hr>
        <table>
            @foreach ($o->items as $i)
                <tr><td colspan="2">{{ $i->nama }}@if ($i->varian) ({{ $i->varian }})@endif</td></tr>
                <tr><td>&nbsp;{{ $i->qty }} × {{ $rp($i->harga) }}</td><td class="r">{{ $rp($i->harga * $i->qty) }}</td></tr>
                @if ($i->diskon > 0)<tr><td>&nbsp;{{ __('shop::shop.pesanan.diskon') }}</td><td class="r">−{{ $rp($i->diskon) }}</td></tr>@endif
                @if ($i->qty_retur > 0)<tr><td>&nbsp;{{ __('shop::shop.kasir.diretur', ['qty' => $i->qty_retur]) }}</td><td></td></tr>@endif
            @endforeach
        </table>
        <hr>
        <table>
            <tr><td>{{ __('shop::shop.keranjang.subtotal') }}</td><td class="r">{{ $rp($o->subtotal) }}</td></tr>
            @php($diskonTotal = $o->diskon - (int) $o->items->sum('diskon'))
            @if ($diskonTotal > 0)<tr><td>{{ __('shop::shop.pesanan.diskon') }}</td><td class="r">−{{ $rp($diskonTotal) }}</td></tr>@endif
            @if ($o->pajak > 0)<tr><td>{{ $o->pajakLabel() }}</td><td class="r">{{ $rp($o->pajak) }}</td></tr>@endif
            <tr><td><strong>{{ __('shop::shop.checkout.total') }}</strong></td><td class="r"><strong>{{ $rp($o->total) }}</strong></td></tr>
            @foreach ($o->payments as $p)
                <tr><td>{{ __('shop::shop.checkout.metode.'.$p->metode) }}@if ($p->referensi) {{ $p->referensi }}@endif</td><td class="r">{{ $rp($p->jumlah) }}</td></tr>
            @endforeach
            @if ($o->kembalian > 0)<tr><td>{{ __('shop::shop.kasir.kembalian') }}</td><td class="r">{{ $rp($o->kembalian) }}</td></tr>@endif
        </table>
        @foreach ($o->returns as $r)
            <hr><p>{{ $r->nomor }} · {{ __('shop::shop.kasir.retur') }} −{{ $rp($r->total) }}</p>
        @endforeach
        <hr>
        <p class="c">{!! nl2br(e((string) setting('toko.kasir.struk_footer', __('shop::shop.kasir.struk_footer_default')))) !!}</p>
        <p class="no-print c" style="margin-top:8px"><button type="button" onclick="window.print()" style="border:1px solid #999;padding:4px 10px;border-radius:6px">{{ __('shop::shop.kasir.cetak') }}</button></p>
    </div>
    @if ($cetak)<script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>@endif
</x-dk::layouts.blank>
