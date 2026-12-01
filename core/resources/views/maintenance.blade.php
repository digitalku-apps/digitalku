{{-- Default maintenance page. A theme may provide views/maintenance.blade.php instead. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \Digitalku\Core\UI\Direction::for() }}">
<head>
    <x-dk::theme.head :title="$title" />
    <meta name="robots" content="noindex">
    <style>
        body { margin: 0; min-block-size: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 2rem;
               font-family: var(--dk-font-body, system-ui), sans-serif; background: var(--dk-gray-50, #f8fafc); color: #1f2937; padding: 1.5rem; }
        .box { max-inline-size: 34rem; text-align: center; }
        .icon { inline-size: 3.5rem; block-size: 3.5rem; margin-inline: auto; border-radius: 9999px; display: grid; place-items: center;
                background: var(--dk-primary-100, #dbeafe); color: var(--dk-primary-700, #1d4ed8); }
        h1 { font-family: var(--dk-font-heading, inherit); font-size: 1.75rem; margin: 1.25rem 0 .5rem; }
        p { color: #4b5563; line-height: 1.6; white-space: pre-line; margin: 0; }
        .dk-credit { color: #6b7280; font-size: .875rem; }
        .dk-credit a { color: inherit; font-weight: 600; }
        [data-dk-locale-suggest] { position: fixed; inset-block-start: 0; inset-inline: 0; }
        .eta { margin-block-start: 1rem; font-size: .875rem; color: #6b7280; }
    </style>
</head>
<body>
    <div class="box">
        @if ($logo = setting('branding.logos.logo_light'))
            <img src="{{ $logo }}" alt="{{ setting('general.identity.name') }}" style="block-size:3rem;margin-block-end:1.5rem">
        @endif
        <div class="icon"><x-dk::icon name="wrench" class="size-7" /></div>
        <h1>{{ $title }}</h1>
        <p>{{ $message }}</p>
        @if ($eta && $eta->isFuture())
            <p class="eta">{{ __('dk::system.maintenance.eta', ['time' => $eta->translatedFormat('j F Y, H:i')]) }}</p>
        @endif
    </div>
    <x-dk::theme.body />
</body>
</html>
