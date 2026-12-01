@php
    $shortcuts = [
        ['Ctrl/⌘ K', __('dk::ui.palette.open')],
        ['/', __('dk::ui.palette.focus_search')],
        ['Ctrl/⌘ S', __('dk::ui.palette.save')],
        ['Esc', __('dk::ui.palette.close')],
        ['?', __('dk::ui.palette.shortcuts')],
    ];
@endphp
@if (Route::has('dk.admin.command-palette'))
    <div x-data="dkPalette({ url: {{ Js::from(route('dk.admin.command-palette')) }}, recentLabel: {{ Js::from(__('dk::ui.palette.recent')) }} })" x-cloak x-show="open"
         @keydown.escape.window.prevent.stop="open && close()"
         class="fixed inset-0 z-[90] flex items-start justify-center bg-gray-950/40 px-4 pt-[12vh]" role="dialog" aria-modal="true" aria-label="{{ __('dk::ui.palette.open') }}">
        <div @click.outside="close()" class="w-full max-w-xl overflow-hidden rounded-xl bg-white shadow-2xl ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-gray-800">
            <div class="flex items-center gap-2 border-b border-gray-200 px-4 dark:border-gray-800">
                <x-dk::icon name="search" class="size-5 text-gray-400" />
                <input x-ref="input" x-model="query" @input.debounce.150ms="search()" type="text" role="combobox" aria-autocomplete="list" aria-controls="dk-palette-list"
                       @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)" @keydown.enter.prevent="choose(active)"
                       placeholder="{{ __('dk::ui.palette.placeholder') }}" class="h-12 w-full border-0 bg-transparent text-sm focus:ring-0 focus:outline-none">
                <kbd class="rounded border border-gray-200 px-1.5 text-[10px] text-gray-500 dark:border-gray-700">Esc</kbd>
            </div>
            <ul id="dk-palette-list" role="listbox" class="max-h-[60vh] overflow-y-auto p-2">
                <template x-for="(item, index) in results" :key="index">
                    <li>
                        <p x-show="index === 0 || results[index - 1].group !== item.group" x-text="item.group" class="px-2 pt-2 pb-1 text-[11px] font-semibold tracking-wider text-gray-400 uppercase"></p>
                        <button type="button" role="option" :aria-selected="index === active" @mouseenter="active = index" @click="choose(index)"
                                :class="index === active ? 'bg-primary-50 text-primary-800 dark:bg-primary-950 dark:text-primary-200' : 'text-gray-700 dark:text-gray-300'"
                                class="flex w-full items-center gap-3 rounded-md px-2 py-2 text-start text-sm">
                            <span class="size-4 shrink-0 opacity-70" x-html="icons[item.icon] ?? icons.default"></span>
                            <span class="min-w-0 flex-1 truncate" x-text="item.title"></span>
                            <span class="truncate text-xs text-gray-400" x-text="item.subtitle ?? ''"></span>
                        </button>
                    </li>
                </template>
                <li x-show="!loading && results.length === 0" class="px-3 py-6 text-center text-sm text-gray-500">{{ __('dk::ui.palette.empty') }}</li>
            </ul>
        </div>
        {{-- Icon sprites rendered once; referenced by name from results. --}}
        <template x-ref="icons">
            @foreach (['arrow-right', 'settings', 'moon', 'keyboard', 'log-out', 'shield-check', 'layout-dashboard', 'users', 'shield', 'puzzle', 'wrench', 'history', 'languages', 'activity', 'file-text', 'search', 'clock'] as $icon)
                <span data-icon="{{ $icon }}"><x-dk::icon :name="$icon" class="size-4" /></span>
            @endforeach
        </template>
    </div>

    <x-dk::drawer name="dk-shortcuts" :title="__('dk::ui.palette.shortcuts')" size="sm" :confirm-dirty="false">
        <dl class="divide-y divide-gray-200 text-sm dark:divide-gray-800">
            @foreach ($shortcuts as [$keys, $label])
                <div class="flex items-center justify-between gap-4 py-2.5">
                    <dt class="text-gray-700 dark:text-gray-300">{{ $label }}</dt>
                    <dd><kbd class="rounded border border-gray-200 bg-gray-50 px-2 py-0.5 font-mono text-xs dark:border-gray-700 dark:bg-gray-800">{{ $keys }}</kbd></dd>
                </div>
            @endforeach
        </dl>
    </x-dk::drawer>

    @if (Route::has('dk.logout'))
        <form id="dk-logout-form" method="POST" action="{{ route('dk.logout') }}" class="hidden">@csrf</form>
    @endif
@endif
