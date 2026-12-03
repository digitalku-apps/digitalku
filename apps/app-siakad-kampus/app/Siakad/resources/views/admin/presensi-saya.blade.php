@php
    $t = fn (string $k, array $r = []) => __('siakad::siakad.presensi.'.$k, $r);
    $color = ['hadir' => 'success', 'izin' => 'info', 'sakit' => 'warning', 'alpa' => 'danger'];
@endphp
<x-dk::layouts.admin :title="$t('mine')" :description="$semester?->name()"
                     :breadcrumbs="[__('siakad::siakad.menu.group') => null, $t('mine') => null]">
    @if ($mahasiswa === null)
        <x-dk::empty-state icon="user-round-x" :title="__('siakad::siakad.krs.not_student')" />
    @elseif ($rows === [])
        <x-dk::empty-state icon="clipboard-list" :title="$t('mine_empty')" :description="$t('mine_empty_help')" />
    @else
        <div class="space-y-4" data-siakad-my-attendance data-help="{{ $t('help.mine') }}">
            @foreach ($rows as $row)
                <x-dk::card :title="$row['kelas']->label()">
                    <x-slot:actions>
                        <x-dk::badge :variant="$row['memenuhi'] ? 'success' : 'danger'">{{ $row['persen'] === null ? '—' : $row['persen'].'%' }}</x-dk::badge>
                    </x-slot:actions>
                    @unless ($row['memenuhi'])
                        <x-dk::alert variant="danger" class="mb-3">{{ $t('mine_below', ['min' => $minimal]) }}</x-dk::alert>
                    @endunless
                    @if ($row['pertemuan']->isEmpty())
                        <p class="text-sm text-gray-500">{{ $t('no_meetings') }}</p>
                    @else
                        <ul class="flex flex-wrap gap-2">
                            @foreach ($row['pertemuan'] as $p)
                                @php $s = $row['status'][$p->id] ?? null; @endphp
                                <li title="{{ $p->tanggal->translatedFormat('j M Y') }} · {{ $p->topik }}">
                                    <x-dk::badge :variant="$s ? $color[$s] : 'gray'">{{ $p->ke }} · {{ $s ? $t('status_list.'.$s) : '—' }}</x-dk::badge>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-dk::card>
            @endforeach
        </div>
    @endif
</x-dk::layouts.admin>
