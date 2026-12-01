<div>
    <x-dk::drawer name="custom-code-history" :title="__('dk::theme.custom_code.history')" size="lg" :confirm-dirty="false">
        @if ($versions->isEmpty())
            <x-dk::empty-state icon="history" :title="__('dk::theme.custom_code.no_history')" />
        @else
            <ul class="divide-y divide-gray-200 rounded-md border border-gray-200 dark:divide-gray-800 dark:border-gray-800">
                @foreach ($versions as $version)
                    <li wire:key="ccv-{{ $version->id }}" class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 text-sm">
                        <div>
                            <div class="font-medium text-gray-900 dark:text-gray-100">{{ $version->created_at?->translatedFormat('d M Y H:i') }}@if ($loop->first) <x-dk::badge variant="primary">{{ __('dk::theme.custom_code.latest') }}</x-dk::badge>@endif</div>
                            <div class="text-xs text-gray-500">{{ $users[$version->user_id] ?? '—' }} · CSS {{ number_format(strlen((string) $version->css)) }} B · JS {{ number_format(strlen((string) $version->js_head) + strlen((string) $version->js_body)) }} B</div>
                        </div>
                        <div class="flex gap-2">
                            <x-dk::button variant="ghost" size="sm" icon="eye" wire:click="show({{ $version->id }})">{{ __('dk::theme.custom_code.view') }}</x-dk::button>
                            @unless ($loop->first)
                                <x-dk::button variant="outline" size="sm" icon="rotate-ccw"
                                    @click="dk.confirm({ message: {{ Js::from(__('dk::theme.custom_code.restore_confirm')) }} }).then(ok => ok && $wire.restore({{ $version->id }}))">{{ __('dk::theme.custom_code.restore') }}</x-dk::button>
                            @endunless
                        </div>
                    </li>
                @endforeach
            </ul>

            @if ($current)
                <div class="mt-4 space-y-3">
                    @foreach (['css' => 'CSS', 'js_head' => __('dk::theme.custom_code.js_head'), 'js_body' => __('dk::theme.custom_code.js_body')] as $field => $label)
                        <div>
                            <div class="dk-label">{{ $label }}</div>
                            <pre dir="ltr" class="max-h-60 overflow-auto rounded-md bg-gray-50 p-3 text-xs dark:bg-gray-900">{{ $current->{$field} ?: '—' }}</pre>
                        </div>
                    @endforeach
                </div>
            @endif
        @endif
    </x-dk::drawer>
</div>
