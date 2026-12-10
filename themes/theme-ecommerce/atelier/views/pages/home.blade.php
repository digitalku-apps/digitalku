@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    <section class="at-hero">
        <div class="at-hero-copy">
            @if ($intro ?? null)<p class="at-intro">{{ $intro }}</p>@endif
            <h1 class="tk-hero-title">{{ theme_option('hero_judul') ?: __('shop::shop.situs.hero_judul') }}</h1>
            <p class="tk-hero-tagline">{{ theme_option('hero_tagline') ?: __('shop::shop.situs.hero_tagline') }}</p>
            <div class="tk-hero-cta">
                <a href="{{ $tautan['produk'] }}" class="tk-btn tk-btn-primary">{{ __('shop::shop.situs.belanja_sekarang') }} <span class="tk-flip">@include('theme::partials.icon', ['i' => 'arrow'])</span></a>
                <a href="{{ $toko['tautan']['cek_pesanan'] }}" class="at-textlink">{{ __('shop::shop.situs.cek_pesanan') }}</a>
            </div>
        </div>
        @if ($hero = theme_option('hero_image'))
            <figure class="at-hero-figure"><img src="{{ $hero }}" alt=""></figure>
        @else
            @foreach (array_slice(array_values(array_merge($unggulan ?? [], $terbaru ?? [])), 0, 1) as $f)
                <a href="{{ $f['url'] }}" class="at-hero-figure">
                    @if ($f['gambar'])<img src="{{ $f['gambar'] }}" alt="">@else<span class="at-hero-ph">@include('theme::partials.icon', ['i' => 'image'])</span>@endif
                    <figcaption><span>{{ $f['nama'] }}</span><strong>{{ $f['harga'] }}</strong></figcaption>
                </a>
            @endforeach
        @endif
    </section>

    @if (theme_option('show_keunggulan', true))
        <ul class="at-perks">
            <li>@include('theme::partials.icon', ['i' => 'shield']){{ __('shop::shop.situs.keunggulan_1') }}</li>
            <li>@include('theme::partials.icon', ['i' => 'truck']){{ __('shop::shop.situs.keunggulan_2') }}</li>
            <li>@include('theme::partials.icon', ['i' => 'clock']){{ __('shop::shop.situs.keunggulan_3') }}</li>
        </ul>
    @endif

    @if ($kategori)
        <section class="tk-section" aria-labelledby="tk-kategori">
            <div class="tk-section-head"><h2 id="tk-kategori">{{ __('shop::shop.situs.kategori') }}</h2></div>
            <ul class="at-index" data-home-kategori>
                @foreach ($kategori as $k)
                    <li>
                        <a href="{{ $k['url'] }}">
                            <span class="at-index-name">{{ $k['nama'] }}</span>
                            <span class="at-index-count">{{ __('shop::shop.situs.jumlah_produk', ['n' => $k['jumlah']]) }}</span>
                            <span class="at-index-go tk-flip">@include('theme::partials.icon', ['i' => 'arrow'])</span>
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
