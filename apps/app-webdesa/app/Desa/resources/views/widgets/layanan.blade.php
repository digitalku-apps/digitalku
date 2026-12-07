@php
    $d = app(\App\Desa\Laporan\Dasbor::class)->layanan();
    $t = fn (string $k) => __('desa::desa.dasbor.'.$k);
    $u = auth()->user();
    $kartu = array_filter([
        $u?->can('desa.surat.view') ? ['surat_diajukan', 'info', 'inbox', route('dk.desa.admin.surat', ['f' => ['status' => 'diajukan']])] : null,
        $u?->can('desa.surat.view') ? ['surat_ttd', 'accent', 'pen-line', route('dk.desa.admin.surat', ['f' => ['status' => 'menunggu_ttd']])] : null,
        $u?->can('desa.pengaduan.view') ? ['pengaduan_baru', 'warning', 'message-square-warning', route('dk.desa.admin.pengaduan', ['f' => ['status' => 'baru']])] : null,
        $u?->can('desa.penduduk.view') ? ['penduduk', 'primary', 'users', route('dk.desa.admin.penduduk')] : null,
    ]);
@endphp
<x-dk::card :title="$t('layanan')" data-desa-widget="layanan">
    <div class="grid grid-cols-2 gap-3">
        @foreach ($kartu as [$k, $variant, $icon, $url])
            <a href="{{ $url }}" wire:navigate class="block" data-stat="{{ $k }}">
                <x-dk::stat-card :label="$t($k)" :value="number_format($d[$k], 0, ',', '.')" :variant="$variant" :icon="$icon" />
            </a>
        @endforeach
    </div>
</x-dk::card>
