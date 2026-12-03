@php
    $d = app(\App\Siakad\Support\Dasbor::class)->keuangan();
    $t = fn (string $k, array $r = []) => __('siakad::siakad.dasbor.'.$k, $r);
    $rp = fn ($n) => \App\Siakad\Keuangan\Kasir::rupiah($n);
@endphp
<x-dk::card :title="__('siakad::siakad.menu.keuangan')" data-siakad-widget="keuangan">
    <x-slot:actions><a href="{{ route('dk.siakad.admin.keuangan.tagihan') }}" wire:navigate class="text-sm font-medium text-primary-600 hover:underline">{{ $t('open') }}</a></x-slot:actions>
    <dl class="grid grid-cols-3 gap-2 text-center">
        <div class="rounded-md bg-primary-50 px-2 py-3 dark:bg-primary-950/40"><dt class="text-xs text-gray-600 dark:text-gray-300">{{ $t('bills_open') }}</dt><dd class="text-xl font-semibold tabular-nums">{{ $d['terbuka'] }}</dd></div>
        <div class="rounded-md bg-danger-50 px-2 py-3 dark:bg-danger-950/40"><dt class="text-xs text-gray-600 dark:text-gray-300">{{ $t('bills_remaining') }}</dt><dd class="text-base font-semibold tabular-nums">{{ $rp($d['sisa']) }}</dd></div>
        <div class="rounded-md bg-warning-50 px-2 py-3 dark:bg-warning-950/40">
            <dt class="text-xs text-gray-600 dark:text-gray-300">{{ $t('payments_waiting') }}</dt>
            <dd @class(['text-xl font-semibold tabular-nums', 'text-warning-600' => $d['menunggu'] > 0])>
                @can('siakad.tagihan.verify')<a href="{{ route('dk.siakad.admin.keuangan.pembayaran') }}" wire:navigate class="hover:underline">{{ $d['menunggu'] }}</a>@else{{ $d['menunggu'] }}@endcan
            </dd>
        </div>
    </dl>
    @if ($d['semester_total'] > 0)
        @php $pct = min(100, (int) round($d['semester_dibayar'] / $d['semester_total'] * 100)); @endphp
        <div class="mt-4" data-siakad-paid-progress>
            <div class="mb-1 flex justify-between text-xs text-gray-500"><span>{{ $t('paid_term', ['paid' => $rp($d['semester_dibayar']), 'total' => $rp($d['semester_total'])]) }}</span><span class="tabular-nums">{{ $pct }}%</span></div>
            <div class="h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800"><div class="h-full rounded-full bg-success-500" style="width: {{ $pct }}%"></div></div>
        </div>
    @endif
</x-dk::card>
