@if (theme_option('show_announcement_bar') && filled(theme_option('announcement')))
    <div class="tk-announcement" role="note">{{ theme_option('announcement') }}</div>
@endif
<header class="tk-header">
    <div class="tk-container tk-header-inner">
        <form method="get" action="{{ $toko['tautan']['cari'] }}" role="search" class="tk-search">
            <button type="submit" aria-label="{{ __('shop::shop.situs.cari') }}">@include('theme::partials.icon', ['i' => 'search'])</button>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('shop::shop.situs.cari_placeholder') }}" aria-label="{{ __('shop::shop.situs.cari') }}">
        </form>
        @include('theme::partials.brand')
        <div class="tk-header-end">
            <x-dk::locale-links class="tk-locales" />
            @include('theme::partials.actions')
        </div>
    </div>
    @include('theme::partials.nav')
</header>
