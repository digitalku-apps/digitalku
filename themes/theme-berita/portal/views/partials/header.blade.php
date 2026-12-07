<div class="nw-topbar">
    <div class="nw-container nw-topbar-inner">
        @if (theme_option('show_tanggal', true))<span class="nw-date">{{ $portal['tanggal'] }}</span>@endif
        <nav class="nw-toplinks" aria-label="{{ __('news::news.situs.tautan') }}">
            <a href="{{ $portal['tautan']['indeks'] }}">{{ __('news::news.situs.indeks') }}</a>
            <a href="{{ $portal['tautan']['kontak'] }}">{{ __('news::news.kontak.title') }}</a>
            <a href="{{ $portal['tautan']['rss'] }}">@include('theme::partials.icon', ['i' => 'rss'])RSS</a>
        </nav>
        <x-dk::locale-links class="nw-locales" />
    </div>
</div>
<header class="nw-header">
    <div class="nw-container nw-header-inner">
        <div class="nw-brand-wrap">
            @include('theme::partials.brand')
            @if ($portal['tagline'])<p class="nw-tagline">{{ $portal['tagline'] }}</p>@endif
        </div>
        <form method="get" action="{{ $portal['tautan']['cari'] }}" role="search" class="nw-search">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('news::news.situs.cari_placeholder') }}" aria-label="{{ __('news::news.situs.cari') }}" minlength="2">
            <button type="submit" aria-label="{{ __('news::news.situs.cari') }}">@include('theme::partials.icon', ['i' => 'search'])</button>
        </form>
    </div>
    <div class="nw-container nw-ad-header"><x-news::iklan posisi="header" /></div>
    @include('theme::partials.nav')
</header>
@if ($portal['breaking'] && theme_option('show_breaking', true))
    <div class="nw-breaking" data-portal-breaking>
        <div class="nw-container nw-breaking-inner">
            <strong class="nw-breaking-label">@include('theme::partials.icon', ['i' => 'bolt']){{ __('news::news.situs.breaking') }}</strong>
            <div class="nw-breaking-list">@foreach ($portal['breaking'] as $b)<a href="{{ $b['url'] }}">{{ $b['judul'] }}</a>@endforeach</div>
        </div>
    </div>
@endif
