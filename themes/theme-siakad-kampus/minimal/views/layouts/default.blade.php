<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \Digitalku\Core\UI\Direction::for() }}">
<head>
    <x-dk::theme.head :title="$title ?? null">
        <link rel="stylesheet" href="{{ asset_theme('css/minimal.css') }}">
    </x-dk::theme.head>
</head>
<body class="minimal">
    <div class="minimal-page">
        @include('theme::partials.header')
        <main>
            @yield('content')
        </main>
        @include('theme::partials.footer')
    </div>
    <x-dk::theme.body />
</body>
</html>
