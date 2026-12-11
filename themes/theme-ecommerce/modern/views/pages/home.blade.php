@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    <section class="tk-promo" data-home-hero>
        @if ($hero = theme_option('hero_image'))
            <img src="{{ $hero }}" alt="" class="tk-promo-img">
        @endif
        <div class="tk-promo-copy">
            @if ($intro ?? null)<p class="tk-promo-eyebrow">{{ $intro }}</p>@endif
            <h1 class="tk-promo-title">{{ theme_option('hero_judul') ?: __('shop::shop.situs.hero_judul') }}</h1>
            <p class="tk-promo-text">{{ theme_option('hero_tagline') ?: __('shop::shop.situs.hero_tagline') }}</p>
        </div>
        <div class="tk-promo-cta">
            <a href="{{ $tautan['produk'] }}" class="tk-btn tk-btn-light">{{ __('shop::shop.situs.belanja_sekarang') }} <span class="tk-flip">@include('theme::partials.icon', ['i' => 'arrow'])</span></a>
            <a href="{{ $toko['tautan']['cek_pesanan'] }}" class="tk-promo-link">{{ __('shop::shop.situs.cek_pesanan') }}</a>
        </div>
    </section>

    @if (theme_option('show_keunggulan', true))
        <ul class="tk-perks tk-perks-compact">
            <li>@include('theme::partials.icon', ['i' => 'shield']){{ __('shop::shop.situs.keunggulan_1') }}</li>
            <li>@include('theme::partials.icon', ['i' => 'truck']){{ __('shop::shop.situs.keunggulan_2') }}</li>
            <li>@include('theme::partials.icon', ['i' => 'clock']){{ __('shop::shop.situs.keunggulan_3') }}</li>
        </ul>
    @endif

    <div @class(['tk-shop', 'tk-shop-nosidebar' => ! $kategori || theme_option('kategori_posisi', 'right') === 'none', 'tk-shop-right' => $kategori && theme_option('kategori_posisi', 'right') === 'right'])>
        @if ($kategori && theme_option('kategori_posisi', 'right') !== 'none')
            <aside class="tk-hside" aria-labelledby="tk-kategori">
                <h2 id="tk-kategori" class="tk-hcat-title">{{ __('shop::shop.situs.kategori') }}</h2>
                <ul class="tk-hcats" data-home-kategori>
                    @foreach ($kategori as $k)
                        <li>
                            <a href="{{ $k['url'] }}" class="tk-hcat">
                                @if ($k['gambar'])
                                    <img src="{{ $k['gambar'] }}" alt="" loading="lazy" width="40" height="40">
                                @else
                                    <span class="tk-hcat-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($k['nama'], 0, 1)) }}</span>
                                @endif
                                <span class="tk-hcat-name">{{ $k['nama'] }}</span>
                                <span class="tk-hcat-count">{{ $k['jumlah'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </aside>
        @endif

        <div class="tk-shop-main">
            @foreach (['unggulan' => $unggulan, 'terbaru' => $terbaru] as $judul => $daftar)
                @if ($daftar)
                    <section class="tk-section" aria-labelledby="tk-{{ $judul }}">
                        <div class="tk-section-head">
                            <h2 id="tk-{{ $judul }}">{{ __('shop::shop.situs.'.$judul) }}</h2>
                            <a href="{{ $tautan['produk'] }}" class="tk-more">{{ __('shop::shop.situs.lihat_semua') }} <span class="tk-flip">@include('theme::partials.icon', ['i' => 'arrow'])</span></a>
                        </div>
                        <div class="tk-grid" data-home-{{ $judul }}>
                            @foreach ($daftar as $p)
                                @include('theme::partials.product-card', ['p' => $p])
                            @endforeach
                        </div>
                    </section>
                @endif
            @endforeach

            @if (! $unggulan && ! $terbaru)
                <p class="tk-empty">{{ __('shop::shop.situs.produk_kosong') }}</p>
            @endif
        </div>
    </div>
@endsection
