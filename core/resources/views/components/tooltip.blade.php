@props(['text'])
<span x-data="{ show: false }" @mouseenter="show = true" @mouseleave="show = false" @focusin="show = true" @focusout="show = false" {{ $attributes->class('relative inline-flex') }}>
    {{ $slot }}
    <span x-cloak x-show="show" x-transition.opacity role="tooltip"
          class="pointer-events-none absolute bottom-full start-1/2 z-50 mb-2 -translate-x-1/2 whitespace-nowrap rounded bg-gray-900 px-2 py-1 text-xs text-white rtl:translate-x-1/2 dark:bg-gray-700">
        {{ $text }}
    </span>
</span>
