<header class="nw-header">
    <div class="nw-container nw-header-inner">
        <div class="nw-brand-wrap">
            @include('theme::partials.brand')
            @if ($portal['tagline'])<p class="nw-tagline">{{ $portal['tagline'] }}</p>@endif
        </div>
        <div class="nw-header-tools">
            <form method="get" action="{{ $portal['tautan']['cari'] }}" role="search" class="nw-search">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('news::news.situs.cari_placeholder') }}" aria-label="{{ __('news::news.situs.cari') }}" minlength="2">
                <button type="submit" aria-label="{{ __('news::news.situs.cari') }}">@include('theme::partials.icon', ['i' => 'search'])</button>
            </form>
            <x-dk::locale-links class="nw-locales" />
        </div>
    </div>
    <div class="nw-container">@include('theme::partials.nav')</div>
    <div class="nw-container nw-ad-header"><x-news::iklan posisi="header" /></div>
</header>
@if ($portal['breaking'] && theme_option('show_breaking', true))
    <div class="nw-container">
        <div class="nw-breaking" data-portal-breaking>
            <strong class="nw-breaking-label">{{ __('news::news.situs.breaking') }}</strong>
            <div class="nw-breaking-list">@foreach ($portal['breaking'] as $b)<a href="{{ $b['url'] }}">{{ $b['judul'] }}</a>@endforeach</div>
        </div>
    </div>
@endif
