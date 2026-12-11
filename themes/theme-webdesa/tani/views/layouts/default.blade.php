<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \Digitalku\Core\UI\Direction::for() }}">
<head>
    <x-dk::theme.head :title="$title ?? null">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bitter:wght@600;700;800&family=Open+Sans:wght@400;600;700&display=swap">
        <link rel="stylesheet" href="{{ asset_theme('css/tani.css') }}">
        <link rel="alternate" type="application/rss+xml" title="{{ $desa['nama'] }}" href="{{ $desa['tautan']['rss'] }}">
    </x-dk::theme.head>
</head>
<body @class(['wd', 'tani', 'wd-brand' => theme_option('brand_colors', false)])>
    <a href="#konten" class="wd-skip">{{ __('dk::ui.skip_to_content') }}</a>
    @include('theme::partials.header')
    <main id="konten" class="wd-main" tabindex="-1">
        <div class="wd-container">
            @yield('content')
        </div>
    </main>
    @include('theme::partials.footer')
    <x-dk::theme.body />
</body>
</html>
