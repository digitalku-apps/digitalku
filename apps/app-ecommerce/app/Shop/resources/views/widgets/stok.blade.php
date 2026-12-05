@php
    $d = app(\App\Shop\Laporan\Dasbor::class)->stokMenipis();
    $t = fn (string $k, array $r = []) => __('shop::shop.dasbor.'.$k, $r);
@endphp
<x-dk::card :title="$t('stok_menipis', ['n' => $d['jumlah']])" data-shop-widget="stok">
    <x-slot:actions><a href="{{ route('dk.shop.admin.stok') }}" wire:navigate class="text-sm font-medium text-primary-600 hover:underline">{{ $t('buka') }}</a></x-slot:actions>
    @forelse ($d['daftar'] as $v)
        <div class="flex justify-between border-b border-gray-100 py-1.5 text-sm last:border-0 dark:border-gray-800"><span class="truncate">{{ $v['nama'] }}</span>
            <span @class(['font-semibold tabular-nums', 'text-danger-600' => $v['stok'] <= 0, 'text-warning-600' => $v['stok'] > 0])>{{ $v['stok'] }}</span></div>
    @empty
        <p class="text-sm text-gray-500">{{ $t('stok_aman') }}</p>
    @endforelse
</x-dk::card>
