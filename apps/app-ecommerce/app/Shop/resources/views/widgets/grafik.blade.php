@php
    $h = app(\App\Shop\Laporan\Dasbor::class)->grafik();
    $t = fn (string $k, array $r = []) => __('shop::shop.dasbor.'.$k, $r);
@endphp
<x-dk::card :title="$t('grafik')" data-shop-widget="grafik">
    <x-slot:actions><a href="{{ route('dk.shop.admin.laporan') }}" wire:navigate class="text-sm font-medium text-primary-600 hover:underline">{{ $t('laporan') }}</a></x-slot:actions>
    <x-dk::chart type="bar" :height="220" :label="$t('grafik')"
                 :labels="array_map(fn ($r) => \Illuminate\Support\Carbon::parse($r['tanggal'])->translatedFormat('j M'), $h)"
                 :series="[['name' => __('shop::shop.laporan.omzet'), 'data' => array_column($h, 'omzet')]]" />
</x-dk::card>
