{{-- Complaints from the public (spec 50 §11). --}}
@php($t = fn (string $k) => __("desa::desa.pengaduan.{$k}"))
<x-dk::layouts.admin :title="$t('title')" :description="$t('description')"
                     :breadcrumbs="[__('desa::desa.menu.group_layanan') => null, $t('title') => null]">
    <div class="mb-4 grid gap-4 sm:grid-cols-3" data-pengaduan-ringkasan data-help="{{ $t('help.ringkasan') }}">
        <x-dk::stat-card variant="info" icon="inbox" :label="$t('status_baru')" :value="$baru" />
        <x-dk::stat-card variant="warning" icon="loader" :label="$t('status_diproses')" :value="$diproses" />
        <x-dk::stat-card variant="success" icon="circle-check" :label="$t('status_selesai')" :value="$selesai" />
    </div>

    <div data-help="{{ $t('help.table') }}">
        @livewire('desa-pengaduan-table')
    </div>

    <x-slot:drawers>
        @livewire('desa-pengaduan-proses')
    </x-slot:drawers>
</x-dk::layouts.admin>
