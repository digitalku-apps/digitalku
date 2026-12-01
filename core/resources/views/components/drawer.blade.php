{{--
    Side panel used instead of modals (end side: right in LTR, left in RTL).
    Open:  $dispatch('dk-drawer-open', { name: 'user-edit' })   or  dk.drawer.open('user-edit')
    Close: $dispatch('dk-drawer-close', { name: 'user-edit' })  or  Esc / X / overlay
--}}
@props(['name', 'title' => null, 'description' => null, 'size' => 'md', 'confirmDirty' => true, 'open' => false])
@php
    $widths = ['sm' => 'md:max-w-sm', 'md' => 'md:max-w-lg', 'lg' => 'md:max-w-2xl', 'xl' => 'md:max-w-4xl'];
    $options = [
        'confirmDirty' => $confirmDirty,
        'openOnLoad' => $open,
        'dirtyTitle' => __('dk::ui.unsaved_title'),
        'dirtyMessage' => __('dk::ui.unsaved_message'),
        'dirtyConfirm' => __('dk::ui.discard'),
    ];
@endphp
<div x-data="dkDrawer(@js($name), @js($options))" data-dk-drawer="{{ $name }}"
     x-cloak x-show="open"
     @dk-drawer-request-close.window="if ($event.detail.name === name) close()"
     :style="{ zIndex: 60 + level * 10 }"
     class="fixed inset-0" role="dialog" aria-modal="true" @if ($title) aria-label="{{ $title }}" @endif>
    <div x-show="open" x-transition.opacity class="absolute inset-0 bg-gray-950/40" @click="close()"></div>

    <div x-show="open"
         x-transition:enter="transition duration-200 ease-out"
         x-transition:enter-start="ltr:translate-x-full rtl:-translate-x-full"
         x-transition:enter-end="translate-x-0"
         x-transition:leave="transition duration-150 ease-in"
         x-transition:leave-start="translate-x-0"
         x-transition:leave-end="ltr:translate-x-full rtl:-translate-x-full"
         :style="{ marginInlineEnd: level > 0 ? (level * 24) + 'px' : '' }"
         @input="markDirty()" @change="markDirty()"
         {{ $attributes->class('absolute inset-y-0 end-0 flex w-full flex-col bg-white shadow-2xl md:w-4/5 dark:bg-gray-900 '.$widths[$size]) }}>
        <header class="flex shrink-0 items-start justify-between gap-4 border-b border-gray-200 px-5 py-4 dark:border-gray-800">
            <div class="min-w-0">
                @if ($title)<h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ $title }}</h2>@endif
                @if ($description)<p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">{{ $description }}</p>@endif
                {{ $header ?? '' }}
            </div>
            <button type="button" @click="close()" class="-me-1 rounded p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-gray-800" aria-label="{{ __('dk::ui.close') }}">
                <x-dk::icon name="x" class="size-5" />
            </button>
        </header>

        <div class="min-h-0 flex-1 overflow-y-auto px-5 py-5">{{ $slot }}</div>

        @isset($footer)
            <footer class="flex shrink-0 items-center justify-end gap-2 border-t border-gray-200 px-5 py-3 dark:border-gray-800">{{ $footer }}</footer>
        @endisset
    </div>
</div>
