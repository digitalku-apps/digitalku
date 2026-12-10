<div class="tk-actions">
    @if ($toko['pelanggan'])
        <a href="{{ $toko['tautan']['akun'] }}" class="tk-action" title="{{ __('shop::shop.situs.akun_saya') }}">
            @include('theme::partials.icon', ['i' => 'user'])<span class="tk-action-label">{{ __('shop::shop.situs.halo', ['nama' => \Illuminate\Support\Str::limit($toko['pelanggan'], 14)]) }}</span>
        </a>
    @else
        <a href="{{ $toko['tautan']['masuk'] }}" class="tk-action">
            @include('theme::partials.icon', ['i' => 'user'])<span class="tk-action-label">{{ __('shop::shop.situs.masuk') }}</span>
        </a>
    @endif
    @if ($toko['pelanggan'])
        <a href="{{ $toko['tautan']['wishlist'] }}" class="tk-action tk-cart" title="{{ __('shop::shop.akun.menu.wishlist') }}">
            @include('theme::partials.icon', ['i' => 'heart'])<span class="tk-action-label">{{ __('shop::shop.akun.menu.wishlist') }}</span>
            @if ($toko['wishlist'] > 0)<span class="tk-cart-count tk-wish-count">{{ $toko['wishlist'] }}</span>@endif
        </a>
    @endif
    <a href="{{ $toko['tautan']['keranjang'] }}" class="tk-action tk-cart" data-keranjang-jumlah="{{ $toko['keranjang'] }}">
        @include('theme::partials.icon', ['i' => 'cart'])<span class="tk-action-label">{{ __('shop::shop.situs.keranjang') }}</span>
        @if ($toko['keranjang'] > 0)<span class="tk-cart-count">{{ $toko['keranjang'] > 99 ? '99+' : $toko['keranjang'] }}</span>@endif
    </a>
</div>
