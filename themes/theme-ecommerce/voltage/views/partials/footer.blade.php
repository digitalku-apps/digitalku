<footer class="tk-footer">
    <div class="tk-container tk-footer-grid">
        <div class="tk-footer-id">
            @include('theme::partials.brand')
            @if ($address = setting('general.identity.address'))
                <p class="tk-footer-address">{{ $address }}</p>
            @endif
            <ul class="tk-footer-contact">
                @if ($phone = setting('general.identity.phone'))
                    <li>@include('theme::partials.icon', ['i' => 'phone'])<a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" dir="ltr">{{ $phone }}</a></li>
                @endif
                @if ($email = setting('general.identity.email'))
                    <li>@include('theme::partials.icon', ['i' => 'chat'])<a href="mailto:{{ $email }}">{{ $email }}</a></li>
                @endif
            </ul>
            @if ($toko['whatsapp_url'])
                <a href="{{ $toko['whatsapp_url'] }}" class="tk-btn tk-btn-wa" target="_blank" rel="noopener">@include('theme::partials.icon', ['i' => 'chat']){{ __('shop::shop.situs.hubungi_wa') }}</a>
            @endif
        </div>
        <nav aria-label="{{ __('shop::shop.situs.kategori') }}">
            <h2 class="tk-footer-title">{{ __('shop::shop.situs.kategori') }}</h2>
            <ul class="tk-footer-list">
                @foreach (array_slice($toko['kategori'], 0, 6) as $k)
                    <li><a href="{{ $k['url'] }}">{{ $k['nama'] }}</a></li>
                @endforeach
                <li><a href="{{ $toko['tautan']['produk'] }}">{{ __('shop::shop.situs.semua_produk') }}</a></li>
            </ul>
        </nav>
        <nav aria-label="{{ __('shop::shop.situs.layanan') }}">
            <h2 class="tk-footer-title">{{ __('shop::shop.situs.layanan') }}</h2>
            <ul class="tk-footer-list">
                <li><a href="{{ $toko['tautan']['cek_pesanan'] }}">{{ __('shop::shop.situs.cek_pesanan') }}</a></li>
                @if ($toko['pelanggan'])
                    <li><a href="{{ $toko['tautan']['akun'] }}">{{ __('shop::shop.situs.akun_saya') }}</a></li>
                    <li><a href="{{ $toko['tautan']['pesanan'] }}">{{ __('shop::shop.situs.pesanan_saya') }}</a></li>
                @else
                    <li><a href="{{ $toko['tautan']['masuk'] }}">{{ __('shop::shop.situs.masuk') }}</a></li>
                    <li><a href="{{ $toko['tautan']['daftar'] }}">{{ __('shop::shop.situs.daftar') }}</a></li>
                @endif
                <li><a href="{{ $toko['tautan']['keranjang'] }}">{{ __('shop::shop.situs.keranjang') }}</a></li>
            </ul>
        </nav>
        @if (! empty(menu('footer')))
            <nav aria-label="{{ __('shop::shop.situs.tautan') }}">
                <h2 class="tk-footer-title">{{ __('shop::shop.situs.tautan') }}</h2>
                <ul class="tk-footer-list">
                    @foreach (menu('footer') as $item)
                        <li><a href="{{ $item['url'] }}" @if ($item['target']) target="{{ $item['target'] }}" @endif>{{ $item['label'] }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif
    </div>
    <div class="tk-footer-bottom">
        <div class="tk-container tk-footer-bottom-inner">
            <p>&copy; {{ now()->year }} {{ $toko['nama'] }}</p>
            <x-dk::credit class="tk-credit" />
        </div>
    </div>
</footer>
