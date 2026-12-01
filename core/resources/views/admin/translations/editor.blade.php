<div class="dk-card overflow-hidden">
    <div class="flex flex-wrap items-center gap-2 border-b border-gray-200 p-3 dark:border-gray-800">
        <select wire:model.live="namespace" class="dk-input w-auto" aria-label="{{ __('dk::localization.namespace') }}">
            @foreach ($namespaces as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
        </select>
        <select wire:model.live="group" class="dk-input w-auto" aria-label="{{ __('dk::localization.group') }}">
            @foreach ($groups as $g)<option value="{{ $g }}">{{ $g }}</option>@endforeach
        </select>
        <div class="relative min-w-48 flex-1 sm:max-w-xs">
            <x-dk::icon name="search" class="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2 text-gray-400" />
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('dk::ui.table.search') }}" aria-label="{{ __('dk::ui.table.search') }}" class="dk-input ps-9" data-dk-search>
        </div>
        <select wire:model.live="filter" class="dk-input w-auto" aria-label="{{ __('dk::localization.filter') }}">
            <option value="all">{{ __('dk::localization.filter_all') }}</option>
            <option value="missing">{{ __('dk::localization.filter_missing') }}</option>
            <option value="changed">{{ __('dk::localization.filter_changed') }}</option>
        </select>
        <div class="ms-auto flex items-center gap-2">
            <x-dk::dropdown width="w-48">
                <x-slot:trigger>
                    <x-dk::button variant="outline" size="sm" icon="download">{{ __('dk::localization.export') }}</x-dk::button>
                </x-slot:trigger>
                @foreach ($locales as $code)
                    <button type="button" wire:click="export('{{ $code }}')" class="block w-full px-3 py-2 text-start text-sm hover:bg-gray-100 dark:hover:bg-gray-800">{{ \Digitalku\Core\Localization\Locales::native($code) }}</button>
                @endforeach
            </x-dk::dropdown>
            @if ($canEdit)
                <x-dk::button variant="outline" size="sm" icon="upload" @click="dk.drawer.open('translations-import')">{{ __('dk::localization.import') }}</x-dk::button>
            @endif
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-xs text-gray-500 uppercase max-md:hidden dark:bg-gray-900">
                <tr>
                    <th class="w-64 px-4 py-2 text-start">{{ __('dk::localization.key') }}</th>
                    @foreach ($locales as $code)<th class="px-4 py-2 text-start">{{ \Digitalku\Core\Localization\Locales::native($code) }}</th>@endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                @forelse ($rows as $row)
                    <tr class="align-top max-md:block max-md:px-4 max-md:py-3" wire:key="tr-{{ $namespace }}-{{ $group }}-{{ $row['key'] }}" data-key="{{ $row['key'] }}">
                        <td class="px-4 py-2 font-mono text-xs break-all text-gray-600 max-md:block max-md:px-0 dark:text-gray-300">{{ $row['key'] }}</td>
                        @foreach ($locales as $code)
                            <td class="px-4 py-2 max-md:block max-md:px-0">
                                <span class="mb-1 hidden text-xs font-semibold text-gray-500 max-md:block">{{ \Digitalku\Core\Localization\Locales::native($code) }}</span>
                                <textarea rows="{{ max(1, min(4, (int) ceil(mb_strlen($row['values'][$code]) / 60))) }}" lang="{{ $code }}" dir="{{ \Digitalku\Core\UI\Direction::for($code) }}"
                                          @class(['dk-input min-h-9 text-sm', 'border-warning-400 dark:border-warning-600' => $row['changed'][$code], 'border-danger-300 dark:border-danger-700' => $row['values'][$code] === ''])
                                          @if (! $canEdit) readonly @endif
                                          aria-label="{{ $row['key'] }} ({{ $code }})"
                                          wire:change="save(@js($row['key']), '{{ $code }}', $event.target.value)">{{ $row['values'][$code] }}</textarea>
                                @if ($row['changed'][$code])
                                    <div class="mt-1 flex items-start gap-2 text-xs text-gray-500">
                                        <span class="min-w-0 flex-1 truncate" title="{{ $row['original'][$code] }}">{{ __('dk::localization.original') }}: {{ $row['original'][$code] !== '' ? $row['original'][$code] : '—' }}</span>
                                        @if ($canEdit)
                                            <button type="button" class="shrink-0 text-primary-600 hover:underline" wire:click="revert(@js($row['key']), '{{ $code }}')">{{ __('dk::localization.revert') }}</button>
                                        @endif
                                    </div>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($locales) + 1 }}" class="px-4 py-10 text-center text-gray-500">{{ __('dk::ui.table.empty') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="flex items-center justify-between gap-2 border-t border-gray-200 px-4 py-3 text-sm text-gray-500 dark:border-gray-800">
        <span>{{ __('dk::localization.count', ['count' => $total]) }}</span>
        @if ($pages > 1)
            <div class="flex items-center gap-1">
                <x-dk::button variant="outline" size="sm" wire:click="$set('page', {{ $currentPage - 1 }})" :disabled="$currentPage <= 1" icon="chevron-left" :aria-label="__('dk::ui.table.previous')" class="rtl:[&_svg]:-scale-x-100" />
                <span class="px-2">{{ $currentPage }} / {{ $pages }}</span>
                <x-dk::button variant="outline" size="sm" wire:click="$set('page', {{ $currentPage + 1 }})" :disabled="$currentPage >= $pages" icon="chevron-right" :aria-label="__('dk::ui.table.next')" class="rtl:[&_svg]:-scale-x-100" />
            </div>
        @endif
    </div>

    @if ($canEdit)
        <x-dk::drawer name="translations-import" :title="__('dk::localization.import')" size="sm" :confirm-dirty="false">
            <form id="dk-translations-import" wire:submit="import" class="space-y-4">
                <x-dk::field :label="__('dk::ui.language')" for="dk-import-locale" :error="$errors->first('importLocale')">
                    <select id="dk-import-locale" wire:model="importLocale" class="dk-input">
                        @foreach ($locales as $code)<option value="{{ $code }}">{{ \Digitalku\Core\Localization\Locales::native($code) }}</option>@endforeach
                    </select>
                </x-dk::field>
                <x-dk::field :label="__('dk::localization.file')" for="dk-import-file" :help="__('dk::localization.import_help')" :error="$errors->first('importFile')">
                    <input id="dk-import-file" type="file" accept=".json,application/json" wire:model="importFile" class="dk-input">
                </x-dk::field>
            </form>
            <x-slot:footer>
                <x-dk::button type="submit" form="dk-translations-import" wire:loading.attr="disabled" wire:target="import,importFile">{{ __('dk::localization.import') }}</x-dk::button>
            </x-slot:footer>
        </x-dk::drawer>
    @endif
</div>
