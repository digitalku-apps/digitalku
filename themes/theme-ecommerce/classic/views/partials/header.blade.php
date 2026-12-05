@if (theme_option('show_announcement_bar') && filled(theme_option('announcement')))
    <div class="tk-announcement" role="note">{{ theme_option('announcement') }}</div>
@endif
<div class="tk-topbar">
    <div class="tk-container tk-topbar-inner">
        <div class="tk-topbar-start">
            @if ($toko['whatsapp_url'])
                <a href="{{ $toko['whatsapp_url'] }}" target="_blank" rel="noopener">@include('theme::partials.icon', ['i' => 'chat'])<span dir="ltr">{{ $toko['whatsapp'] }}</span></a>
            @elseif ($phone = setting('general.identity.phone'))
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}">@include('theme::partials.icon', ['i' => 'phone'])<span dir="ltr">{{ $phone }}</span></a>
            @endif
            <a href="{{ $toko['tautan']['cek_pesanan'] }}">@include('theme::partials.icon', ['i' => 'box']){{ __('shop::shop.situs.cek_pesanan') }}</a>
        </div>
        <x-dk::locale-links class="tk-locales" />
    </div>
</div>
<header class="tk-header">
    <div class="tk-container tk-header-inner">
        @include('theme::partials.brand')
        <form method="get" action="{{ $toko['tautan']['cari'] }}" role="search" class="tk-search">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('shop::shop.situs.cari_placeholder') }}" aria-label="{{ __('shop::shop.situs.cari') }}">
            <button type="submit" aria-label="{{ __('shop::shop.situs.cari') }}">@include('theme::partials.icon', ['i' => 'search'])</button>
        </form>
        @include('theme::partials.actions')
    </div>
    @include('theme::partials.nav')
</header>
