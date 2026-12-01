<div wire:poll.60s.visible class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
    <button type="button" class="relative rounded-md p-2 text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800" @click="open = !open"
            aria-label="{{ __('dk::ui.notifications') }}{{ $unread ? ' ('.$unread.')' : '' }}" data-dk-bell>
        <x-dk::icon name="bell" class="size-5" />
        @if ($unread)
            <span class="absolute end-1 top-1 inline-flex min-w-4 items-center justify-center rounded-full bg-danger-600 px-1 text-[10px] leading-4 font-semibold text-white" data-dk-bell-count>{{ $unread > 99 ? '99+' : $unread }}</span>
        @endif
    </button>
    <div x-cloak x-show="open" x-transition.origin.top
         class="absolute end-0 z-40 mt-2 w-80 max-w-[calc(100vw-2rem)] rounded-md border border-gray-200 bg-white shadow-lg dark:border-gray-800 dark:bg-gray-900">
        <div class="flex items-center justify-between border-b border-gray-200 px-4 py-2 dark:border-gray-800">
            <p class="text-sm font-semibold">{{ __('dk::ui.notifications') }}</p>
            @if ($unread)
                <button type="button" wire:click="markAllRead" class="text-xs text-primary-600 hover:underline">{{ __('dk::notifications.mark_all_read') }}</button>
            @endif
        </div>
        <div class="max-h-96 overflow-y-auto">
            @forelse ($latest as $notification)
                <button type="button" wire:click="open('{{ $notification->id }}')" wire:key="bell-{{ $notification->id }}"
                        class="block w-full px-4 py-3 text-start hover:bg-gray-50 dark:hover:bg-gray-800">
                    @include('dk::livewire.partials.notification-item', ['notification' => $notification])
                </button>
            @empty
                <p class="px-4 py-8 text-center text-sm text-gray-500">{{ __('dk::notifications.empty') }}</p>
            @endforelse
        </div>
        <a href="{{ route('dk.admin.notifications.index') }}" class="block border-t border-gray-200 px-4 py-2 text-center text-sm text-primary-600 hover:bg-gray-50 dark:border-gray-800 dark:hover:bg-gray-800">{{ __('dk::notifications.view_all') }}</a>
    </div>
</div>
