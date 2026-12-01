<div class="space-y-4">
    <p class="text-sm text-gray-500">{{ __('dk::modules.core_version', ['version' => $coreVersion]) }}</p>

    @forelse ($rows as $row)
        @php
            $module = $row['module'];
            $name = $module->name;
            $variant = ['enabled' => 'success', 'disabled' => 'warning', 'not_installed' => 'gray'][$row['status']];
        @endphp
        <x-dk::card data-module="{{ $name }}">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="min-w-0 flex-1 space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="font-semibold text-gray-900 dark:text-gray-100">{{ $module->title() }}</h2>
                        <x-dk::badge :variant="$variant" dot>{{ __('dk::modules.status.'.$row['status']) }}</x-dk::badge>
                        <span class="text-xs text-gray-500" dir="ltr">{{ $name }} · v{{ $module->version }}</span>
                    </div>
                    @php $description = $module->description[app()->getLocale()] ?? $module->description['en'] ?? null; @endphp
                    @if ($description)
                        <p class="text-sm text-gray-600 dark:text-gray-400">{{ $description }}</p>
                    @endif
                    @if ($module->requiredModules !== [] || $module->requiredCore)
                        <p class="text-xs text-gray-500">
                            {{ __('dk::modules.requires') }}:
                            <span dir="ltr">{{ collect(['core' => $module->requiredCore] + $module->requiredModules)->filter()->map(fn ($v, $k) => "$k $v")->implode(', ') }}</span>
                        </p>
                    @endif
                    @foreach ($row['problems'] as $problem)
                        <p class="text-xs text-danger-600" dir="ltr">{{ $problem }}</p>
                    @endforeach
                </div>

                @if ($canManage)
                    <div class="flex shrink-0 flex-wrap gap-2">
                        @if ($row['status'] === 'enabled')
                            <x-dk::button size="sm" variant="outline" icon="power" :disabled="$row['dependents'] !== []"
                                          :title="$row['dependents'] ? __('dk::modules.needed_by', ['modules' => implode(', ', $row['dependents'])]) : null"
                                          wire:click="disable({{ Js::from($name) }})" wire:loading.attr="disabled">
                                {{ __('dk::modules.actions.disable') }}
                            </x-dk::button>
                        @else
                            <x-dk::button size="sm" icon="power" :disabled="$row['problems'] !== []"
                                          wire:click="enable({{ Js::from($name) }})" wire:loading.attr="disabled">
                                {{ __($row['status'] === 'not_installed' ? 'dk::modules.actions.install' : 'dk::modules.actions.enable') }}
                            </x-dk::button>
                        @endif
                        @if ($row['status'] !== 'not_installed')
                            <x-dk::button size="sm" variant="danger" icon="trash-2" :disabled="$row['requiredBy'] !== []"
                                          :title="$row['requiredBy'] ? __('dk::modules.needed_by', ['modules' => implode(', ', $row['requiredBy'])]) : null"
                                          @click="dk.confirm({ title: {{ Js::from(__('dk::modules.uninstall.title', ['name' => $module->title()])) }}, message: {{ Js::from(__('dk::modules.uninstall.message')) }}, confirmText: {{ Js::from(__('dk::modules.actions.uninstall')) }}, danger: true }).then(ok => ok && $wire.uninstall({{ Js::from($name) }}))">
                                {{ __('dk::modules.actions.uninstall') }}
                            </x-dk::button>
                        @endif
                    </div>
                @endif
            </div>
            @if ($row['dependents'] !== [])
                <p class="mt-3 text-xs text-gray-500">{{ __('dk::modules.needed_by', ['modules' => implode(', ', $row['dependents'])]) }}</p>
            @endif
        </x-dk::card>
    @empty
        <x-dk::empty-state icon="puzzle" :title="__('dk::modules.empty')" />
    @endforelse
</div>
