@php
    $d = app(\App\News\Statistik\Dasbor::class)->produksi();
    $t = fn (string $k, array $r = []) => __('news::news.dasbor.'.$k, $r);
@endphp
<x-dk::card :title="$t('produksi')" data-news-widget="produksi">
    @forelse ($d as $p)
        <div class="flex justify-between gap-2 border-b border-gray-100 py-1.5 text-sm last:border-0 dark:border-gray-800">
            <span class="truncate">{{ $p['nama'] }}</span><span class="shrink-0 font-semibold tabular-nums">{{ $p['jumlah'] }}</span>
        </div>
    @empty
        <p class="text-sm text-gray-500">{{ $t('belum_produksi') }}</p>
    @endforelse
</x-dk::card>
