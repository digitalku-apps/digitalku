@php $t = fn (string $k, array $r = []) => __('siakad::siakad.presensi.'.$k, $r); @endphp
<x-dk::layouts.admin :title="$t('teaching')" :description="$semester?->name()"
                     :breadcrumbs="[__('siakad::siakad.menu.group') => null, $t('teaching') => null]">
    @if ($dosen === null)
        <x-dk::empty-state icon="user-round-x" :title="__('siakad::siakad.krs.not_dosen')" :description="__('siakad::siakad.krs.not_dosen_help')" />
    @elseif ($kelas->isEmpty())
        <x-dk::empty-state icon="presentation" :title="$t('no_classes')" />
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3" data-siakad-teaching data-help="{{ $t('help.teaching') }}">
            @foreach ($kelas as $k)
                <x-dk::card wire:key="mg-{{ $k->id }}">
                    <p class="font-medium text-gray-900 dark:text-gray-100">{{ $k->label() }}</p>
                    <p class="mt-1 text-xs text-gray-500">{{ $k->jadwal->map(fn ($j) => $j->waktu().($j->ruang ? ' · '.$j->ruang->kode : ''))->implode('; ') ?: '—' }}</p>
                    <p class="mt-3 text-sm text-gray-600 dark:text-gray-400">{{ $t('teaching_stats', ['held' => $k->pertemuan_count, 'participants' => $peserta[$k->id] ?? 0]) }}</p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <x-dk::button size="sm" icon="clipboard-check" :href="route('dk.siakad.admin.presensi.kelas', $k->id)">{{ $t('fill') }}</x-dk::button>
                        <x-dk::button size="sm" variant="outline" icon="graduation-cap" :href="route('dk.siakad.admin.nilai.kelas', $k->id)">{{ __('siakad::siakad.nilai.title') }}</x-dk::button>
                    </div>
                </x-dk::card>
            @endforeach
        </div>
    @endif
</x-dk::layouts.admin>
