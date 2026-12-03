@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \Digitalku\Core\UI\Direction::for() }}" class="h-full">
<head>
    <x-dk::partials.head :title="$title" />
</head>
<body class="flex min-h-full flex-col font-sans">
    <div class="absolute end-4 top-4"><x-dk::locale-switcher /></div>
    <main class="flex flex-1 items-center justify-center px-4 py-12">
        <div class="w-full max-w-md">
            <div class="mb-8 flex flex-col items-center gap-3 text-center">
                @if ($logo = setting('branding.logos.logo_light'))
                    <img src="{{ $logo }}" alt="{{ setting('general.identity.name') }}" class="h-12 dark:hidden">
                    <img src="{{ setting('branding.logos.logo_dark') ?: $logo }}" alt="{{ setting('general.identity.name') }}" class="hidden h-12 dark:block">
                @else
                    <span class="inline-flex size-12 items-center justify-center rounded-lg bg-primary-600 text-xl font-bold text-primary-fg">{{ mb_substr((string) setting('general.identity.name'), 0, 1) }}</span>
                    <p class="font-heading text-lg font-semibold">{{ setting('general.identity.name') }}</p>
                @endif
            </div>
            <div class="dk-card p-6 shadow-sm sm:p-8">
                @if ($title)<h1 class="mb-6 text-xl font-semibold text-gray-900 dark:text-gray-100">{{ $title }}</h1>@endif
                {{ $slot }}
            </div>
        </div>
    </main>
    <footer class="flex flex-col items-center gap-1 px-4 py-6">
        <a href="mailto:{{ config('dk.support.email') }}" class="text-xs text-gray-500 hover:text-primary-600 dark:text-gray-400" data-dk-support>{{ __('dk::ui.error.contact', ['email' => config('dk.support.email')]) }}</a>
        <x-dk::credit />
    </footer>
    <x-dk::partials.confirm-host />
    <x-dk::partials.toast-host />
    @livewireScripts
</body>
</html>
