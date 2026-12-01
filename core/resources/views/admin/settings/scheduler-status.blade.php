@php
    $scheduler = app(\Digitalku\Core\System\Scheduler::class);
    $last = $scheduler->last();
@endphp
<div class="space-y-3 rounded-md bg-gray-50 p-4 text-sm dark:bg-gray-900">
    <p>
        <span class="font-medium">{{ __('dk::system.scheduler.last_run') }}:</span>
        @if ($last)
            {{ $last['at']->diffForHumans() }} · {{ __('dk::health.via.'.$last['via']) }}
        @else
            <span class="text-danger-600">{{ __('dk::system.scheduler.never') }}</span>
        @endif
    </p>
    <div>
        <p class="font-medium">{{ __('dk::system.scheduler.cron_line') }}</p>
        <code class="mt-1 block overflow-x-auto whitespace-nowrap rounded bg-white px-3 py-2 text-xs dark:bg-gray-950" dir="ltr">{{ $scheduler->cronLine() }}</code>
    </div>
</div>
