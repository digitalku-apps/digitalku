@php
    $data = (array) $notification->data;
    $level = in_array($data['level'] ?? '', ['danger', 'warning', 'success', 'info', 'primary'], true) ? $data['level'] : 'primary';
    $tone = ['danger' => 'bg-danger-50 text-danger-600 dark:bg-danger-950', 'warning' => 'bg-warning-50 text-warning-600 dark:bg-warning-950',
        'success' => 'bg-success-50 text-success-600 dark:bg-success-950', 'info' => 'bg-info-50 text-info-600 dark:bg-info-950',
        'primary' => 'bg-primary-50 text-primary-600 dark:bg-primary-950'][$level];
@endphp
<span class="flex items-start gap-3">
    <span class="mt-0.5 inline-flex size-8 shrink-0 items-center justify-center rounded-full {{ $tone }}">
        <x-dk::icon :name="(string) ($data['icon'] ?? 'bell')" class="size-4" />
    </span>
    <span class="min-w-0 flex-1">
        <span @class(['block text-sm text-gray-900 dark:text-gray-100', 'font-semibold' => $notification->read_at === null])>{{ $data['title'] ?? '' }}</span>
        @if (! empty($data['body']))<span class="line-clamp-2 block text-xs text-gray-500">{{ $data['body'] }}</span>@endif
        <span class="block text-xs text-gray-400">{{ $notification->created_at?->diffForHumans() }}</span>
    </span>
    @if ($notification->read_at === null)<span class="mt-2 size-2 shrink-0 rounded-full bg-primary-500" aria-label="{{ __('dk::notifications.unread') }}"></span>@endif
</span>
