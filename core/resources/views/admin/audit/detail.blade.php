@php
    $show = fn ($v) => is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) : (is_bool($v) ? ($v ? 'true' : 'false') : (string) ($v ?? ''));
@endphp
<div>
    <x-dk::drawer name="audit-detail" :title="__('dk::audit.detail')" size="lg" :confirm-dirty="false"
                  x-on:dk-drawer-open.window="if ($event.detail.name === name) $wire.open($event.detail.params ?? {})">
        @if ($entry)
            <dl class="grid grid-cols-1 gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                <div><dt class="text-gray-500">{{ __('dk::audit.columns.event') }}</dt><dd class="font-medium">{{ $entry->eventLabel() }} <span class="text-xs text-gray-400">({{ $entry->event }})</span></dd></div>
                <div><dt class="text-gray-500">{{ __('dk::audit.columns.time') }}</dt><dd class="font-medium">{{ $entry->created_at?->setTimezone((string) preference('general.regional.timezone', null, config('app.timezone')))->format((string) preference('general.regional.date_format', null, 'd/m/Y').' H:i:s') }}</dd></div>
                <div><dt class="text-gray-500">{{ __('dk::audit.columns.user') }}</dt><dd class="font-medium">{{ $entry->causer?->getAttribute('name') ?? __('dk::audit.system') }}</dd></div>
                @if ($entry->impersonator_id)
                    <div><dt class="text-gray-500">{{ __('dk::audit.impersonator') }}</dt><dd class="font-medium">#{{ $entry->impersonator_id }}</dd></div>
                @endif
                <div><dt class="text-gray-500">{{ __('dk::audit.columns.module') }}</dt><dd><x-dk::badge>{{ $entry->log_name }}</x-dk::badge></dd></div>
                <div><dt class="text-gray-500">{{ __('dk::audit.columns.subject') }}</dt><dd class="font-medium">{{ $entry->subjectLabel() ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">{{ __('dk::audit.columns.ip') }}</dt><dd class="font-mono">{{ $entry->ip ?? '—' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-gray-500">{{ __('dk::audit.columns.user_agent') }}</dt><dd class="break-all text-xs">{{ $entry->user_agent ?? '—' }}</dd></div>
            </dl>

            @if ($diff = $entry->diff())
                <h3 class="mt-6 mb-2 text-sm font-semibold">{{ __('dk::audit.columns.changes') }}</h3>
                <div class="overflow-x-auto rounded-md border border-gray-200 dark:border-gray-800">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 text-xs text-gray-500 uppercase dark:bg-gray-900">
                            <tr><th class="px-3 py-2 text-start">{{ __('dk::audit.field') }}</th><th class="px-3 py-2 text-start">{{ __('dk::audit.old') }}</th><th class="px-3 py-2 text-start">{{ __('dk::audit.new') }}</th></tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                            @foreach ($diff as $field => $pair)
                                <tr class="align-top" data-field="{{ $field }}">
                                    <td class="px-3 py-2 font-mono text-xs">{{ $field }}</td>
                                    <td class="px-3 py-2"><pre class="text-xs whitespace-pre-wrap break-all text-danger-700 dark:text-danger-300">{{ $show($pair['old']) }}</pre></td>
                                    <td class="px-3 py-2"><pre class="text-xs whitespace-pre-wrap break-all text-success-700 dark:text-success-300">{{ $show($pair['new']) }}</pre></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($entry->properties?->isNotEmpty())
                <h3 class="mt-6 mb-2 text-sm font-semibold">{{ __('dk::audit.columns.properties') }}</h3>
                <pre class="overflow-x-auto rounded-md bg-gray-50 p-3 text-xs dark:bg-gray-900">{{ $show($entry->properties->toArray()) }}</pre>
            @endif
        @else
            <x-dk::skeleton :lines="6" />
        @endif
    </x-dk::drawer>
</div>
