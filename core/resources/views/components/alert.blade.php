@props(['variant' => 'info', 'title' => null, 'dismissible' => false, 'icon' => null])
@php
    $variants = [
        'info' => ['bg-info-50 border-info-200 text-info-900 dark:bg-info-950 dark:border-info-800 dark:text-info-100', 'info'],
        'success' => ['bg-success-50 border-success-200 text-success-900 dark:bg-success-950 dark:border-success-800 dark:text-success-100', 'circle-check'],
        'warning' => ['bg-warning-50 border-warning-200 text-warning-900 dark:bg-warning-950 dark:border-warning-800 dark:text-warning-100', 'triangle-alert'],
        'danger' => ['bg-danger-50 border-danger-200 text-danger-900 dark:bg-danger-950 dark:border-danger-800 dark:text-danger-100', 'circle-x'],
    ];
    [$classes, $defaultIcon] = $variants[$variant];
@endphp
<div role="alert" x-data="{ shown: true }" x-show="shown" {{ $attributes->class('flex gap-3 rounded-lg border p-4 text-sm '.$classes) }}>
    <x-dk::icon :name="$icon ?? $defaultIcon" class="size-5 shrink-0" />
    <div class="min-w-0 flex-1">
        @if ($title)<p class="font-semibold">{{ $title }}</p>@endif
        <div @class(['mt-1' => $title])>{{ $slot }}</div>
    </div>
    @if ($dismissible)
        <button type="button" class="shrink-0 opacity-60 hover:opacity-100" @click="shown = false" aria-label="{{ __('dk::ui.dismiss') }}">
            <x-dk::icon name="x" class="size-4" />
        </button>
    @endif
</div>
