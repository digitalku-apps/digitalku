@php $user = auth()->user(); @endphp
<header class="sticky top-0 z-30 flex h-16 shrink-0 items-center gap-3 border-b border-gray-200 bg-white/90 px-4 backdrop-blur lg:px-6 dark:border-gray-800 dark:bg-gray-900/90">
    <button type="button" class="rounded-md p-2 text-gray-500 hover:bg-gray-100 lg:hidden dark:hover:bg-gray-800" @click="$store.dkSidebar.mobileOpen = true" aria-label="{{ __('dk::ui.toggle_sidebar') }}">
        <x-dk::icon name="menu" class="size-5" />
    </button>

    <button type="button" class="hidden h-9 w-full max-w-xs items-center gap-2 rounded-md border border-gray-200 bg-gray-50 px-3 text-sm text-gray-400 hover:border-gray-300 md:flex dark:border-gray-700 dark:bg-gray-800"
            @click="$dispatch('dk-command-palette')">
        <x-dk::icon name="search" class="size-4" />
        <span class="flex-1 text-start">{{ __('dk::ui.search') }}</span>
        <kbd class="rounded border border-gray-200 bg-white px-1.5 text-[10px] font-medium text-gray-500 dark:border-gray-600 dark:bg-gray-900">Ctrl K</kbd>
    </button>

    <div class="ms-auto flex items-center gap-1">
        {{ $slot ?? '' }}

        <x-dk::locale-switcher />

        <button type="button" class="rounded-md p-2 text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800" @click="$store.dkTheme.toggle()" aria-label="{{ __('dk::ui.toggle_dark') }}">
            <x-dk::icon name="moon" class="size-5 dark:hidden" />
            <x-dk::icon name="sun" class="hidden size-5 dark:block" />
        </button>

        <button type="button" class="rounded-md p-2 text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800" aria-label="{{ __('dk::ui.notifications') }}">
            <x-dk::icon name="bell" class="size-5" />
        </button>

        @if ($user)
            <x-dk::dropdown width="w-56">
                <x-slot:trigger>
                    <button type="button" class="ms-1 flex items-center gap-2 rounded-md p-1 hover:bg-gray-100 dark:hover:bg-gray-800">
                        <x-dk::avatar :name="$user->name ?? ''" :src="\Digitalku\Core\Users\Avatar::url($user)" size="sm" />
                        <span class="hidden max-w-32 truncate text-sm font-medium md:block">{{ $user->name ?? '' }}</span>
                    </button>
                </x-slot:trigger>
                <div class="border-b border-gray-200 px-3 py-2 dark:border-gray-800">
                    <p class="truncate text-sm font-medium">{{ $user->name ?? '' }}</p>
                    <p class="truncate text-xs text-gray-500">{{ $user->username ?? $user->email ?? '' }}</p>
                </div>
                @if (Route::has('dk.admin.profile'))
                    <x-dk::dropdown.item :href="route('dk.admin.profile')" icon="user">{{ __('dk::ui.profile') }}</x-dk::dropdown.item>
                @endif
                @if (Route::has('dk.logout'))
                    <form method="POST" action="{{ route('dk.logout') }}">
                        @csrf
                        <x-dk::dropdown.item type="submit" icon="log-out" danger>{{ __('dk::ui.logout') }}</x-dk::dropdown.item>
                    </form>
                @endif
            </x-dk::dropdown>
        @endif
    </div>
</header>
