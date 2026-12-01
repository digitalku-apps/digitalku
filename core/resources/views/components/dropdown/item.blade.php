@props(['href' => null, 'icon' => null, 'danger' => false])
@php
    $classes = 'flex w-full items-center gap-2 px-3 py-2 text-start text-sm '.($danger
        ? 'text-danger-600 hover:bg-danger-50 dark:hover:bg-danger-950'
        : 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800');
@endphp
@if ($href)
    <a href="{{ $href }}" role="menuitem" {{ $attributes->class($classes) }}>
        @if ($icon)<x-dk::icon :name="$icon" class="size-4" />@endif {{ $slot }}
    </a>
@else
    <button type="button" role="menuitem" {{ $attributes->class($classes) }}>
        @if ($icon)<x-dk::icon :name="$icon" class="size-4" />@endif {{ $slot }}
    </button>
@endif
