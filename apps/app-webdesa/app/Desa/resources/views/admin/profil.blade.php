@php($t = fn (string $k) => __("desa::desa.profil.{$k}"))
<x-dk::layouts.admin :title="$t('title')" :description="$t('description')"
                     :breadcrumbs="[__('desa::desa.menu.group_desa') => null, $t('title') => null]">
    <div data-help="{{ $t('help.form') }}" data-desa-profil>
        @livewire('desa-profil-form')
    </div>
</x-dk::layouts.admin>
