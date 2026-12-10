<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \Digitalku\Core\UI\Direction::for() }}">
<head>
    <x-dk::theme.head :title="$title ?? null">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Chakra+Petch:wght@500;600;700&family=Onest:wght@400;500;600;700&display=swap">
        <link rel="stylesheet" href="{{ asset_theme('css/voltage.css') }}">
    </x-dk::theme.head>
</head>
<body @class(['tk', 'voltage', 'tk-brand' => theme_option('brand_colors', false)])>
    <a href="#konten" class="tk-skip">{{ __('dk::ui.skip_to_content') }}</a>
    @include('theme::partials.header')
    <main id="konten" class="tk-main" tabindex="-1">
        <div class="tk-container">
            @yield('content')
        </div>
    </main>
    @include('theme::partials.footer')
    <x-dk::theme.body />
</body>
</html>
