<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \Digitalku\Core\UI\Direction::for() }}">
<head>
    <x-dk::theme.head :title="$title ?? null">
        <link rel="stylesheet" href="{{ asset_theme('css/minimal.css') }}">
    </x-dk::theme.head>
</head>
<body class="tk minimal">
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
