{{-- Laravel error pages (404, 500, …) with the license credit. Apps may override resources/views/errors/minimal.blade.php. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
    <style>
        body { margin: 0; min-block-size: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 2rem;
               font: 16px/1.5 system-ui, sans-serif; background: #f8fafc; color: #374151; }
        .code { font-size: 1.125rem; font-weight: 600; padding-inline-end: 1rem; border-inline-end: 1px solid #d1d5db; }
        .row { display: flex; align-items: center; gap: 1rem; }
        .dk-credit { font-size: .8125rem; color: #6b7280; margin: 0; }
        .dk-credit a { color: inherit; font-weight: 600; }
    </style>
</head>
<body>
    <div class="row"><span class="code">@yield('code')</span><span>@yield('message')</span></div>
    <x-dk::credit />
</body>
</html>
