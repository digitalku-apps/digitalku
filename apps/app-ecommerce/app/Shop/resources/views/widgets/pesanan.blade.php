@php
    $d = app(\App\Shop\Laporan\Dasbor::class)->pesanan();
    $t = fn (string $k, array $r = []) => __('shop::shop.dasbor.'.$k, $r);
    $rp = fn ($n) => \App\Shop\Support\Rupiah::format((int) $n);
    $url = fn (string $status) => route('dk.shop.admin.pesanan', ['f' => ['status' => $status]]);
@endphp
<x-dk::card :title="$t('penjualan')" data-shop-widget="pesanan">
    <x-slot:actions><a href="{{ route('dk.shop.admin.pesanan') }}" wire:navigate class="text-sm font-medium text-primary-600 hover:underline">{{ $t('buka') }}</a></x-slot:actions>
    <div class="mb-4 flex items-end justify-between gap-2">
        <div><p class="text-xs text-gray-500">{{ $t('hari_ini') }}</p><p class="text-2xl font-semibold tabular-nums" data-omzet-hari-ini>{{ $rp($d['hari_ini']['omzet']) }}</p></div>
        <p class="text-end text-xs text-gray-500">{{ $t('transaksi', ['n' => $d['hari_ini']['transaksi']]) }}<br>{{ $t('kemarin', ['omzet' => $rp($d['kemarin'])]) }}</p>
    </div>
    <dl class="grid grid-cols-2 gap-2 text-center sm:grid-cols-4">
        @foreach ([['menunggu_bayar', 'bg-warning-600 dark:bg-warning-700', 'menunggu-bayar'], ['bukti', 'bg-danger-600 dark:bg-danger-700', null], ['perlu_proses', 'bg-primary-600 dark:bg-primary-700', 'dibayar'], ['perlu_kirim', 'bg-info-600 dark:bg-info-700', 'diproses']] as [$k, $warna, $status])
            <div class="rounded-md px-2 py-3 text-white {{ $warna }}">
                <dt class="text-xs text-white">{{ $t($k) }}</dt>
                <dd class="text-xl font-semibold tabular-nums">@if ($status)<a href="{{ $url($status) }}" wire:navigate class="hover:underline">{{ $d[$k] }}</a>@else{{ $d[$k] }}@endif</dd>
            </div>
        @endforeach
    </dl>
</x-dk::card>
