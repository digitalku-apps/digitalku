<article class="tk-card" data-produk="{{ $p['id'] }}">
    <a href="{{ $p['url'] }}" class="tk-card-media" tabindex="-1" aria-hidden="true">
        @if ($p['gambar'])
            <img src="{{ $p['gambar'] }}" alt="" loading="lazy" width="480" height="480">
        @else
            <span class="tk-card-placeholder">@include('theme::partials.icon', ['i' => 'image'])</span>
        @endif
        @if ($p['diskon'])<span class="tk-badge tk-badge-sale">{{ __('shop::shop.situs.diskon_badge', ['n' => $p['diskon']]) }}</span>@endif
        @unless ($p['tersedia'])<span class="tk-badge tk-badge-out">{{ __('shop::shop.situs.habis') }}</span>@endunless
    </a>
    <div class="tk-card-body">
        @if ($p['merek'])<p class="tk-card-brand">{{ $p['merek'] }}</p>@endif
        <h3 class="tk-card-title"><a href="{{ $p['url'] }}">{{ $p['nama'] }}</a></h3>
        @if ($p['ringkasan'])<p class="vt-card-note">{{ $p['ringkasan'] }}</p>@endif
        <p class="tk-price">
            <span class="tk-price-now">{{ $p['harga'] }}</span>
            @if ($p['harga_coret'])<s class="tk-price-old">{{ $p['harga_coret'] }}</s>@endif
        </p>
    </div>
</article>
