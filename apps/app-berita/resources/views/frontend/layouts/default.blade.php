{{-- Fallback layout used when no theme is active (or the theme lacks a view). Vars: $portal (shared, see theme README). --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \Digitalku\Core\UI\Direction::for() }}">
<head>
    <x-dk::theme.head :title="$title ?? null" />
    <link rel="alternate" type="application/rss+xml" title="{{ $portal['nama'] }}" href="{{ $portal['tautan']['rss'] }}">
    <style>
        body { margin: 0; font-family: var(--dk-font-body, system-ui), sans-serif; color: #1f2937; line-height: 1.6; }
        .fallback { max-inline-size: 64rem; margin-inline: auto; padding: 1rem 1.25rem; }
        .fallback a { color: inherit; }
        .fb-nav a { margin-inline-end: 1rem; }
        .fb-ticker { background: #b91c1c; color: #fff; }
        .fb-ticker a { color: #fff; margin-inline-end: 1.5rem; }
        .fb-meta { color: #6b7280; font-size: .875rem; }
        article img, .dk-iklan img { max-inline-size: 100%; height: auto; }
        .dk-iklan { margin-block: 1rem; text-align: center; }
        .dk-iklan-label { display: block; color: #9ca3af; font-size: .7rem; text-transform: uppercase; letter-spacing: .05em; }
        .fb-sticky { position: fixed; inset-inline: 0; inset-block-end: 0; background: #fff; box-shadow: 0 -2px 8px rgb(0 0 0 / .1); }
        .fb-sticky .dk-iklan { margin: .25rem auto; }
        .fb-sticky button { position: absolute; inset-inline-end: .5rem; inset-block-start: .25rem; }
    </style>
</head>
<body>
    <header class="fallback">
        <a href="{{ $portal['tautan']['beranda'] }}" style="font-size:1.5rem;font-weight:700;text-decoration:none">{{ $portal['nama'] }}</a>
        @if ($portal['tagline'])<span class="fb-meta"> — {{ $portal['tagline'] }}</span>@endif
        <form method="get" action="{{ $portal['tautan']['cari'] }}" role="search" style="display:inline;margin-inline-start:1rem"><input type="search" name="q" placeholder="{{ __('news::news.situs.cari_placeholder') }}" aria-label="{{ __('news::news.situs.cari') }}"></form>
        <nav class="fb-nav" aria-label="{{ __('news::news.situs.rubrik') }}" data-portal-rubrik>
            @foreach ($portal['rubrik'] as $r)<a href="{{ $r['url'] }}">{{ $r['nama'] }}</a>@endforeach
            <a href="{{ $portal['tautan']['indeks'] }}">{{ __('news::news.situs.indeks') }}</a>
        </nav>
        <x-news::iklan posisi="header" />
    </header>
    @if ($portal['breaking'])
        <div class="fb-ticker" data-portal-breaking><div class="fallback"><strong>{{ __('news::news.situs.breaking') }}:</strong>
            @foreach ($portal['breaking'] as $b)<a href="{{ $b['url'] }}">{{ $b['judul'] }}</a>@endforeach</div></div>
    @endif
    <main class="fallback">@yield('content')</main>
    <footer class="fallback fb-meta">
        <nav class="fb-nav">@foreach ($portal['halaman'] as $h)<a href="{{ $h['url'] }}">{{ $h['judul'] }}</a>@endforeach<a href="{{ $portal['tautan']['kontak'] }}">{{ __('news::news.kontak.title') }}</a><a href="{{ $portal['tautan']['rss'] }}">RSS</a></nav>
        <x-dk::credit />
    </footer>
    @php($sticky = app(\App\News\Iklan\Penayang::class)->slot('sticky_bawah'))
    @if ((string) $sticky !== '')
        {{-- Space below the footer so the sticky ad never hides it; readers can close the ad. --}}
        <div style="block-size:8rem" aria-hidden="true" data-sticky-spacer></div>
        <div class="fb-sticky" data-sticky-iklan>{{ $sticky }}
            <button type="button" onclick="this.parentNode.remove();document.querySelector('[data-sticky-spacer]')?.remove()" aria-label="{{ __('news::news.iklan.situs.tutup') }}">×</button></div>
    @endif
    <x-dk::theme.body />
</body>
</html>
