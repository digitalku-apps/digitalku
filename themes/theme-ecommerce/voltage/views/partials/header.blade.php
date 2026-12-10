@if (theme_option('show_announcement_bar') && filled(theme_option('announcement')))
    <div class="tk-announcement" role="note">{{ theme_option('announcement') }}</div>
@endif
<header class="tk-header">
    <div class="vt-bar">
        <div class="tk-container tk-header-inner">
            @include('theme::partials.brand')
            <form method="get" action="{{ $toko['tautan']['cari'] }}" role="search" class="tk-search">
                <span class="vt-search-icon" aria-hidden="true">@include('theme::partials.icon', ['i' => 'search'])</span>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('shop::shop.situs.cari_placeholder') }}" aria-label="{{ __('shop::shop.situs.cari') }}">
                <button type="submit">{{ __('shop::shop.situs.cari') }}</button>
            </form>
            <x-dk::locale-links class="tk-locales" />
            @include('theme::partials.actions')
        </div>
    </div>
    @include('theme::partials.nav')
</header>
