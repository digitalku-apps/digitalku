<x-dk::layouts.admin :title="__('news::news.artikel.title')" :description="__('news::news.artikel.description')"
                     :breadcrumbs="[__('news::news.menu.group_berita') => null, __('news::news.artikel.title') => null]">
    @can('news.artikel.create')
        <x-slot:actions>
            <x-dk::button icon="plus" :href="route('dk.news.admin.artikel.create')" data-help="{{ __('news::news.artikel.help.create') }}" data-news-create>{{ __('news::news.artikel.create') }}</x-dk::button>
        </x-slot:actions>
    @endcan

    <div data-help="{{ __('news::news.artikel.help.table') }}">
        @livewire('news-artikel-table')
    </div>
</x-dk::layouts.admin>
