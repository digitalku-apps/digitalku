{{-- Village reports (letters, outgoing-letter register, complaints) for a period. --}}
@php($t = fn (string $k) => __("desa::desa.laporan.{$k}"))
<x-dk::layouts.admin :title="$t('title')" :description="$t('description')"
                     :breadcrumbs="[__('desa::desa.menu.group_laporan') => null, $t('title') => null]">
    @livewire('desa-laporan')
</x-dk::layouts.admin>
