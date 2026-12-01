<div class="space-y-4">
    @if ($files === [])
        <x-dk::card><x-dk::empty-state icon="file-text" :title="__('dk::logs.no_files')" /></x-dk::card>
    @else
        <x-dk::card>
            <div class="flex flex-wrap items-end gap-3">
                <x-dk::field :label="__('dk::logs.file')" for="log-file" class="min-w-56 flex-1">
                    <select id="log-file" wire:model.live="file" class="dk-input">
                        @foreach ($files as $f)
                            <option value="{{ $f['name'] }}">{{ $f['name'] }} · {{ \Digitalku\Core\Health\CoreChecks::human($f['size']) }}</option>
                        @endforeach
                    </select>
                </x-dk::field>
                <x-dk::field :label="__('dk::logs.level')" for="log-level">
                    <select id="log-level" wire:model.live="level" class="dk-input">
                        <option value="">{{ __('dk::logs.all_levels') }}</option>
                        @foreach ($levels as $l)<option value="{{ $l }}">{{ strtoupper($l) }}</option>@endforeach
                    </select>
                </x-dk::field>
                <x-dk::field :label="__('dk::logs.date')" for="log-date">
                    <input id="log-date" type="date" wire:model.live="date" class="dk-input">
                </x-dk::field>
                <x-dk::field :label="__('dk::logs.search')" for="log-search" class="min-w-48 flex-1">
                    <input id="log-search" type="search" wire:model.live.debounce.300ms="search" class="dk-input" placeholder="{{ __('dk::logs.search_placeholder') }}">
                </x-dk::field>
                <div class="flex gap-2">
                    <x-dk::button variant="outline" icon="download" :href="route('dk.admin.logs.download', $file)">{{ __('dk::logs.download') }}</x-dk::button>
                    @can('core.logs.delete')
                        <x-dk::button variant="danger" icon="trash-2"
                            @click="dk.confirm({ message: {{ Js::from(__('dk::logs.delete_confirm', ['file' => $file])) }}, danger: true }).then(ok => ok && $wire.deleteFile())">{{ __('dk::logs.delete') }}</x-dk::button>
                    @endcan
                </div>
            </div>
            @if ($truncated)
                <p class="mt-3 text-xs text-warning-600">{{ __('dk::logs.truncated') }}</p>
            @endif
        </x-dk::card>

        <x-dk::card :padding="false">
            @if ($entries->isEmpty())
                <div class="p-6"><x-dk::empty-state icon="search-x" :title="__('dk::logs.no_entries')" /></div>
            @else
                <ul class="divide-y divide-gray-200 dark:divide-gray-800">
                    @foreach ($entries as $i => $entry)
                        @php
                            $variant = match ($entry['level']) { 'emergency', 'alert', 'critical', 'error' => 'danger', 'warning' => 'warning', 'notice', 'info' => 'info', default => 'gray' };
                        @endphp
                        <li x-data="{ open: false }" class="px-5 py-3" data-level="{{ $entry['level'] }}" wire:key="log-{{ $entries->currentPage() }}-{{ $i }}">
                            <button type="button" class="flex w-full items-start gap-3 text-start" @click="open = !open" @if ($entry['details'] !== '') :aria-expanded="open" @endif>
                                <x-dk::badge :variant="$variant">{{ strtoupper($entry['level']) }}</x-dk::badge>
                                <span class="min-w-0 flex-1">
                                    <span class="block break-words font-mono text-xs text-gray-900 dark:text-gray-100" dir="ltr">{{ \Illuminate\Support\Str::limit($entry['message'], 500) }}</span>
                                    <span class="mt-0.5 block text-xs text-gray-500">{{ $entry['time'] }} · {{ $entry['env'] }}</span>
                                </span>
                                @if ($entry['details'] !== '')
                                    <x-dk::icon name="chevron-down" class="size-4 shrink-0 text-gray-400 transition" x-bind:class="open && 'rotate-180'" />
                                @endif
                            </button>
                            @if ($entry['details'] !== '')
                                <pre x-cloak x-show="open" dir="ltr" class="mt-2 max-h-96 overflow-auto rounded-md bg-gray-50 p-3 text-xs text-gray-700 dark:bg-gray-900 dark:text-gray-300">{{ $entry['details'] }}</pre>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <div class="border-t border-gray-200 px-5 py-3 dark:border-gray-800">{{ $entries->links('dk::livewire.pagination') }}</div>
            @endif
        </x-dk::card>
    @endif
</div>
