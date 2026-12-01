{{-- Language switcher for admin and auth pages (stores the choice for the user / session). --}}
@props(['align' => 'end'])
@php
    $locales = \Digitalku\Core\Localization\Locales::active();
    $current = app()->getLocale();
@endphp
@if (count($locales) > 1)
    <x-dk::dropdown :align="$align" width="w-48" {{ $attributes }}>
        <x-slot:trigger>
            <button type="button" class="flex items-center gap-1 rounded-md p-2 text-sm text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800"
                    aria-label="{{ __('dk::ui.language') }}" data-dk-locale-switcher>
                <x-dk::icon name="languages" class="size-5" />
                <span class="font-medium uppercase">{{ $current }}</span>
            </button>
        </x-slot:trigger>
        @foreach ($locales as $code)
            <form method="POST" action="{{ route('dk.locale.update') }}">
                @csrf
                <input type="hidden" name="locale" value="{{ $code }}">
                <button type="submit" role="menuitem" lang="{{ $code }}" dir="{{ \Digitalku\Core\UI\Direction::for($code) }}"
                        @class(['flex w-full items-center justify-between gap-2 px-3 py-2 text-start text-sm hover:bg-gray-100 dark:hover:bg-gray-800', 'font-semibold text-primary-600' => $code === $current])>
                    {{ \Digitalku\Core\Localization\Locales::native($code) }}
                    @if ($code === $current)<x-dk::icon name="check" class="size-4" />@endif
                </button>
            </form>
        @endforeach
    </x-dk::dropdown>
@endif
