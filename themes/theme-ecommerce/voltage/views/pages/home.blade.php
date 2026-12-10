@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    <section class="vt-hero">
        <div class="vt-hero-copy">
            @if ($intro ?? null)<p class="vt-intro">{{ $intro }}</p>@endif
            <h1 class="tk-hero-title">{{ theme_option('hero_judul') ?: __('shop::shop.situs.hero_judul') }}</h1>
            <p class="tk-hero-tagline">{{ theme_option('hero_tagline') ?: __('shop::shop.situs.hero_tagline') }}</p>
            <div class="tk-hero-cta">
                <a href="{{ $tautan['produk'] }}" class="tk-btn tk-btn-primary tk-btn-lg">{{ __('shop::shop.situs.belanja_sekarang') }} <span class="tk-flip">@include('theme::partials.icon', ['i' => 'arrow'])</span></a>
                <a href="{{ $toko['tautan']['cek_pesanan'] }}" class="tk-btn tk-btn-ghost tk-btn-lg">{{ __('shop::shop.situs.cek_pesanan') }}</a>
            </div>
        </div>
        @if ($hero = theme_option('hero_image'))
            <div class="vt-spot"><img src="{{ $hero }}" alt="" class="vt-spot-img"></div>
        @else
            @foreach (array_slice(array_values(array_merge($unggulan ?? [], $terbaru ?? [])), 0, 1) as $f)
                <a href="{{ $f['url'] }}" class="vt-spot">
                    <span class="vt-spot-stage">
                        @if ($f['gambar'])<img src="{{ $f['gambar'] }}" alt="" class="vt-spot-img">@else<span class="vt-spot-ph">@include('theme::partials.icon', ['i' => 'image'])</span>@endif
                        @if ($f['diskon'])<span class="tk-badge tk-badge-sale">{{ __('shop::shop.situs.diskon_badge', ['n' => $f['diskon']]) }}</span>@endif
                    </span>
                    <span class="vt-spot-info">
                        @if ($f['merek'])<span class="vt-spot-brand">{{ $f['merek'] }}</span>@endif
                        <strong class="vt-spot-name">{{ $f['nama'] }}</strong>
                        <span class="vt-spot-price">{{ $f['harga'] }}@if ($f['harga_coret'])<s>{{ $f['harga_coret'] }}</s>@endif</span>
                    </span>
                </a>
            @endforeach
        @endif
    </section>

    @if (theme_option('show_keunggulan', true))
        <ul class="vt-perks">
            <li>@include('theme::partials.icon', ['i' => 'shield']){{ __('shop::shop.situs.keunggulan_1') }}</li>
            <li>@include('theme::partials.icon', ['i' => 'truck']){{ __('shop::shop.situs.keunggulan_2') }}</li>
            <li>@include('theme::partials.icon', ['i' => 'clock']){{ __('shop::shop.situs.keunggulan_3') }}</li>
        </ul>
    @endif

    @if ($kategori)
        <section class="tk-section vt-cats-section" aria-labelledby="tk-kategori">
            <h2 id="tk-kategori" class="tk-sr">{{ __('shop::shop.situs.kategori') }}</h2>
            <ul class="vt-cats" data-home-kategori>
                @foreach ($kategori as $k)
                    <li><a href="{{ $k['url'] }}" class="vt-cat">{{ $k['nama'] }}<span class="vt-cat-count">{{ $k['jumlah'] }}</span></a></li>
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
