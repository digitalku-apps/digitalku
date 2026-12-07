{{-- Fallback layout used when no theme is active (or the theme lacks a view). Vars: $desa (shared, see theme README). --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \Digitalku\Core\UI\Direction::for() }}">
<head>
    <x-dk::theme.head :title="$title ?? null" />
    <link rel="alternate" type="application/rss+xml" title="{{ $desa['nama'] }}" href="{{ $desa['tautan']['rss'] }}">
    <style>
        body { margin: 0; font-family: var(--dk-font-body, system-ui), sans-serif; color: #1f2937; line-height: 1.6; }
        .fallback { max-inline-size: 64rem; margin-inline: auto; padding: 1rem 1.25rem; }
        .fallback a { color: inherit; }
        .fb-nav a { margin-inline-end: 1rem; }
        .fb-meta { color: #6b7280; font-size: .875rem; }
        .fb-grid { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fill, minmax(12rem, 1fr)); }
        .fb-grid img { inline-size: 100%; aspect-ratio: 1; object-fit: cover; border-radius: .5rem; }
        main img { max-inline-size: 100%; height: auto; }
        table { border-collapse: collapse; } td, th { padding: .25rem .75rem; border-block-end: 1px solid #e5e7eb; text-align: start; }
    </style>
</head>
<body>
    <header class="fallback">
        <a href="{{ $desa['tautan']['beranda'] }}" style="font-size:1.5rem;font-weight:700;text-decoration:none">{{ $desa['nama'] }}</a>
        @if ($desa['wilayah'])<div class="fb-meta">{{ $desa['wilayah'] }}</div>@endif
        <nav class="fb-nav" aria-label="{{ __('desa::desa.situs.menu') }}" data-desa-menu>
            @foreach ($desa['menu'] as $m)<a href="{{ $m['url'] }}">{{ $m['label'] }}</a>@endforeach
            @foreach (menu('header') as $item)<a href="{{ $item['url'] }}">{{ $item['label'] }}</a>@endforeach
        </nav>
    </header>
    @if ($desa['pengumuman_sematan'])
        <div class="fallback" data-desa-sematan style="background:#fef3c7"><strong>{{ __('desa::desa.situs.menu_pengumuman') }}:</strong>
            @foreach ($desa['pengumuman_sematan'] as $p)<a href="{{ $p['url'] }}" style="margin-inline-start:1rem">{{ $p['judul'] }}</a>@endforeach</div>
    @endif
    <main class="fallback">@yield('content')</main>
    <footer class="fallback fb-meta">
        <p>
            @if ($desa['kontak']['alamat']){{ $desa['kontak']['alamat'] }}<br>@endif
            @if ($desa['kontak']['telepon']){{ $desa['kontak']['telepon'] }} · @endif{{ $desa['kontak']['email'] }}
            @if ($desa['kontak']['jam_layanan'])<br>{{ __('desa::desa.situs.jam_layanan') }}: {{ $desa['kontak']['jam_layanan'] }}@endif
        </p>
        <nav class="fb-nav">@foreach (menu('footer') as $item)<a href="{{ $item['url'] }}">{{ $item['label'] }}</a>@endforeach</nav>
        <x-dk::credit />
    </footer>
    <x-dk::theme.body />
</body>
</html>
