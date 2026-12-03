@php
    $tree = app(\Digitalku\Core\Menu\MenuRegistry::class)->tree(auth()->user());
    $logo = setting('branding.logos.logo_light');
    $logoDark = setting('branding.logos.logo_dark');
    $logoIcon = setting('branding.logos.logo_icon');
    $appName = (string) setting('general.identity.name');
@endphp
{{-- Mobile overlay --}}
<div x-cloak x-show="$store.dkSidebar.mobileOpen" x-transition.opacity class="fixed inset-0 z-40 bg-gray-950/40 lg:hidden" @click="$store.dkSidebar.mobileOpen = false"></div>

<aside class="fixed inset-y-0 start-0 z-50 flex w-64 flex-col border-e border-gray-200 bg-white transition-all duration-200 dark:border-gray-800 dark:bg-gray-900
              max-lg:ltr:-translate-x-full max-lg:rtl:translate-x-full"
       :class="{
            'translate-x-0!': $store.dkSidebar.mobileOpen,
            'lg:w-[72px]': $store.dkSidebar.collapsed,
       }"
       aria-label="Sidebar">
    <div class="flex h-16 shrink-0 items-center gap-3 border-b border-gray-200 px-5 dark:border-gray-800">
        <a href="{{ Route::has('dk.admin.dashboard') ? route('dk.admin.dashboard') : url('/') }}" class="flex min-w-0 items-center gap-3">
            @if ($logoIcon)
                <img src="{{ $logoIcon }}" alt="" class="size-8 shrink-0 rounded">
            @else
                <span class="inline-flex size-8 shrink-0 items-center justify-center rounded bg-primary-600 font-bold text-primary-fg">{{ mb_substr($appName, 0, 1) }}</span>
            @endif
            <span class="truncate font-heading text-base font-semibold" :class="{ 'lg:hidden': $store.dkSidebar.collapsed }">
                @if ($logo)
                    <img src="{{ $logo }}" alt="{{ $appName }}" class="h-7 dark:hidden">
                    <img src="{{ $logoDark ?: $logo }}" alt="{{ $appName }}" class="hidden h-7 dark:block">
                @else
                    {{ $appName }}
                @endif
            </span>
        </a>
    </div>

    {{-- Keeps its scroll position between pages; the current item is always brought into view. --}}
    <nav class="min-h-0 flex-1 overflow-y-auto px-3 py-4" data-sidebar-nav data-help="{{ __('dk::help.menu') }}"
         x-data x-init="
            const saved = sessionStorage.getItem('dk.sidebar.scroll');
            if (saved !== null) { $el.scrollTop = Number(saved); }
            const current = $el.querySelector('[aria-current=page]');
            if (current) {
                const box = current.getBoundingClientRect(), view = $el.getBoundingClientRect();
                if (box.top < view.top || box.bottom > view.bottom) { current.scrollIntoView({ block: 'center' }); }
            }
         "
         @scroll.debounce.100ms="sessionStorage.setItem('dk.sidebar.scroll', $el.scrollTop)">
        @foreach ($tree as $group)
            <div class="mb-5">
                @if ($group['label'])
                    <p class="mb-2 px-3 text-[11px] font-semibold uppercase tracking-wider text-gray-400" :class="{ 'lg:hidden': $store.dkSidebar.collapsed }">{{ $group['label'] }}</p>
                @endif
                <ul class="space-y-0.5">
                    @foreach ($group['items'] as $entry)
                        @php
                            $item = $entry['item'];
                            $children = $entry['children'];
                            $active = $item->isActive() || collect($children)->contains(fn ($c) => $c->isActive());
                            $badge = $item->getBadge();
                            $childBadges = collect($children)->mapWithKeys(fn ($c) => [$c->key => $c->getBadge()])->filter(fn ($b) => $b !== null);
                        @endphp
                        <li x-data="{ expanded: @js($active) }">
                            @if ($children)
                                <button type="button" @click="expanded = !expanded"
                                        @class(['group flex w-full items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition',
                                            'bg-primary-50 text-primary-700 dark:bg-primary-950 dark:text-primary-300' => $active,
                                            'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800' => ! $active])>
                                    <x-dk::icon :name="$item->getIcon() ?? 'circle'" class="size-5 shrink-0" />
                                    <span class="flex-1 truncate text-start" :class="{ 'lg:hidden': $store.dkSidebar.collapsed }">{{ $item->getLabel() }}</span>
                                    @if ($badge !== null || $childBadges->isNotEmpty())
                                        <span x-show="!expanded" class="size-2 rounded-full bg-primary-600" :class="{ 'lg:hidden': $store.dkSidebar.collapsed }" aria-hidden="true"></span>
                                    @endif
                                    <span class="transition" :class="{ 'lg:hidden': $store.dkSidebar.collapsed, 'rotate-180': expanded }">
                                        <x-dk::icon name="chevron-down" class="size-4" />
                                    </span>
                                </button>
                                <ul x-show="expanded" x-collapse class="mt-0.5 space-y-0.5 ps-11" :class="{ 'lg:hidden': $store.dkSidebar.collapsed }">
                                    @foreach ($children as $child)
                                        <li>
                                            <a href="{{ $child->getUrl() ?? '#' }}"
                                               @class(['flex items-center gap-2 rounded-md px-3 py-1.5 text-sm transition',
                                                   'font-medium text-primary-700 dark:text-primary-300' => $child->isActive(),
                                                   'text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-100' => ! $child->isActive()])
                                               @if ($child->isActive()) aria-current="page" @endif>
                                                <span class="flex-1 truncate">{{ $child->getLabel() }}</span>
                                                @if ($childBadges->has($child->key))
                                                    <x-dk::badge variant="primary">{{ $childBadges[$child->key] }}</x-dk::badge>
                                                @endif
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <a href="{{ $item->getUrl() ?? '#' }}" title="{{ $item->getLabel() }}"
                                   @class(['flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition',
                                       'bg-primary-50 text-primary-700 dark:bg-primary-950 dark:text-primary-300' => $active,
                                       'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800' => ! $active])
                                   @if ($active) aria-current="page" @endif>
                                    <x-dk::icon :name="$item->getIcon() ?? 'circle'" class="size-5 shrink-0" />
                                    <span class="flex-1 truncate" :class="{ 'lg:hidden': $store.dkSidebar.collapsed }">{{ $item->getLabel() }}</span>
                                    @if ($badge !== null)
                                        <span :class="{ 'lg:hidden': $store.dkSidebar.collapsed }"><x-dk::badge variant="primary">{{ $badge }}</x-dk::badge></span>
                                    @endif
                                </a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    <div class="hidden shrink-0 border-t border-gray-200 p-3 lg:block dark:border-gray-800">
        <button type="button" @click="$store.dkSidebar.toggleCollapsed()" class="flex w-full items-center gap-3 rounded-md px-3 py-2 text-sm text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800">
            <x-dk::icon name="panel-left" class="size-5 shrink-0 rtl:-scale-x-100" />
            <span :class="{ 'lg:hidden': $store.dkSidebar.collapsed }">{{ __('dk::ui.collapse_sidebar') }}</span>
        </button>
    </div>
</aside>
