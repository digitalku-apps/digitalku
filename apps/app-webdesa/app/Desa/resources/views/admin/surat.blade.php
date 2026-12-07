{{-- Letters: requests to process and the outgoing-letter archive (spec 50 §10). --}}
@php($t = fn (string $k) => __("desa::desa.surat.{$k}"))
<x-dk::layouts.admin :title="$t('title')" :description="$t('description')"
                     :breadcrumbs="[__('desa::desa.menu.group_layanan') => null, $t('title') => null]">
    @can('desa.surat.create')
        <x-slot:actions>
            <x-dk::button icon="plus" @click="dk.drawer.open('desa-surat-baru')" data-help="{{ $t('help.create') }}" data-desa-create>{{ $t('create') }}</x-dk::button>
        </x-slot:actions>
    @endcan

    @if ($menunggu > 0 || $ttd > 0)
        <div class="mb-4 grid gap-4 sm:grid-cols-2" data-surat-ringkasan>
            <x-dk::stat-card variant="info" icon="inbox" :label="$t('ringkasan_diajukan')" :value="$menunggu" />
            <x-dk::stat-card variant="accent" icon="pen-line" :label="$t('ringkasan_ttd')" :value="$ttd" />
        </div>
    @endif

    <div data-help="{{ $t('help.table') }}">
        @livewire('desa-surat-table')
    </div>

    <x-slot:drawers>
        @livewire('desa-surat-proses')
        @can('desa.surat.create')
            @livewire('desa-surat-baru')
        @endcan
    </x-slot:drawers>
</x-dk::layouts.admin>
