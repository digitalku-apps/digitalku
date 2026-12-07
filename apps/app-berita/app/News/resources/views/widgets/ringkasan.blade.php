@php
    $d = app(\App\News\Statistik\Dasbor::class)->ringkasan();
    $t = fn (string $k, array $r = []) => __('news::news.dasbor.'.$k, $r);
    $n = fn ($v) => number_format((int) $v, 0, ',', '.');
@endphp
<x-dk::card :title="$t('redaksi')" data-news-widget="ringkasan">
    <x-slot:actions><a href="{{ route('dk.news.admin.artikel') }}" wire:navigate class="text-sm font-medium text-primary-600 hover:underline">{{ $t('buka') }}</a></x-slot:actions>
    <dl class="grid grid-cols-2 gap-2 text-center sm:grid-cols-4">
        @foreach ([['terbit_hari_ini', 'bg-success-600 dark:bg-success-700', null], ['review', 'bg-warning-600 dark:bg-warning-700', route('dk.news.admin.artikel', ['f' => ['status' => 'review']])], ['pembaca_hari_ini', 'bg-primary-600 dark:bg-primary-700', null], ['pembaca_7', 'bg-info-600 dark:bg-info-700', null]] as [$k, $warna, $url])
            <div class="rounded-md px-2 py-3 text-white {{ $warna }}" data-stat="{{ $k }}">
                <dt class="text-xs text-white">{{ $t($k) }}</dt>
                <dd class="text-xl font-semibold tabular-nums">@if ($url)<a href="{{ $url }}" wire:navigate class="hover:underline">{{ $n($d[$k]) }}</a>@else{{ $n($d[$k]) }}@endif</dd>
            </div>
        @endforeach
    </dl>
</x-dk::card>
