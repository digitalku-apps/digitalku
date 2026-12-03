<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \Digitalku\Core\UI\Direction::for() }}">
<head>
    <x-dk::theme.head :title="$title ?? null">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,300..700;1,9..144,300..700&family=Newsreader:ital,opsz,wght@0,6..72,400..600;1,6..72,400..500&display=swap">
        @if (\Digitalku\Core\UI\Direction::for() === 'rtl')
            <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Naskh+Arabic:wght@400..700&display=swap">
        @endif
        <link rel="stylesheet" href="{{ asset_theme('css/minimal.css') }}">
    </x-dk::theme.head>
</head>
<body class="ed">
    @include('theme::partials.header')
    <main id="ed-main" class="ed-main">
        @yield('content')
    </main>
    @include('theme::partials.footer')
    <x-dk::theme.body />
</body>
</html>
