{{-- $page = isi (student) | hasil (results) | pertanyaan (questions) --}}
@php $t = fn (string $k, array $r = []) => __('siakad::siakad.edom.'.$k, $r); @endphp
<x-dk::layouts.admin :title="$t($page.'_title')" :description="$t($page.'_description')"
                     :breadcrumbs="[__($page === 'isi' ? 'siakad::siakad.menu.group_saya' : 'siakad::siakad.menu.group') => null, $t($page.'_title') => null]">
    @if ($page === 'pertanyaan')
        @can('siakad.edom.create')
            <x-slot:actions>
                <x-dk::button icon="plus" @click="dk.drawer.open('siakad-edom-pertanyaan-form')">{{ $t('create') }}</x-dk::button>
            </x-slot:actions>
        @endcan
        <div data-help="{{ $t('help.questions') }}">@livewire('siakad-edom-pertanyaan-table')</div>
        <x-slot:drawers>
            @canany(['siakad.edom.create', 'siakad.edom.update'])
                @livewire('siakad-edom-pertanyaan-form')
            @endcanany
        </x-slot:drawers>
    @else
        @livewire('siakad-edom-'.$page)
    @endif
</x-dk::layouts.admin>
