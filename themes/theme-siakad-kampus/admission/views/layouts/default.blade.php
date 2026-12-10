<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \Digitalku\Core\UI\Direction::for() }}">
<head>
    <x-dk::theme.head :title="$title ?? null">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@600;700;800&family=Nunito:wght@400;600;700;800&display=swap">
        <link rel="stylesheet" href="{{ asset_theme('css/admission.css') }}">
        <script src="{{ asset_theme('js/admission.js') }}" defer></script>
    </x-dk::theme.head>
</head>
<body @class(['admission', 'ad-brand' => theme_option('brand_colors', false)])>
    @include('theme::partials.header')
    <main id="konten" tabindex="-1">
        @yield('content')
    </main>
    @include('theme::partials.footer')
    <x-dk::theme.body />
</body>
</html>
