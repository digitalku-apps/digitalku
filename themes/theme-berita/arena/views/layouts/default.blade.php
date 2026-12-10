<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \Digitalku\Core\UI\Direction::for() }}">
<head>
    <x-dk::theme.head :title="$title ?? null">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:ital,wght@0,600;0,700;1,700&family=Barlow:wght@400;500;600&display=swap">
        <link rel="stylesheet" href="{{ asset_theme('css/arena.css') }}">
        <link rel="alternate" type="application/rss+xml" title="{{ $portal['nama'] }}" href="{{ $portal['tautan']['rss'] }}">
    </x-dk::theme.head>
</head>
<body @class(['nw', 'arena', 'nw-brand' => theme_option('brand_colors', false)])>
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
