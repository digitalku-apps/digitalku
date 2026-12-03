{{-- Fallback layout used when no theme is active (or the theme lacks a view). --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \Digitalku\Core\UI\Direction::for() }}">
<head>
    <x-dk::theme.head :title="$title ?? null" />
    <style>
        body { margin: 0; font-family: var(--dk-font-body, system-ui), sans-serif; color: #1f2937; }
        .fallback { max-inline-size: 48rem; margin-inline: auto; padding: 4rem 1.25rem; }
    </style>
</head>
<body>
    <nav class="fallback" style="padding-block: 1rem 0">
        @foreach (menu('header') as $item)<a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif style="margin-inline-end: 1rem">{{ $item['label'] }}</a>@endforeach
    </nav>
    <main class="fallback">@yield('content')</main>
    <x-dk::theme.body />
</body>
</html>
