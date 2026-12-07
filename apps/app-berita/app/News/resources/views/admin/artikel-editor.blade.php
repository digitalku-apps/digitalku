@php($judul = $artikel ? __('news::news.artikel.edit') : __('news::news.artikel.create'))
<x-dk::layouts.admin :title="$judul"
                     :breadcrumbs="[__('news::news.menu.group_berita') => null, __('news::news.artikel.title') => route('dk.news.admin.artikel'), $judul => null]">
    @livewire('news-artikel-editor', ['id' => $artikel?->id])
</x-dk::layouts.admin>
