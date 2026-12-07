@php($t = fn (string $k) => __("news::news.laporan.{$k}"))
<x-dk::layouts.admin :title="$t('title')" :description="$t('description')"
                     :breadcrumbs="[__('news::news.menu.group_laporan') => null, $t('title') => null]">
    @livewire('news-laporan')
</x-dk::layouts.admin>
