<div class="space-y-6">
    <x-dk::card>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span @class(['flex size-11 items-center justify-center rounded-full',
                    'bg-success-50 text-success-600 dark:bg-success-950' => $overall->value === 'ok',
                    'bg-warning-50 text-warning-600 dark:bg-warning-950' => $overall->value === 'warning',
                    'bg-danger-50 text-danger-600 dark:bg-danger-950' => $overall->value === 'failed'])>
                    <x-dk::icon :name="$overall->icon()" class="size-6" />
                </span>
                <div>
                    <p class="font-semibold text-gray-900 dark:text-gray-100">{{ __('dk::health.overall.'.$overall->value) }}</p>
                    <p class="text-sm text-gray-500">
                        {{ __('dk::health.summary', ['ok' => $counts['ok'], 'warning' => $counts['warning'], 'failed' => $counts['failed']]) }}
                        @if ($lastRun) · {{ __('dk::health.last_run', ['time' => $lastRun->diffForHumans()]) }}@endif
                    </p>
                </div>
            </div>
            <x-dk::button variant="outline" icon="refresh-cw" wire:click="runChecks" wire:loading.attr="disabled" wire:target="runChecks">
                <span wire:loading.remove wire:target="runChecks">{{ __('dk::health.run') }}</span>
                <span wire:loading wire:target="runChecks">{{ __('dk::health.running') }}</span>
            </x-dk::button>
        </div>
    </x-dk::card>

    <div class="grid gap-6 lg:grid-cols-2">
        @foreach ($registry->groups() as $groupKey => $group)
            @php $checks = array_filter($registry->checks(), fn ($c) => $c['group'] === $groupKey); @endphp
            @continue($checks === [])
            <x-dk::card :title="$group['label']->resolve()" :padding="false">
                <ul class="divide-y divide-gray-200 dark:divide-gray-800">
                    @foreach ($checks as $key => $check)
                        @php $result = $results[$key] ?? null; @endphp
                        <li class="flex gap-3 px-5 py-3" data-check="{{ $key }}" data-status="{{ $result?->status->value }}">
                            @if ($result)
                                <x-dk::icon :name="$result->status->icon()" @class(['mt-0.5 size-5 shrink-0',
                                    'text-success-600' => $result->status->value === 'ok', 'text-warning-600' => $result->status->value === 'warning',
                                    'text-danger-600' => $result->status->value === 'failed', 'text-gray-400' => $result->status->value === 'skipped']) />
                            @endif
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $check['label']->resolve() }}</p>
                                <p class="text-sm text-gray-600 dark:text-gray-400">{{ $result?->message ?? __('dk::health.not_run') }}</p>
                                @if ($result?->hint)
                                    <p class="mt-1 break-words text-xs text-gray-500" dir="auto">{{ $result->hint }}</p>
                                @endif
                                @if ($result?->actionUrl)
                                    <a href="{{ $result->actionUrl }}" class="mt-1 inline-block text-xs font-medium text-primary-600 hover:underline">{{ __('dk::health.fix') }} →</a>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            </x-dk::card>
        @endforeach
    </div>
</div>
