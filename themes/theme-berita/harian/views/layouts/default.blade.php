<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \Digitalku\Core\UI\Direction::for() }}">
<head>
    <x-dk::theme.head :title="$title ?? null">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,600;0,6..72,800;1,6..72,400&family=Archivo:wght@400;500;600;700&display=swap">
        <link rel="stylesheet" href="{{ asset_theme('css/harian.css') }}">
        <link rel="alternate" type="application/rss+xml" title="{{ $portal['nama'] }}" href="{{ $portal['tautan']['rss'] }}">
    </x-dk::theme.head>
</head>
<body @class(['nw', 'harian', 'nw-brand' => theme_option('brand_colors', false)])>
    <a href="#konten" class="nw-skip">{{ __('dk::ui.skip_to_content') }}</a>
    @include('theme::partials.header')
    <main id="konten" class="nw-main" tabindex="-1">
        <div class="nw-container">
            @yield('content')
        </div>
    </main>
    @include('theme::partials.footer')
    <x-news::iklan-sticky />
    <x-dk::theme.body />
</body>
</html>
