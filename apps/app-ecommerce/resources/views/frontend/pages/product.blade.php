{{-- Fallback product page (theme contract: theme::pages.product).
     Vars: $toko, $produk (product card + deskripsi (sanitized HtmlString), galeri (list of URLs, main image first), digital, kategori: list of {nama, url}),
     $varian: list of {id, label, sku, harga, harga_coret, tersedia, stok|null}, $terkait (list of product cards), $aksi (POST variant_id, qty),
     $wishlist {aktif, aksi|null (POST toggles; null for guests), masuk (login URL for guests)}. --}}
@extends(theme_layout($layout ?? null, 'product'))

@section('content')
    <h1>{{ $produk['nama'] }}</h1>
    @foreach ($produk['galeri'] ?: array_filter([$produk['gambar']]) as $g)<img src="{{ $g }}" alt="" width="240">@endforeach
    <p data-harga>{{ $produk['harga'] }}</p>
    @if ($produk['merek'])<p>{{ $produk['merek'] }}</p>@endif
    @if ($produk['ringkasan'])<p>{{ $produk['ringkasan'] }}</p>@endif

    @if ($errors->any())<div role="alert"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
    <form method="post" action="{{ $aksi }}" data-tambah-keranjang>
        @csrf
        @if (count($varian) > 1)
            <p><label>{{ __('shop::shop.situs.pilih_varian') }}<br>
                <select name="variant_id" required>
                    @foreach ($varian as $v)
                        <option value="{{ $v['id'] }}" @disabled(! $v['tersedia'])>{{ $v['label'] }} — {{ $v['harga'] }}@unless ($v['tersedia']) ({{ __('shop::shop.situs.habis') }})@endunless</option>
                    @endforeach
                </select></label></p>
        @elseif (count($varian) === 1)
            <input type="hidden" name="variant_id" value="{{ $varian[0]['id'] }}">
            @if ($varian[0]['harga_coret'])<p><s>{{ $varian[0]['harga_coret'] }}</s></p>@endif
        @endif
        @unless ($produk['digital'])
            <p><label>{{ __('shop::shop.keranjang.qty') }} <input type="number" name="qty" value="1" min="1" max="999"></label></p>
        @endunless
        <p><button type="submit" @disabled(! $produk['tersedia'])>{{ __('shop::shop.situs.tambah_keranjang') }}</button></p>
    </form>

    @if ($wishlist['aksi'])
        <form method="post" action="{{ $wishlist['aksi'] }}" data-wishlist-form>@csrf <button type="submit">{{ $wishlist['aktif'] ? __('shop::shop.wishlist.hapus') : __('shop::shop.wishlist.simpan') }}</button></form>
    @else
        <p><a href="{{ $wishlist['masuk'] }}" data-wishlist-masuk>{{ __('shop::shop.wishlist.simpan') }}</a></p>
    @endif

    @if ((string) $produk['deskripsi'] !== '')<div>{{ $produk['deskripsi'] }}</div>@endif
@endsection
