@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \Digitalku\Core\UI\Direction::for() }}">
<head>
    <x-dk::partials.head :title="$title" />
</head>
<body class="bg-white font-sans text-gray-900">
    {{ $slot }}
    <footer class="mt-8 flex justify-center print:mt-4"><x-dk::credit /></footer>
    @livewireScripts
</body>
</html>
