@props([
    'variant' => 'primary',   // primary | secondary | outline | ghost | danger | link
    'size' => 'md',           // sm | md | lg
    'icon' => null,
    'iconTrailing' => null,
    'href' => null,
    'type' => 'button',
])
@php
    $base = 'inline-flex items-center justify-center gap-2 rounded-md font-medium transition select-none disabled:pointer-events-none disabled:opacity-50 focus-visible:outline-2 focus-visible:outline-offset-2';
    $sizes = [
        'sm' => 'h-8 px-3 text-xs',
        'md' => 'h-9 px-4 text-sm',
        'lg' => 'h-11 px-5 text-base',
    ];
    $variants = [
        'primary' => 'bg-primary-600 text-primary-fg hover:bg-primary-700 focus-visible:outline-primary-500 shadow-xs',
        'secondary' => 'bg-gray-100 text-gray-800 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700',
        'outline' => 'border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800',
        'ghost' => 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800',
        'danger' => 'bg-danger-600 text-danger-fg hover:bg-danger-700 focus-visible:outline-danger-500 shadow-xs',
        'link' => 'h-auto px-0 text-primary-600 hover:underline dark:text-primary-400',
    ];
    $iconSize = $size === 'lg' ? 'size-5' : 'size-4';
    $classes = $base.' '.($variant === 'link' ? '' : $sizes[$size]).' '.$variants[$variant];
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        @if ($icon)<x-dk::icon :name="$icon" :class="$iconSize" />@endif
        {{ $slot }}
        @if ($iconTrailing)<x-dk::icon :name="$iconTrailing" :class="$iconSize" />@endif
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>
        @if ($icon)<x-dk::icon :name="$icon" :class="$iconSize" />@endif
        {{ $slot }}
        @if ($iconTrailing)<x-dk::icon :name="$iconTrailing" :class="$iconSize" />@endif
    </button>
@endif
