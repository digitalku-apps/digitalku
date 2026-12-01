<div class="grid grid-cols-[minmax(0,1fr)] gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]"
     x-data
     @keydown.window="if ($event.key === '/' && ! ['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName) && ! document.activeElement?.isContentEditable) { $event.preventDefault(); $refs.search.focus() }"
     @dk-settings-focus.window="$nextTick(() => setTimeout(() => {
        const card = document.getElementById('card-' + $event.detail.card);
        if (! card) return;
        card.scrollIntoView({ behavior: 'smooth', block: 'start' });
        const target = $event.detail.field ? card.querySelector('[id$=&quot;-' + $event.detail.field + '&quot;]') : null;
        const el = target?.closest('[data-dk-field]') ?? target ?? card;
        el.classList.add('dk-highlight');
        setTimeout(() => el.classList.remove('dk-highlight'), 2000);
        target?.focus?.({ preventScroll: true });
     }, 150))">
    <aside class="min-w-0 space-y-3 lg:sticky lg:top-20 lg:self-start">
        <div class="relative">
            <x-dk::icon name="search" class="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2 text-gray-400" />
            <input type="search" x-ref="search" wire:model.live.debounce.250ms="search" class="dk-input ps-9 pe-8"
                   placeholder="{{ __('dk::settings.page.search') }}" aria-label="{{ __('dk::settings.page.search') }}"
                   @keydown.escape="$wire.set('search', ''); $el.blur()">
            <kbd class="pointer-events-none absolute end-2 top-1/2 -translate-y-1/2 rounded border border-gray-200 px-1.5 text-xs text-gray-400 dark:border-gray-700">/</kbd>

            @if (mb_strlen(trim($search)) >= 2)
                <div class="absolute inset-x-0 z-30 mt-1 max-h-80 overflow-y-auto rounded-md border border-gray-200 bg-white py-1 shadow-lg dark:border-gray-800 dark:bg-gray-900" role="listbox">
                    @forelse ($results as $result)
                        <button type="button" role="option" class="block w-full px-3 py-2 text-start text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800"
                                wire:click="goTo(@js($result['category']), @js($result['card']), @js($result['field']))">
                            {{ $result['path'] }}
                        </button>
                    @empty
                        <p class="px-3 py-2 text-sm text-gray-500">{{ __('dk::settings.page.no_results') }}</p>
                    @endforelse
                </div>
            @endif
        </div>

        <nav class="dk-card flex gap-1 overflow-x-auto p-2 lg:flex-col" aria-label="{{ __('dk::settings.page.categories') }}">
            @foreach ($categories as $category)
                <button type="button" wire:click="selectCategory(@js($category->key))"
                        @class(['flex shrink-0 items-center gap-2 rounded-md px-3 py-2 text-start text-sm font-medium',
                            'bg-primary-50 text-primary-700 dark:bg-primary-950 dark:text-primary-300' => $category->key === $current->key,
                            'text-gray-600 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-800' => $category->key !== $current->key])
                        @if ($category->key === $current->key) aria-current="page" @endif>
                    <x-dk::icon :name="$category->getIcon() ?? 'settings'" class="size-4" />
                    {{ $category->label->resolve() }}
                </button>
            @endforeach
        </nav>
    </aside>

    <div class="min-w-0 space-y-6">
        @if ($current->requiresPasswordConfirmation())
            <x-dk::alert variant="warning" icon="lock">{{ __('dk::settings.page.confirm_notice') }}</x-dk::alert>
        @endif

        @foreach ($current->cards() as $card)
            <livewire:dk-settings-card :category="$current->key" :card="$card->key" :wire:key="'card-'.$current->key.'-'.$card->key" />
        @endforeach
    </div>

    {{-- Export --}}
    <x-dk::drawer name="settings-export" :title="__('dk::settings.page.export')" size="sm" :confirm-dirty="false">
        <form id="dk-settings-export" wire:submit="export" class="space-y-4">
            <p class="text-sm text-gray-500">{{ __('dk::settings.page.export_help') }}</p>
            <x-dk::field :label="__('dk::settings.page.categories')" :error="$errors->first('exportCategories')" required>
                <div class="space-y-2">
                    @foreach ($categories as $category)
                        <x-dk::checkbox :id="'export-'.$category->key" :label="$category->label->resolve()" value="{{ $category->key }}" wire:model="exportCategories" />
                    @endforeach
                </div>
            </x-dk::field>
            <x-dk::toggle id="export-secrets" :label="__('dk::settings.page.export_secrets')" :description="__('dk::settings.page.export_secrets_help')" wire:model="exportSecrets" />
        </form>
        <x-slot:footer>
            <x-dk::button type="submit" form="dk-settings-export" icon="download" wire:loading.attr="disabled" wire:target="export">{{ __('dk::settings.page.download') }}</x-dk::button>
        </x-slot:footer>
    </x-dk::drawer>

    {{-- Import --}}
    <x-dk::drawer name="settings-import" :title="__('dk::settings.page.import')" size="lg" :confirm-dirty="false">
        <div class="space-y-4">
            <p class="text-sm text-gray-500">{{ __('dk::settings.page.import_help') }}</p>
            <x-dk::field :label="__('dk::settings.page.import_file')" for="settings-import-file" :error="$errors->first('importFile')">
                <input id="settings-import-file" type="file" accept=".json,application/json" wire:model="importFile" class="dk-input">
            </x-dk::field>
            <div wire:loading wire:target="importFile" class="text-sm text-gray-500">{{ __('dk::ui.loading') }}</div>

            @if ($importRows !== [])
                <div class="overflow-x-auto rounded-md border border-gray-200 dark:border-gray-800">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 text-start text-xs uppercase text-gray-500 dark:bg-gray-900">
                            <tr>
                                <th class="w-8 px-3 py-2"></th>
                                <th class="px-3 py-2 text-start">{{ __('dk::settings.page.setting') }}</th>
                                <th class="px-3 py-2 text-start">{{ __('dk::settings.page.old') }}</th>
                                <th class="px-3 py-2 text-start">{{ __('dk::settings.page.new') }}</th>
                                <th class="px-3 py-2 text-start">{{ __('dk::settings.page.status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                            @foreach ($importRows as $row)
                                @php
                                    $show = fn ($v) => $v === null ? '—' : (is_scalar($v) ? (is_bool($v) ? ($v ? '✓' : '✗') : \Illuminate\Support\Str::limit((string) $v, 40)) : \Illuminate\Support\Str::limit(json_encode($v, JSON_UNESCAPED_UNICODE), 40));
                                    $variant = ['changed' => 'primary', 'unchanged' => 'gray', 'invalid' => 'danger', 'unknown' => 'warning', 'forbidden' => 'warning'][$row['status']] ?? 'gray';
                                @endphp
                                <tr wire:key="import-{{ $row['key'] }}">
                                    <td class="px-3 py-2">
                                        @if ($row['status'] === 'changed')
                                            <input type="checkbox" class="dk-checkbox" value="{{ $row['key'] }}" wire:model="importSelected" aria-label="{{ $row['label'] }}">
                                        @endif
                                    </td>
                                    <td class="px-3 py-2">
                                        <div class="font-medium text-gray-900 dark:text-gray-100">{{ $row['label'] }}</div>
                                        <div class="text-xs text-gray-500" dir="ltr">{{ $row['key'] }}</div>
                                    </td>
                                    <td class="px-3 py-2 text-gray-500">{{ $show($row['old']) }}</td>
                                    <td class="px-3 py-2">{{ $show($row['new']) }}</td>
                                    <td class="px-3 py-2">
                                        <x-dk::badge :variant="$variant">{{ __('dk::settings.page.status_'.$row['status']) }}</x-dk::badge>
                                        @if ($row['error'])<div class="mt-1 text-xs text-danger-600">{{ $row['error'] }}</div>@endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        <x-slot:footer>
            <x-dk::button variant="ghost" wire:click="resetImport">{{ __('dk::ui.table.reset') }}</x-dk::button>
            <x-dk::button icon="check" wire:click="applyImport" wire:loading.attr="disabled" wire:target="applyImport" :disabled="$importRows === []">{{ __('dk::settings.page.apply') }}</x-dk::button>
        </x-slot:footer>
    </x-dk::drawer>
</div>
