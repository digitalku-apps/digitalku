<x-dk::layouts.admin :title="$kelas->label()" :description="$kelas->semester?->name().' · '.$kelas->prodi?->label()"
                     :breadcrumbs="[__('siakad::siakad.menu.group') => null, __('siakad::siakad.kelas.title') => route('dk.siakad.admin.kelas'), $kelas->label() => null]">
    <livewire:siakad-kelas-detail :kelas-id="$kelas->id" />
</x-dk::layouts.admin>
