@props(['label', 'value', 'trend' => null, 'trendLabel' => null, 'icon' => null, 'variant' => 'primary'])
@php
    $up = $trend !== null && $trend >= 0;
    // Tinted per variant instead of flat white, so info cards stand out from content cards.
    $cardColors = [
        'primary' => 'border-primary-200 bg-primary-50 dark:border-primary-900/60 dark:bg-primary-950/40',
        'success' => 'border-success-200 bg-success-50 dark:border-success-900/60 dark:bg-success-950/40',
        'warning' => 'border-warning-200 bg-warning-50 dark:border-warning-900/60 dark:bg-warning-950/40',
        'danger' => 'border-danger-200 bg-danger-50 dark:border-danger-900/60 dark:bg-danger-950/40',
        'info' => 'border-info-200 bg-info-50 dark:border-info-900/60 dark:bg-info-950/40',
    ];
    $iconColors = [
        'primary' => 'bg-primary-100 text-primary-700 dark:bg-primary-900/60 dark:text-primary-300',
        'success' => 'bg-success-100 text-success-700 dark:bg-success-900/60 dark:text-success-300',
        'warning' => 'bg-warning-100 text-warning-700 dark:bg-warning-900/60 dark:text-warning-300',
        'danger' => 'bg-danger-100 text-danger-700 dark:bg-danger-900/60 dark:text-danger-300',
        'info' => 'bg-info-100 text-info-700 dark:bg-info-900/60 dark:text-info-300',
    ];
@endphp
<div {{ $attributes->class(['dk-card p-5', $cardColors[$variant] ?? $cardColors['primary']]) }}>
    <div class="flex items-start justify-between gap-3">
        <p class="text-sm text-gray-600 dark:text-gray-300">{{ $label }}</p>
        @if ($icon)
            <span class="inline-flex size-9 items-center justify-center rounded-md {{ $iconColors[$variant] ?? $iconColors['primary'] }}">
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
