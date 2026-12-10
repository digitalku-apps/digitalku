<header class="nw-header hr-mast">
    <div class="nw-container">
        <div class="hr-dateline">
            @if (theme_option('show_tanggal', true))<span class="nw-date">{{ $portal['tanggal'] }}</span>@endif
            <x-dk::locale-links class="nw-locales" />
            <nav class="nw-toplinks" aria-label="{{ __('news::news.situs.tautan') }}">
                <a href="{{ $portal['tautan']['indeks'] }}">{{ __('news::news.situs.indeks') }}</a>
                <a href="{{ $portal['tautan']['kontak'] }}">{{ __('news::news.kontak.title') }}</a>
                <a href="{{ $portal['tautan']['rss'] }}">@include('theme::partials.icon', ['i' => 'rss'])RSS</a>
            </nav>
        </div>
        <div class="hr-nameplate">
            @include('theme::partials.brand')
            @if ($portal['tagline'])<p class="nw-tagline">{{ $portal['tagline'] }}</p>@endif
        </div>
        <div class="nw-ad-header"><x-news::iklan posisi="header" /></div>
    </div>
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
