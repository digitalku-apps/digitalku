@php
    $d = app(\App\News\Statistik\Dasbor::class)->terbaca();
    $t = fn (string $k, array $r = []) => __('news::news.dasbor.'.$k, $r);
@endphp
<x-dk::card :title="$t('terbaca')" data-news-widget="terbaca">
    @forelse ($d as $a)
        <div class="flex justify-between gap-2 border-b border-gray-100 py-1.5 text-sm last:border-0 dark:border-gray-800">
            <a href="{{ $a['edit'] }}" wire:navigate class="truncate hover:underline">{{ $a['judul'] }}</a>
            <span class="shrink-0 font-semibold tabular-nums">{{ number_format($a['jumlah'], 0, ',', '.') }}</span>
        </div>
    @empty
        <p class="text-sm text-gray-500">{{ $t('belum_dibaca') }}</p>
    @endforelse
</x-dk::card>
