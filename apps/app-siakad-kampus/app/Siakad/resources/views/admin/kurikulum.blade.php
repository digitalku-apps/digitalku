<x-dk::layouts.admin :title="$kurikulum->nama" :description="$kurikulum->prodi?->label().' · '.__('siakad::siakad.kurikulum.tahun_mulai').' '.$kurikulum->tahun_mulai"
                     :breadcrumbs="[__('siakad::siakad.menu.group') => null, __('siakad::siakad.kurikulum.title') => route('dk.siakad.admin.kurikulum'), $kurikulum->nama => null]">
    <livewire:siakad-kurikulum-isi :kurikulum-id="$kurikulum->id" />
</x-dk::layouts.admin>
