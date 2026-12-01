{{-- Permission matrix: group → resource → action, with "select all" per group and per resource. --}}
@php
    $allowed = array_flip($grantable);
    $actionLabel = fn (string $a) => \Illuminate\Support\Facades\Lang::has('dk::roles.actions_list.'.$a) ? __('dk::roles.actions_list.'.$a) : str_replace('_', ' ', $a);
@endphp
<div x-data="{
        perms: $wire.entangle({{ Js::from($path) }}),
        has(n) { return (this.perms || []).includes(n) },
        all(names) { return names.length > 0 && names.every(n => this.has(n)) },
        some(names) { return names.some(n => this.has(n)) },
        toggle(names) {
            const on = ! this.all(names);
            const rest = (this.perms || []).filter(n => ! names.includes(n));
            this.perms = on ? [...rest, ...names] : rest;
        },
     }" class="space-y-4" data-permission-matrix>
    @if ($error)<p class="text-xs text-danger-600">{{ $error }}</p>@endif
    @if (count($grantable) < count($field->getOptions()))
        <p class="text-xs text-gray-500">{{ __('dk::roles.form.locked_help') }}</p>
    @endif

    @foreach ($permissionGroups as $group)
        @php $groupNames = array_values(array_filter($group->names(), fn ($n) => isset($allowed[$n]))); @endphp
        <div class="rounded-lg border border-gray-200 dark:border-gray-800" data-group="{{ $group->key }}">
            <label class="flex items-center gap-2 border-b border-gray-200 bg-gray-50 px-4 py-2.5 text-sm font-semibold text-gray-900 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-100">
                <input type="checkbox" class="size-4 rounded border-gray-300 accent-primary-600 disabled:opacity-40 dark:border-gray-600" @disabled($groupNames === [])
                       :checked="all({{ Js::from($groupNames) }})" :indeterminate="some({{ Js::from($groupNames) }}) && ! all({{ Js::from($groupNames) }})"
                       @change="toggle({{ Js::from($groupNames) }})">
                {{ $group->label->resolve() }}
            </label>
            <div class="divide-y divide-gray-100 dark:divide-gray-800">
                @foreach ($group->resources() as $resource => $definition)
                    @php
                        $names = array_map(fn ($a) => "{$group->key}.{$resource}.{$a}", $definition['actions']);
                        $editable = array_values(array_filter($names, fn ($n) => isset($allowed[$n])));
                    @endphp
                    <div class="flex flex-col gap-2 px-4 py-2.5 sm:flex-row sm:items-start">
                        <label class="flex w-48 shrink-0 items-center gap-2 text-sm text-gray-800 dark:text-gray-200">
                            <input type="checkbox" class="size-4 rounded border-gray-300 accent-primary-600 disabled:opacity-40 dark:border-gray-600" @disabled($editable === [])
                                   :checked="all({{ Js::from($editable) }})" :indeterminate="some({{ Js::from($editable) }}) && ! all({{ Js::from($editable) }})"
                                   @change="toggle({{ Js::from($editable) }})">
                            {{ $definition['label']?->resolve() ?? $resource }}
                        </label>
                        <div class="flex flex-wrap gap-x-4 gap-y-1.5">
                            @foreach ($definition['actions'] as $action)
                                @php $name = "{$group->key}.{$resource}.{$action}"; @endphp
                                <label class="inline-flex items-center gap-1.5 text-sm text-gray-600 dark:text-gray-400" title="{{ $name }}">
                                    <input type="checkbox" class="size-4 rounded border-gray-300 accent-primary-600 disabled:opacity-40 dark:border-gray-600" value="{{ $name }}" @disabled(! isset($allowed[$name]))
                                           :checked="has({{ Js::from($name) }})" @change="toggle([{{ Js::from($name) }}])">
                                    {{ $actionLabel($action) }}
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
