<x-dk::layouts.admin :title="__('news::news.komentar.title')" :description="__('news::news.komentar.description')"
                     :breadcrumbs="[__('news::news.menu.group_berita') => null, __('news::news.komentar.title') => null]">
    <div data-help="{{ __('news::news.komentar.help.table') }}">
        @livewire('news-komentar-table')
    </div>
    @can('news.komentar.blokir')
        <section class="mt-8" data-help="{{ __('news::news.komentar.help.blokir') }}" data-news-blokir>
            <h2 class="mb-3 text-base font-semibold">{{ __('news::news.komentar.blokir.title') }}</h2>
            @livewire('news-komentar-blokir-table')
        </section>
    @endcan
</x-dk::layouts.admin>
