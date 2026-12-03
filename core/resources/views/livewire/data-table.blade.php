@php
    $pageIds = $rows->getCollection()->map(fn ($r) => (string) $r->getKey())->values()->all();
    $priorityClass = fn ($c) => match ($c->getPriority()) { 2 => 'hidden lg:table-cell', 3 => 'hidden xl:table-cell', default => '' };
    $alignClass = fn ($c) => match ($c->getAlign()) { 'end' => 'text-end', 'center' => 'text-center', default => 'text-start' };
    $hasBulk = $bulkActions !== [];
    $hasActions = $actions !== [];
    $filterDrawer = $tableId.'-filters';
    $advancedActive = collect($activeFilters)->whereIn('name', collect($advancedFilters)->map->key())->count();
@endphp
<div id="{{ $tableId }}" class="dk-card overflow-hidden">
    {{-- Toolbar --}}
    <div class="flex flex-wrap items-center gap-2 border-b border-gray-200 p-3 dark:border-gray-800">
        @if ($searchable)
            <div class="relative min-w-48 flex-1 sm:max-w-xs">
                <x-dk::icon name="search" class="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2 text-gray-400" />
                <input type="search" wire:model.live.debounce.300ms="search" data-dk-search data-help="{{ __('dk::help.search') }}"
                       placeholder="{{ __('dk::ui.table.search') }}" aria-label="{{ __('dk::ui.table.search') }}" class="dk-input ps-9">
            </div>
        @endif

        @foreach ($quickFilters as $filter)
            @if ($filter->type === 'text')
                <input type="text" wire:model.live.debounce.400ms="filters.{{ $filter->key() }}" placeholder="{{ $filter->getLabel() }}" class="dk-input w-auto">
            @elseif ($filter->type === 'date')
                <input type="date" wire:model.live="filters.{{ $filter->key() }}" aria-label="{{ $filter->getLabel() }}" title="{{ $filter->getLabel() }}" class="dk-input w-auto">
            @else
                <select wire:model.live="filters.{{ $filter->key() }}" aria-label="{{ $filter->getLabel() }}" class="dk-input w-auto" @if ($loop->first) data-help="{{ __('dk::help.quick_filters') }}" @endif>
                    <option value="">{{ $filter->getLabel() }}: {{ __('dk::ui.table.all') }}</option>
                    @foreach ($filter->getOptions() as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            @endif
        @endforeach

        <div class="ms-auto flex items-center gap-2">
            @if ($toolbarView)@include($toolbarView)@endif
            @if ($advancedFilters !== [])
                <x-dk::button variant="outline" size="sm" icon="sliders-horizontal" @click="dk.drawer.open('{{ $filterDrawer }}')" data-help="{{ __('dk::help.filters') }}">
                    {{ __('dk::ui.table.filters') }}
                    @if ($advancedActive)<x-dk::badge variant="primary">{{ $advancedActive }}</x-dk::badge>@endif
                </x-dk::button>
            @endif

            @if ($exportFormats !== [])
                <x-dk::dropdown width="w-44" data-help="{{ __('dk::help.export') }}">
                    <x-slot:trigger>
                        <x-dk::button variant="outline" size="sm" icon="download" :aria-label="__('dk::ui.table.export')"><span class="hidden sm:inline">{{ __('dk::ui.table.export') }}</span></x-dk::button>
                    </x-slot:trigger>
                    @foreach ($exportFormats as $format)
                        <x-dk::dropdown.item :icon="['pdf' => 'file-text', 'csv' => 'file', 'xlsx' => 'file-spreadsheet'][$format] ?? 'file'" wire:click="runExport('{{ $format }}')">
                            {{ __('dk::ui.table.export_formats.'.$format) }}
                        </x-dk::dropdown.item>
                    @endforeach
                </x-dk::dropdown>
            @endif

            <x-dk::dropdown width="w-56" data-help="{{ __('dk::help.columns') }}">
                <x-slot:trigger>
                    <x-dk::button variant="outline" size="sm" icon="columns-3" :aria-label="__('dk::ui.table.columns')"><span class="hidden sm:inline">{{ __('dk::ui.table.columns') }}</span></x-dk::button>
                </x-slot:trigger>
                <div class="max-h-72 overflow-y-auto px-3 py-2" @click.stop>
                    @foreach ($columns as $column)
                        @if ($column->isToggleable())
                            <label class="flex cursor-pointer items-center gap-2 py-1 text-sm">
                                <input type="checkbox" class="size-4 accent-primary-600" @checked(! in_array($column->name, $hiddenColumns, true))
                                       wire:click="toggleColumn('{{ $column->name }}')">
                                {{ $column->getLabel() }}
                            </label>
                        @endif
                    @endforeach
                </div>
            </x-dk::dropdown>
        </div>
    </div>

    {{-- Active filter chips --}}
    @if ($activeFilters !== [] || $search !== '')
        <div class="flex flex-wrap items-center gap-2 border-b border-gray-200 px-3 py-2 text-sm dark:border-gray-800">
            @if ($search !== '')
                <span class="inline-flex items-center gap-1 rounded-full bg-gray-100 px-2.5 py-0.5 dark:bg-gray-800">
                    “{{ $search }}”
                    <button type="button" wire:click="$set('search', '')" class="text-gray-400 hover:text-gray-700" aria-label="{{ __('dk::ui.dismiss') }}"><x-dk::icon name="x" class="size-3.5" /></button>
                </span>
            @endif
            @foreach ($activeFilters as $chip)
                <span class="inline-flex items-center gap-1 rounded-full bg-primary-50 px-2.5 py-0.5 text-primary-800 dark:bg-primary-950 dark:text-primary-200">
                    {{ $chip['label'] }}: {{ $chip['value'] }}
                    <button type="button" wire:click="removeFilter('{{ $chip['name'] }}')" class="opacity-60 hover:opacity-100" aria-label="{{ __('dk::ui.dismiss') }}"><x-dk::icon name="x" class="size-3.5" /></button>
                </span>
            @endforeach
            <button type="button" wire:click="resetFilters" class="text-gray-500 hover:underline">{{ __('dk::ui.table.reset') }}</button>
        </div>
    @endif

    {{-- Bulk bar --}}
    @if ($hasBulk && $selected !== [])
        <div class="flex flex-wrap items-center gap-2 border-b border-gray-200 bg-primary-50 px-3 py-2 text-sm dark:border-gray-800 dark:bg-primary-950">
            <span class="font-medium">{{ __('dk::ui.table.selected', ['count' => count($selected)]) }}</span>
            @foreach ($bulkActions as $bulk)
                @php
                    $run = '$wire.runBulkAction('.Js::from($bulk->name)->toHtml().')';
                    $click = $bulk->getConfirm()
                        ? 'dk.confirm({ message: '.Js::from($bulk->getConfirm())->toHtml().', danger: '.($bulk->isDanger() ? 'true' : 'false').' }).then(ok => ok && '.$run.')'
                        : $run;
                @endphp
                <x-dk::button size="sm" :variant="$bulk->isDanger() ? 'danger' : 'outline'" :icon="$bulk->getIcon()" x-on:click="{{ $click }}">
                    {{ $bulk->getLabel() }}
                </x-dk::button>
            @endforeach
            <button type="button" wire:click="$set('selected', [])" class="ms-auto text-gray-500 hover:underline">{{ __('dk::ui.table.clear_selection') }}</button>
        </div>
    @endif

    <div wire:loading.class="opacity-60" class="transition-opacity">
        @if ($rows->isEmpty())
            <x-dk::empty-state icon="inbox" :title="$emptyMessage" class="py-12" />
        @else
            {{-- Desktop / tablet --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:bg-gray-800/50 dark:text-gray-400">
                        <tr>
                            @if ($hasBulk)
                                <th class="w-10 px-3 py-3">
                                    <input type="checkbox" class="size-4 accent-primary-600" aria-label="{{ __('dk::ui.table.select_page') }}" data-help="{{ __('dk::help.bulk') }}"
                                           :checked="@js($pageIds).length > 0 && @js($pageIds).every(id => $wire.selected.includes(id))"
                                           @change="$wire.set('selected', $event.target.checked ? @js($pageIds) : [])">
                                </th>
                            @endif
                            @foreach ($visibleColumns as $column)
                                <th scope="col" @class(['px-4 py-3 whitespace-nowrap', $priorityClass($column), $alignClass($column)])
                                    @if ($column->isSortable()) aria-sort="{{ $sort === $column->name ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' }}" @endif>
                                    @if ($column->isSortable())
                                        <button type="button" wire:click="sortBy('{{ $column->name }}')" class="inline-flex items-center gap-1 uppercase hover:text-gray-900 dark:hover:text-gray-100">
                                            {{ $column->getLabel() }}
                                            <x-dk::icon :name="$sort === $column->name ? ($direction === 'asc' ? 'chevron-up' : 'chevron-down') : 'chevrons-up-down'" class="size-3.5" />
                                        </button>
                                    @else
                                        {{ $column->getLabel() }}
                                    @endif
                                </th>
                            @endforeach
                            @if ($hasActions)<th class="px-4 py-3"><span class="sr-only">{{ __('dk::ui.table.actions') }}</span></th>@endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                        @foreach ($rows as $row)
                            @php $id = (string) $row->getKey(); @endphp
                            <tr wire:key="row-{{ $id }}" class="hover:bg-gray-50 dark:hover:bg-gray-800/40">
                                @if ($hasBulk)
                                    <td class="px-3 py-3"><input type="checkbox" class="size-4 accent-primary-600" wire:model.live="selected" value="{{ $id }}" aria-label="{{ __('dk::ui.table.select_row') }}"></td>
                                @endif
                                @foreach ($visibleColumns as $column)
                                    <td @class(['px-4 py-3', $priorityClass($column), $alignClass($column)])>
                                        @include('dk::livewire.partials.table-cell', ['column' => $column, 'row' => $row])
                                    </td>
                                @endforeach
                                @if ($hasActions)
                                    <td class="px-4 py-2 text-end whitespace-nowrap" @if ($loop->first) data-help="{{ __('dk::help.row_actions') }}" @endif>@include('dk::livewire.partials.table-actions', ['row' => $row, 'id' => $id])</td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Phone: cards --}}
            <ul class="divide-y divide-gray-200 md:hidden dark:divide-gray-800">
                @foreach ($rows as $row)
                    @php $id = (string) $row->getKey(); @endphp
                    <li wire:key="card-{{ $id }}" class="flex gap-3 p-4">
                        @if ($hasBulk)
                            <input type="checkbox" class="mt-1 size-5 accent-primary-600" wire:model.live="selected" value="{{ $id }}" aria-label="{{ __('dk::ui.table.select_row') }}">
                        @endif
                        <dl class="min-w-0 flex-1 space-y-1 text-sm">
                            @foreach ($visibleColumns as $i => $column)
                                @if ($i === 0)
                                    <dt class="sr-only">{{ $column->getLabel() }}</dt>
                                    <dd class="font-medium text-gray-900 dark:text-gray-100">@include('dk::livewire.partials.table-cell', ['column' => $column, 'row' => $row])</dd>
                                @else
                                    <div class="flex gap-2">
                                        <dt class="shrink-0 text-gray-500">{{ $column->getLabel() }}:</dt>
                                        <dd class="min-w-0">@include('dk::livewire.partials.table-cell', ['column' => $column, 'row' => $row])</dd>
                                    </div>
                                @endif
                            @endforeach
                            @if ($hasActions)
                                <div class="flex flex-wrap gap-1 pt-2">@include('dk::livewire.partials.table-actions', ['row' => $row, 'id' => $id])</div>
                            @endif
                        </dl>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    {{-- Footer --}}
    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-200 px-3 py-2 text-sm text-gray-500 dark:border-gray-800">
        <div class="flex items-center gap-2">
            <span>{{ __('dk::ui.table.showing', ['from' => $rows->firstItem() ?? 0, 'to' => $rows->lastItem() ?? 0, 'total' => $rows->total()]) }}</span>
            <select wire:model.live="perPage" class="dk-input h-8 w-auto py-0 text-xs" data-help="{{ __('dk::help.pagination') }}" aria-label="{{ __('dk::ui.table.per_page') }}">
                @foreach ($perPageOptions as $option)<option value="{{ $option }}">{{ $option }}</option>@endforeach
            </select>
        </div>
        {{ $rows->links('dk::livewire.pagination') }}
    </div>

    @if ($advancedFilters !== [])
        <x-dk::drawer :name="$filterDrawer" :title="__('dk::ui.table.filters')" size="sm" :confirm-dirty="false">
            <div class="space-y-4">
                @foreach ($advancedFilters as $filter)
                    <x-dk::field :label="$filter->getLabel()">
                        @if ($filter->type === 'text')
                            <input type="text" wire:model.live.debounce.400ms="filters.{{ $filter->key() }}" class="dk-input">
                        @elseif ($filter->type === 'date')
                            <input type="date" wire:model.live="filters.{{ $filter->key() }}" class="dk-input">
                        @else
                            <select wire:model.live="filters.{{ $filter->key() }}" class="dk-input">
                                <option value="">{{ __('dk::ui.table.all') }}</option>
                                @foreach ($filter->getOptions() as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                            </select>
                        @endif
                    </x-dk::field>
                @endforeach
            </div>
            <x-slot:footer>
                <x-dk::button variant="ghost" wire:click="resetFilters">{{ __('dk::ui.table.reset') }}</x-dk::button>
                <x-dk::button @click="dk.drawer.close('{{ $filterDrawer }}')">{{ __('dk::ui.table.apply') }}</x-dk::button>
            </x-slot:footer>
        </x-dk::drawer>
    @endif
</div>
