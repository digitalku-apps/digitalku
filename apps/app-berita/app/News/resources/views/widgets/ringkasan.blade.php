@php
    $d = app(\App\News\Statistik\Dasbor::class)->ringkasan();
    $t = fn (string $k, array $r = []) => __('news::news.dasbor.'.$k, $r);
    $n = fn ($v) => number_format((int) $v, 0, ',', '.');
    $kartu = [
        ['terbit_hari_ini', 'success', 'newspaper', null],
        ['review', 'warning', 'file-search', route('dk.news.admin.artikel', ['f' => ['status' => 'review']])],
        ['komentar', 'accent', 'message-square', auth()->user()?->can('news.komentar.view') ? route('dk.news.admin.komentar', ['f' => ['status' => 'menunggu']]) : null],
        ['pembaca_hari_ini', 'primary', 'eye', null],
    ];
@endphp
<x-dk::card :title="$t('redaksi')" data-news-widget="ringkasan">
    <x-slot:actions><a href="{{ route('dk.news.admin.artikel') }}" wire:navigate class="text-sm font-medium text-primary-600 hover:underline">{{ $t('buka') }}</a></x-slot:actions>
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach ($kartu as [$k, $variant, $icon, $url])
            <div data-stat="{{ $k }}">
                @if ($url)<a href="{{ $url }}" wire:navigate class="block">@endif
                <x-dk::stat-card :label="$t($k)" :value="$n($d[$k])" :variant="$variant" :icon="$icon" />
                @if ($url)</a>@endif
            </div>
        @endforeach
    </div>
    <p class="mt-3 text-xs text-gray-500" data-stat="pembaca_7">{{ $t('pembaca_7') }}: <span class="font-semibold tabular-nums">{{ $n($d['pembaca_7']) }}</span></p>
</x-dk::card>
