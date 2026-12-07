@php
    $d = app(\App\Desa\Laporan\Dasbor::class)->konten();
    $t = fn (string $k, array $r = []) => __('desa::desa.dasbor.'.$k, $r);
@endphp
<x-dk::card :title="$t('konten')" data-desa-widget="konten">
    <x-slot:actions><a href="{{ route('dk.desa.admin.kabar') }}" wire:navigate class="text-sm font-medium text-primary-600 hover:underline">{{ $t('buka_kabar') }}</a></x-slot:actions>
    <div class="flex justify-between gap-2 border-b border-gray-100 py-1.5 text-sm dark:border-gray-800" data-stat="terbit_bulan_ini"><span>{{ $t('terbit_bulan_ini') }}</span><span class="font-semibold tabular-nums">{{ $d['terbit_bulan_ini'] }}</span></div>
    <div class="flex justify-between gap-2 border-b border-gray-100 py-1.5 text-sm dark:border-gray-800" data-stat="draf"><span>{{ $t('draf') }}</span><span class="font-semibold tabular-nums">{{ $d['draf'] }}</span></div>
    <h3 class="mt-3 text-xs font-semibold uppercase text-gray-500">{{ $t('agenda') }}</h3>
    @forelse ($d['agenda'] as $a)
        <div class="py-1 text-sm"><span class="block truncate">{{ $a['judul'] }}</span><span class="text-xs text-gray-500">{{ $a['mulai'] }}</span></div>
    @empty
        <p class="py-1 text-sm text-gray-500">{{ $t('agenda_kosong') }}</p>
    @endforelse
</x-dk::card>
