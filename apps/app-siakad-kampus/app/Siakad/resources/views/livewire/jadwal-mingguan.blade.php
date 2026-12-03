@php $j = fn (string $k, array $r = []) => __('siakad::siakad.jadwal.'.$k, $r); @endphp
<div class="space-y-6">
    <x-dk::card>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_10rem_auto] lg:items-end" data-help="{{ $j('help.filters') }}">
            <x-dk::field :label="__('siakad::siakad.semester.title')" for="sia-js-sem">
                <select id="sia-js-sem" wire:model.live="semester" class="dk-input">
                    @foreach ($semesters as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach
                </select>
            </x-dk::field>
            <x-dk::field :label="__('siakad::siakad.prodi.title')" for="sia-js-prodi">
                <select id="sia-js-prodi" wire:model.live="prodi" class="dk-input">
                    <option value="">{{ $j('all') }}</option>
                    @foreach ($prodis as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach
                </select>
            </x-dk::field>
            <x-dk::field :label="__('siakad::siakad.kelas.dosen')" for="sia-js-dosen">
                <select id="sia-js-dosen" wire:model.live="dosen" class="dk-input">
                    <option value="">{{ $j('all') }}</option>
                    @foreach ($dosens as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach
                </select>
            </x-dk::field>
            <x-dk::field :label="__('siakad::siakad.ruang.title')" for="sia-js-ruang">
                <select id="sia-js-ruang" wire:model.live="ruang" class="dk-input">
                    <option value="">{{ $j('all') }}</option>
                    @foreach ($ruangs as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach
                </select>
            </x-dk::field>
            <x-dk::button variant="outline" icon="printer" :href="$printUrl" target="_blank" data-help="{{ $j('help.print') }}">{{ $j('print') }}</x-dk::button>
        </div>
    </x-dk::card>

    @if ($count === 0)
        <x-dk::empty-state icon="calendar-clock" :title="$j('empty_week')" :description="$j('empty_week_help')" />
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3" data-siakad-timetable data-help="{{ $j('help.timetable') }}">
            @foreach ($days as $hari => $slots)
                <x-dk::card :title="__('siakad::siakad.hari.'.$hari)" :padding="false" wire:key="day-{{ $hari }}">
                    <ul class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach ($slots as $slot)
                            <li class="flex gap-3 px-5 py-3 text-sm" wire:key="slot-{{ $slot->id }}">
                                <span class="w-24 shrink-0 font-mono text-xs tabular-nums text-gray-500" dir="ltr">{{ substr($slot->jam_mulai, 0, 5) }}–{{ substr($slot->jam_selesai, 0, 5) }}</span>
                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('dk.siakad.admin.kelas.show', $slot->kelas_id) }}" class="font-medium text-gray-900 hover:text-primary-600 dark:text-gray-100">{{ $slot->kelas?->label() }}</a>
                                    <p class="truncate text-xs text-gray-500">
                                        {{ $slot->ruang?->kode ?? $j('no_room') }} · {{ $slot->kelas?->dosen->map->namaLengkap()->implode(', ') ?: '—' }}
                                    </p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </x-dk::card>
            @endforeach
        </div>
    @endif
</div>
