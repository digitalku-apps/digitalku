{{-- 503 shown when the license credit stayed missing past the grace period (LICENSE, AGPL-3.0 §7(b)). --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \Digitalku\Core\UI\Direction::for() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('dk::attribution.blocked.title') }}</title>
    <style>
        body { margin: 0; min-block-size: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 2rem;
               font: 16px/1.6 system-ui, sans-serif; background: #f8fafc; color: #1f2937; padding: 1.5rem; }
        .box { max-inline-size: 36rem; text-align: center; }
        h1 { font-size: 1.5rem; margin: 0 0 .75rem; }
        p { margin: 0 0 .75rem; color: #4b5563; }
        .dk-credit { font-size: .875rem; color: #6b7280; }
        .dk-credit a { color: inherit; font-weight: 600; }
    </style>
</head>
<body>
    <div class="box">
        <h1>{{ __('dk::attribution.blocked.title') }}</h1>
        <p>{{ __('dk::attribution.blocked.body') }}</p>
        <p>{{ __('dk::attribution.blocked.fix') }}</p>
    </div>
    <x-dk::credit />
</body>
</html>
