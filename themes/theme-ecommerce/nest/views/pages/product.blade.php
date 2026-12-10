@extends(theme_layout($layout ?? null, 'product'))

@section('content')
    <nav class="tk-crumbs" aria-label="{{ __('shop::shop.situs.breadcrumb') }}">
        <ol>
            <li><a href="{{ $toko['tautan']['beranda'] }}">{{ __('shop::shop.situs.beranda') }}</a></li>
            @if ($produk['kategori'])
                <li><a href="{{ $produk['kategori'][0]['url'] }}">{{ $produk['kategori'][0]['nama'] }}</a></li>
            @else
                <li><a href="{{ $toko['tautan']['produk'] }}">{{ __('shop::shop.situs.produk') }}</a></li>
            @endif
            <li aria-current="page">{{ $produk['nama'] }}</li>
        </ol>
    </nav>

    <div class="tk-product">
        <div class="tk-gallery">
            @if ($produk['galeri'])
                <div class="tk-gallery-main">
                    @foreach ($produk['galeri'] as $g)
                        <img src="{{ $g }}" id="tk-g{{ $loop->index }}" alt="{{ $loop->first ? $produk['nama'] : '' }}" @unless ($loop->first) loading="lazy" @endunless width="720" height="720">
                    @endforeach
                </div>
                @if (count($produk['galeri']) > 1)
                    <ul class="tk-thumbs">
                        @foreach ($produk['galeri'] as $g)
                            <li><a href="#tk-g{{ $loop->index }}"><img src="{{ $g }}" alt="" loading="lazy" width="80" height="80"></a></li>
                        @endforeach
                    </ul>
                @endif
            @else
                <div class="tk-gallery-main"><span class="tk-card-placeholder">@include('theme::partials.icon', ['i' => 'image'])</span></div>
            @endif
            @if ($produk['diskon'])<span class="tk-badge tk-badge-sale">{{ __('shop::shop.situs.diskon_badge', ['n' => $produk['diskon']]) }}</span>@endif
        </div>

        <div class="tk-buy">
            @if ($produk['merek'])<p class="tk-card-brand">{{ $produk['merek'] }}</p>@endif
            <h1 class="tk-product-title">{{ $produk['nama'] }}</h1>
            <p class="tk-price tk-price-lg" data-harga>
                <span class="tk-price-now">{{ $produk['harga'] }}</span>
                @if ($produk['harga_coret'])<s class="tk-price-old">{{ $produk['harga_coret'] }}</s>@endif
            </p>
            <p @class(['tk-stock', 'tk-stock-out' => ! $produk['tersedia']])>{{ $produk['tersedia'] ? __('shop::shop.situs.tersedia') : __('shop::shop.situs.habis') }}</p>
            @if ($produk['ringkasan'])<p class="tk-lead">{{ $produk['ringkasan'] }}</p>@endif
            @if ($produk['digital'])<p class="tk-note">@include('theme::partials.icon', ['i' => 'download']){{ __('shop::shop.situs.digital') }}</p>@endif

            @include('theme::partials.flash')

            <form method="post" action="{{ $aksi }}" class="tk-buy-form" data-tambah-keranjang>
                @csrf
                @if (count($varian) > 1)
                    <fieldset class="tk-variants">
                        <legend>{{ __('shop::shop.situs.pilih_varian') }}</legend>
                        @foreach ($varian as $v)
                            <label @class(['tk-variant', 'tk-variant-off' => ! $v['tersedia']])>
                                <input type="radio" name="variant_id" value="{{ $v['id'] }}" required @disabled(! $v['tersedia']) @checked((int) old('variant_id') === $v['id'])>
                                <span class="tk-variant-label">{{ $v['label'] }}</span>
                                <span class="tk-variant-price">{{ $v['harga'] }}@if ($v['harga_coret']) <s>{{ $v['harga_coret'] }}</s>@endif</span>
                                @if (! $v['tersedia'])
                                    <span class="tk-variant-stock">{{ __('shop::shop.situs.habis') }}</span>
                                @elseif ($v['stok'] !== null && $v['stok'] <= 5)
                                    <span class="tk-variant-stock">{{ __('shop::shop.situs.stok_sisa', ['n' => $v['stok']]) }}</span>
                                @endif
                            </label>
                        @endforeach
                    </fieldset>
                @elseif (count($varian) === 1)
                    <input type="hidden" name="variant_id" value="{{ $varian[0]['id'] }}">
                    @if ($varian[0]['stok'] !== null && $varian[0]['stok'] <= 5 && $varian[0]['tersedia'])
                        <p class="tk-variant-stock">{{ __('shop::shop.situs.stok_sisa', ['n' => $varian[0]['stok']]) }}</p>
                    @endif
                @endif
                <div class="tk-buy-row">
                    @unless ($produk['digital'])
                        <label class="tk-qty">
                            <span>{{ __('shop::shop.situs.jumlah') }}</span>
                            <input type="number" name="qty" value="{{ old('qty', 1) }}" min="1" max="999">
                        </label>
                    @endunless
                    <button type="submit" class="tk-btn tk-btn-primary tk-btn-lg" @disabled(! $produk['tersedia'])>@include('theme::partials.icon', ['i' => 'cart']){{ __('shop::shop.situs.tambah_keranjang') }}</button>
                </div>
            </form>

            @if ($wishlist['aksi'])
                <form method="post" action="{{ $wishlist['aksi'] }}" class="tk-wish" data-wishlist-form>
                    @csrf
                    <button type="submit" @class(['tk-btn', 'tk-btn-ghost', 'tk-wish-on' => $wishlist['aktif']]) aria-pressed="{{ $wishlist['aktif'] ? 'true' : 'false' }}">@include('theme::partials.icon', ['i' => 'heart']){{ $wishlist['aktif'] ? __('shop::shop.wishlist.hapus') : __('shop::shop.wishlist.simpan') }}</button>
                </form>
            @else
                <a href="{{ $wishlist['masuk'] }}" class="tk-btn tk-btn-ghost tk-wish" data-wishlist-masuk>@include('theme::partials.icon', ['i' => 'heart']){{ __('shop::shop.wishlist.simpan') }}</a>
            @endif

            <dl class="tk-meta">
                @if (count($varian) === 1 && $varian[0]['sku'])
                    <dt>{{ __('shop::shop.situs.sku') }}</dt><dd dir="ltr">{{ $varian[0]['sku'] }}</dd>
                @endif
                @if ($produk['kategori'])
                    <dt>{{ __('shop::shop.situs.kategori') }}</dt>
                    <dd>@foreach ($produk['kategori'] as $k)<a href="{{ $k['url'] }}">{{ $k['nama'] }}</a>@unless ($loop->last), @endunless @endforeach</dd>
                @endif
            </dl>

            @if ($toko['whatsapp_url'])
                <a href="{{ $toko['whatsapp_url'] }}?text={{ rawurlencode($produk['nama'].' — '.$produk['url']) }}" class="tk-btn tk-btn-wa" target="_blank" rel="noopener">@include('theme::partials.icon', ['i' => 'chat']){{ __('shop::shop.situs.hubungi_wa') }}</a>
            @endif
        </div>
    </div>

    @if ((string) $produk['deskripsi'] !== '')
        <section class="tk-section tk-desc" aria-labelledby="tk-deskripsi">
            <h2 id="tk-deskripsi">{{ __('shop::shop.situs.deskripsi') }}</h2>
            <div class="tk-prose">{{ $produk['deskripsi'] }}</div>
        </section>
    @endif

    @if ($terkait)
        <section class="tk-section" aria-labelledby="tk-terkait">
            <div class="tk-section-head"><h2 id="tk-terkait">{{ __('shop::shop.situs.terkait') }}</h2></div>
            <div class="tk-grid">
                @foreach ($terkait as $p)
                    @include('theme::partials.product-card', ['p' => $p])
                @endforeach
            </div>
        </section>
    @endif
@endsection
