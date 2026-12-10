@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    <section class="bl-hero">
        <div class="bl-hero-copy">
            @if ($intro ?? null)<p class="bl-intro">{{ $intro }}</p>@endif
            <h1 class="tk-hero-title">{{ theme_option('hero_judul') ?: __('shop::shop.situs.hero_judul') }}</h1>
            <p class="tk-hero-tagline">{{ theme_option('hero_tagline') ?: __('shop::shop.situs.hero_tagline') }}</p>
            <div class="tk-hero-cta">
                <a href="{{ $tautan['produk'] }}" class="tk-btn tk-btn-primary tk-btn-lg">{{ __('shop::shop.situs.belanja_sekarang') }} <span class="tk-flip">@include('theme::partials.icon', ['i' => 'arrow'])</span></a>
                <a href="{{ $toko['tautan']['cek_pesanan'] }}" class="tk-btn tk-btn-ghost tk-btn-lg">{{ __('shop::shop.situs.cek_pesanan') }}</a>
            </div>
        </div>
        @if ($hero = theme_option('hero_image'))
            <div class="bl-arch"><img src="{{ $hero }}" alt=""></div>
        @else
            @foreach (array_slice(array_values(array_merge($unggulan ?? [], $terbaru ?? [])), 0, 1) as $f)
                <a href="{{ $f['url'] }}" class="bl-arch" aria-label="{{ $f['nama'] }}">
                    @if ($f['gambar'])<img src="{{ $f['gambar'] }}" alt="">@else<span class="bl-arch-ph">@include('theme::partials.icon', ['i' => 'image'])</span>@endif
                    <span class="bl-dot"><small>{{ $f['merek'] ?: $f['nama'] }}</small><strong>{{ $f['harga'] }}</strong></span>
                </a>
            @endforeach
        @endif
    </section>

    @if (theme_option('show_keunggulan', true))
        <ul class="bl-perks">
            <li>@include('theme::partials.icon', ['i' => 'shield']){{ __('shop::shop.situs.keunggulan_1') }}</li>
            <li>@include('theme::partials.icon', ['i' => 'truck']){{ __('shop::shop.situs.keunggulan_2') }}</li>
            <li>@include('theme::partials.icon', ['i' => 'clock']){{ __('shop::shop.situs.keunggulan_3') }}</li>
        </ul>
    @endif

    @if ($kategori)
        <section class="tk-section" aria-labelledby="tk-kategori">
            <div class="tk-section-head"><h2 id="tk-kategori">{{ __('shop::shop.situs.kategori') }}</h2></div>
            <ul class="bl-cats" data-home-kategori>
                @foreach ($kategori as $k)
                    <li>
                        <a href="{{ $k['url'] }}" class="bl-cat">
                            @if ($k['gambar'])
                                <img src="{{ $k['gambar'] }}" alt="" loading="lazy" width="96" height="96">
                            @else
                                <span class="bl-cat-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($k['nama'], 0, 1)) }}</span>
                            @endif
                            <span class="bl-cat-text"><strong>{{ $k['nama'] }}</strong><small>{{ __('shop::shop.situs.jumlah_produk', ['n' => $k['jumlah']]) }}</small></span>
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
