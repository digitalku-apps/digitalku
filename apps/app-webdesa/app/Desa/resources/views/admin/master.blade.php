{{-- Generic master page: table + create/edit drawer. $master = table/form key (desa-{master}-table / -form); optional extra header buttons in admin/actions/{master}; $izin = permission resource; $grup = menu group key --}}
@php($t = fn (string $k) => __("desa::desa.{$master}.{$k}"))
<x-dk::layouts.admin :title="$t('title')" :description="$t('description')"
                     :breadcrumbs="[__('desa::desa.menu.'.($grup ?? 'group_desa')) => null, $t('title') => null]">
    @can("desa.{$izin}.create")
        <x-slot:actions>
            @includeIf("desa::admin.actions.{$master}")
            <x-dk::button icon="plus" @click="dk.drawer.open('desa-{{ $master }}-form')" data-help="{{ $t('help.create') }}" data-desa-create>{{ $t('create') }}</x-dk::button>
        </x-slot:actions>
    @endcan

    <div data-help="{{ $t('help.table') }}">
        @livewire("desa-{$master}-table")
    </div>

    <x-slot:drawers>
        @canany(["desa.{$izin}.create", "desa.{$izin}.update"])
            @livewire("desa-{$master}-form")
        @endcanany
    </x-slot:drawers>
</x-dk::layouts.admin>
