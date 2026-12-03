{{--
    <x-dk::layouts.admin title="Pengguna" :breadcrumbs="['Sistem' => null, 'Pengguna' => null]">
        <x-slot:actions> ... </x-slot:actions>
        ...
    </x-dk::layouts.admin>
--}}
@props(['title' => null, 'breadcrumbs' => [], 'description' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \Digitalku\Core\UI\Direction::for() }}" class="h-full">
<head>
    <x-dk::partials.head :title="$title" />
    {{ $head ?? '' }}
</head>
<body class="h-full font-sans">
    <a href="#dk-main" class="sr-only focus:not-sr-only focus:absolute focus:start-4 focus:top-4 focus:z-[400] focus:rounded focus:bg-white focus:px-3 focus:py-2">{{ __('dk::ui.skip_to_content') }}</a>

    <div x-data class="min-h-full">
        <x-dk::partials.sidebar />

        <div class="flex min-h-screen flex-col transition-all duration-200 lg:ps-64" :class="{ 'lg:ps-[72px]': $store.dkSidebar.collapsed }">
            <x-dk::partials.banners />
            <x-dk::partials.topbar />

            <main id="dk-main" class="flex-1 px-4 py-6 lg:px-6">
                @if ($breadcrumbs)
                    <nav aria-label="Breadcrumb" class="mb-2">
                        <ol class="flex flex-wrap items-center gap-1.5 text-sm text-gray-500">
                            <li><a href="{{ route('dk.admin.dashboard') }}" class="hover:text-gray-800 dark:hover:text-gray-200">{{ __('dk::ui.home') }}</a></li>
                            @foreach ($breadcrumbs as $label => $url)
                                <li class="flex items-center gap-1.5">
                                    <x-dk::icon name="chevron-right" class="size-3.5 rtl:-scale-x-100" />
                                    @if ($url)<a href="{{ $url }}" class="hover:text-gray-800 dark:hover:text-gray-200">{{ $label }}</a>@else<span class="text-gray-800 dark:text-gray-200">{{ $label }}</span>@endif
                                </li>
                            @endforeach
                        </ol>
                    </nav>
                @endif

                @if ($title || isset($actions))
                    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
                        <div class="min-w-0" data-help="{{ $description ?: __('dk::help.page') }}" @if ($title) data-help-title="{{ $title }}" @endif>
                            @if ($title)<h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">{{ $title }}</h1>@endif
                            @if ($description)<p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $description }}</p>@endif
                        </div>
                        @isset($actions)<div class="flex flex-wrap items-center gap-2" data-help="{{ __('dk::help.actions') }}">{{ $actions }}</div>@endisset
                    </div>
                @endif

                {{ $slot }}
            </main>

            <footer class="flex flex-wrap items-center justify-between gap-2 border-t border-gray-200 px-4 py-4 lg:px-6 dark:border-gray-800">
                <p class="text-xs text-gray-500">&copy; {{ date('Y') }} {{ setting('general.identity.name') }}
                    <span aria-hidden="true">·</span>
                    <a href="mailto:{{ config('dk.support.email') }}" class="font-medium text-gray-600 hover:text-primary-600 dark:text-gray-300" data-dk-support>{{ __('dk::ui.error.contact', ['email' => config('dk.support.email')]) }}</a></p>
                <x-dk::credit />
            </footer>
        </div>
    </div>

    <x-dk::partials.confirm-host />
    <x-dk::partials.toast-host />
    <x-dk::partials.command-palette />
    <x-dk::partials.media-picker />
    {{ $drawers ?? '' }}
    @livewireScripts
</body>
</html>
