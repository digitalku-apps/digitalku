@php $banners = app(\Digitalku\Core\UI\BannerRegistry::class)->active(); @endphp
@foreach ($banners as $banner)
    @php
        $styles = [
            'danger' => 'bg-danger-600 text-danger-fg',
            'warning' => 'bg-warning-100 text-warning-900 dark:bg-warning-900 dark:text-warning-100',
            'info' => 'bg-info-50 text-info-900 dark:bg-info-950 dark:text-info-100',
        ];
    @endphp
    <div role="status" class="flex flex-wrap items-center justify-center gap-x-3 gap-y-1 px-4 py-2 text-center text-sm {{ $styles[$banner->type] ?? $styles['info'] }}">
        <span>{{ $banner->message }}</span>
        @if ($banner->actionLabel && $banner->actionUrl && $banner->actionMethod === 'post')
            <form method="POST" action="{{ $banner->actionUrl }}" class="inline">
                @csrf
                <button type="submit" class="font-semibold underline underline-offset-2">{{ $banner->actionLabel }}</button>
            </form>
        @elseif ($banner->actionLabel && $banner->actionUrl)
            <a href="{{ $banner->actionUrl }}" class="font-semibold underline underline-offset-2">{{ $banner->actionLabel }}</a>
        @endif
        @if ($banner->dismissUrl)
            <form method="POST" action="{{ $banner->dismissUrl }}" class="inline">
                @csrf
                <button type="submit" class="opacity-70 hover:opacity-100" aria-label="{{ __('dk::ui.dismiss') }}"><x-dk::icon name="x" class="size-4" /></button>
            </form>
        @endif
    </div>
@endforeach
