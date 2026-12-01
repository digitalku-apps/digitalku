@props(['label', 'value', 'trend' => null, 'trendLabel' => null, 'icon' => null, 'variant' => 'primary'])
@php
    $up = $trend !== null && $trend >= 0;
    $iconColors = [
        'primary' => 'bg-primary-50 text-primary-600 dark:bg-primary-950 dark:text-primary-400',
        'success' => 'bg-success-50 text-success-600 dark:bg-success-950 dark:text-success-400',
        'warning' => 'bg-warning-50 text-warning-600 dark:bg-warning-950 dark:text-warning-400',
        'danger' => 'bg-danger-50 text-danger-600 dark:bg-danger-950 dark:text-danger-400',
        'info' => 'bg-info-50 text-info-600 dark:bg-info-950 dark:text-info-400',
    ];
@endphp
<div {{ $attributes->class('dk-card p-5') }}>
    <div class="flex items-start justify-between gap-3">
        <p class="text-sm text-gray-500 dark:text-gray-400">{{ $label }}</p>
        @if ($icon)
            <span class="inline-flex size-9 items-center justify-center rounded-md {{ $iconColors[$variant] }}">
                <x-dk::icon :name="$icon" class="size-5" />
            </span>
        @endif
    </div>
    <div class="mt-2 flex flex-wrap items-center gap-2">
        <p class="text-2xl font-semibold text-gray-900 dark:text-gray-100">{{ $value }}</p>
        @if ($trend !== null)
            <x-dk::badge :variant="$up ? 'success' : 'danger'">
                <x-dk::icon :name="$up ? 'trending-up' : 'trending-down'" class="size-3.5" />
                {{ $up ? '+' : '' }}{{ $trend }}%
            </x-dk::badge>
        @endif
    </div>
    @if ($trendLabel)<p class="mt-2 text-xs text-gray-500 dark:text-gray-400">{{ $trendLabel }}</p>@endif
</div>
