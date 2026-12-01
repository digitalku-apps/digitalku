@php
    $registry = app(\Digitalku\Core\Health\HealthRegistry::class);
    $results = $registry->last();
@endphp
<x-dk::card :title="__('dk::menu.health')">
    <x-slot:actions><a href="{{ route('dk.admin.health') }}" class="text-sm font-medium text-primary-600 hover:underline">{{ __('dk::health.open') }}</a></x-slot:actions>
    @if ($results === null)
        <p class="text-sm text-gray-500">{{ __('dk::health.not_run') }}</p>
    @else
        @php $counts = \Digitalku\Core\Health\HealthRegistry::counts($results); $overall = \Digitalku\Core\Health\HealthRegistry::overall($results); @endphp
        <div class="flex items-center gap-3">
            <x-dk::badge :variant="$overall->variant()" dot>{{ __('dk::health.overall.'.$overall->value) }}</x-dk::badge>
        </div>
        <dl class="mt-4 grid grid-cols-3 gap-2 text-center">
            <div><dt class="text-xs text-gray-500">{{ __('dk::health.status.ok') }}</dt><dd class="text-xl font-semibold text-success-600">{{ $counts['ok'] }}</dd></div>
            <div><dt class="text-xs text-gray-500">{{ __('dk::health.status.warning') }}</dt><dd class="text-xl font-semibold text-warning-600">{{ $counts['warning'] }}</dd></div>
            <div><dt class="text-xs text-gray-500">{{ __('dk::health.status.failed') }}</dt><dd class="text-xl font-semibold text-danger-600">{{ $counts['failed'] }}</dd></div>
        </dl>
        @if ($at = $registry->lastRunAt())<p class="mt-3 text-xs text-gray-500">{{ __('dk::health.last_run', ['time' => $at->diffForHumans()]) }}</p>@endif
    @endif
</x-dk::card>
