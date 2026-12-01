@props(['name' => '', 'src' => null, 'size' => 'md'])
@php
    $sizes = ['sm' => 'size-7 text-xs', 'md' => 'size-9 text-sm', 'lg' => 'size-12 text-base'];
    $initials = collect(preg_split('/\s+/', trim($name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
@endphp
@if ($src)
    <img src="{{ $src }}" alt="{{ $name }}" {{ $attributes->class('inline-block shrink-0 rounded-full object-cover '.$sizes[$size]) }}>
@else
    <span {{ $attributes->class('inline-flex shrink-0 items-center justify-center rounded-full bg-primary-100 font-semibold text-primary-700 dark:bg-primary-900 dark:text-primary-200 '.$sizes[$size]) }} aria-label="{{ $name }}">{{ $initials ?: '?' }}</span>
@endif
