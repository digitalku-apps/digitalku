@props(['variant' => 'gray', 'dot' => false])
@php
    $variants = [
        'gray' => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
        'primary' => 'bg-primary-50 text-primary-700 dark:bg-primary-950 dark:text-primary-300',
        'success' => 'bg-success-50 text-success-700 dark:bg-success-950 dark:text-success-300',
        'warning' => 'bg-warning-50 text-warning-800 dark:bg-warning-950 dark:text-warning-300',
        'danger' => 'bg-danger-50 text-danger-700 dark:bg-danger-950 dark:text-danger-300',
        'info' => 'bg-info-50 text-info-700 dark:bg-info-950 dark:text-info-300',
    ];
    $dots = ['gray' => 'bg-gray-400', 'primary' => 'bg-primary-500', 'success' => 'bg-success-500', 'warning' => 'bg-warning-500', 'danger' => 'bg-danger-500', 'info' => 'bg-info-500'];
@endphp
<span {{ $attributes->class('inline-flex items-center gap-1.5 rounded px-2 py-0.5 text-xs font-medium '.$variants[$variant]) }}>
    @if ($dot)<span class="size-1.5 rounded-full {{ $dots[$variant] }}"></span>@endif
    {{ $slot }}
</span>
