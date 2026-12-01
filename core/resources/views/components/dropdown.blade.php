@props(['align' => 'end', 'width' => 'w-48'])
<div x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false" {{ $attributes->class('relative') }}>
    <div @click="open = !open">{{ $trigger }}</div>
    <div x-cloak x-show="open" x-transition.origin.top
         @class(['absolute z-40 mt-2 rounded-md border border-gray-200 bg-white py-1 shadow-lg dark:border-gray-800 dark:bg-gray-900', $width, 'end-0' => $align === 'end', 'start-0' => $align === 'start'])
         @click="open = false" role="menu">
        {{ $slot }}
    </div>
</div>
