<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \Digitalku\Core\UI\Direction::for() }}">
<head>
    <x-dk::theme.head :title="$title ?? null">
        <link rel="stylesheet" href="{{ asset_theme('css/classic.css') }}">
    </x-dk::theme.head>
</head>
<body class="classic">
    @include('theme::partials.header')
    <main class="classic-main">
        @yield('content')
    </main>
    @include('theme::partials.footer')
    <x-dk::theme.body />
</body>
</html>
