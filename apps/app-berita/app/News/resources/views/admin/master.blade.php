{{-- Generic master page: table + create/edit drawer. $master = rubrik | tag | topik | penulis --}}
@php($t = fn (string $k) => __("news::news.{$master}.{$k}"))
<x-dk::layouts.admin :title="$t('title')" :description="$t('description')"
                     :breadcrumbs="[__('news::news.menu.group_berita') => null, $t('title') => null]">
    @can("news.{$master}.create")
        <x-slot:actions>
            <x-dk::button icon="plus" @click="dk.drawer.open('news-{{ $master }}-form')" data-help="{{ $t('help.create') }}" data-news-create>{{ $t('create') }}</x-dk::button>
        </x-slot:actions>
    @endcan

    <div data-help="{{ $t('help.table') }}">
        @livewire("news-{$master}-table")
    </div>

    <x-slot:drawers>
        @canany(["news.{$master}.create", "news.{$master}.update"])
            @livewire("news-{$master}-form")
        @endcanany
    </x-slot:drawers>
</x-dk::layouts.admin>
