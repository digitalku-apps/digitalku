<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \Digitalku\Core\UI\Direction::for() }}">
<head>
    <x-dk::theme.head :title="$title ?? null">
        <link rel="stylesheet" href="{{ asset_theme('css/modern.css') }}">
    </x-dk::theme.head>
</head>
<body class="modern">
    @include('theme::partials.header')
    <main>
        @yield('content')
    </main>
    @include('theme::partials.footer')
    <x-dk::theme.body />
</body>
</html>
