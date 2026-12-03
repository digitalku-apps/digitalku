@props(['label', 'value', 'trend' => null, 'trendLabel' => null, 'icon' => null, 'variant' => 'primary'])
@php
    $up = $trend !== null && $trend >= 0;
    // Solid colour per variant (white text), never flat white: info cards stand out from content cards.
    $cardColors = [
        'primary' => 'border-primary-600 bg-primary-600 dark:border-primary-700 dark:bg-primary-700',
        'secondary' => 'border-secondary-600 bg-secondary-600 dark:border-secondary-700 dark:bg-secondary-700',
        'accent' => 'border-accent-600 bg-accent-600 dark:border-accent-700 dark:bg-accent-700',
        'success' => 'border-success-600 bg-success-600 dark:border-success-700 dark:bg-success-700',
        'warning' => 'border-warning-600 bg-warning-600 dark:border-warning-700 dark:bg-warning-700',
        'danger' => 'border-danger-600 bg-danger-600 dark:border-danger-700 dark:bg-danger-700',
        'info' => 'border-info-600 bg-info-600 dark:border-info-700 dark:bg-info-700',
    ];
    $iconColors = [
        'primary' => 'bg-primary-700 dark:bg-primary-800',
        'secondary' => 'bg-secondary-700 dark:bg-secondary-800',
        'accent' => 'bg-accent-700 dark:bg-accent-800',
        'success' => 'bg-success-700 dark:bg-success-800',
        'warning' => 'bg-warning-700 dark:bg-warning-800',
        'danger' => 'bg-danger-700 dark:bg-danger-800',
        'info' => 'bg-info-700 dark:bg-info-800',
    ];
@endphp
<div {{ $attributes->class(['dk-card p-5', $cardColors[$variant] ?? $cardColors['primary']]) }}>
    <div class="flex items-start justify-between gap-3">
        <p class="text-sm font-medium text-white">{{ $label }}</p>
        @if ($icon)
            <span class="inline-flex size-9 items-center justify-center rounded-md text-white {{ $iconColors[$variant] ?? $iconColors['primary'] }}">
                <x-dk::icon :name="$icon" class="size-5" />
            </span>
        @endif
    </div>
    <div class="mt-2 flex flex-wrap items-center gap-2">
        <p class="text-2xl font-semibold text-white">{{ $value }}</p>
        @if ($trend !== null)
            <x-dk::badge :variant="$up ? 'success' : 'danger'">
                <x-dk::icon :name="$up ? 'trending-up' : 'trending-down'" class="size-3.5" />
                {{ $up ? '+' : '' }}{{ $trend }}%
            </x-dk::badge>
        @endif
    </div>
    @if ($trendLabel)<p class="mt-2 text-xs text-white">{{ $trendLabel }}</p>@endif
</div>
