@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    <section class="tk-hero tk-bleed">
        <div class="tk-container tk-hero-inner">
            <div class="tk-hero-text">
                @if ($intro ?? null)<p class="tk-eyebrow">{{ $intro }}</p>@endif
                <h1 class="tk-hero-title">{{ theme_option('hero_judul') ?: __('shop::shop.situs.hero_judul') }}</h1>
                <p class="tk-hero-tagline">{{ theme_option('hero_tagline') ?: __('shop::shop.situs.hero_tagline') }}</p>
                <div class="tk-hero-cta">
                    <a href="{{ $tautan['produk'] }}" class="tk-btn tk-btn-primary">{{ __('shop::shop.situs.belanja_sekarang') }} <span class="tk-flip">@include('theme::partials.icon', ['i' => 'arrow'])</span></a>
                    <a href="{{ $toko['tautan']['cek_pesanan'] }}" class="tk-btn tk-btn-ghost">{{ __('shop::shop.situs.cek_pesanan') }}</a>
                </div>
            </div>
            @if ($hero = theme_option('hero_image'))
                <img src="{{ $hero }}" alt="" class="tk-hero-image">
            @endif
        </div>
    </section>

    @if (theme_option('show_keunggulan', true))
        <ul class="tk-perks">
            <li>@include('theme::partials.icon', ['i' => 'shield']){{ __('shop::shop.situs.keunggulan_1') }}</li>
            <li>@include('theme::partials.icon', ['i' => 'truck']){{ __('shop::shop.situs.keunggulan_2') }}</li>
            <li>@include('theme::partials.icon', ['i' => 'clock']){{ __('shop::shop.situs.keunggulan_3') }}</li>
        </ul>
    @endif

    @if ($kategori)
        <section class="tk-section" aria-labelledby="tk-kategori">
            <div class="tk-section-head">
                <h2 id="tk-kategori">{{ __('shop::shop.situs.kategori') }}</h2>
            </div>
            <ul class="tk-cats" data-home-kategori>
                @foreach ($kategori as $k)
                    <li>
                        <a href="{{ $k['url'] }}" class="tk-cat">
                            @if ($k['gambar'])
                                <img src="{{ $k['gambar'] }}" alt="" loading="lazy" width="96" height="96">
                            @else
                                <span class="tk-cat-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($k['nama'], 0, 1)) }}</span>
                            @endif
                            <span class="tk-cat-name">{{ $k['nama'] }}</span>
                            <span class="tk-cat-count">{{ __('shop::shop.situs.jumlah_produk', ['n' => $k['jumlah']]) }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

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
@endsection
