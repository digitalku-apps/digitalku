{{-- Today's timetable rows; $jadwal = Collection<Jadwal> --}}
<x-dk::card :title="__('siakad::siakad.dasbor.today', ['day' => __('siakad::siakad.hari.'.now()->dayOfWeekIso)])" :padding="false" data-siakad-today>
    <ul class="divide-y divide-gray-100 dark:divide-gray-800">
        @forelse ($jadwal as $slot)
            <li class="flex gap-3 px-5 py-3 text-sm">
                <span class="w-24 shrink-0 font-mono text-xs tabular-nums text-gray-500" dir="ltr">{{ substr($slot->jam_mulai, 0, 5) }}–{{ substr($slot->jam_selesai, 0, 5) }}</span>
                <div class="min-w-0 flex-1">
                    <p class="font-medium text-gray-900 dark:text-gray-100">{{ $slot->kelas?->label() }}</p>
                    <p class="truncate text-xs text-gray-500">{{ $slot->ruang?->kode ?? __('siakad::siakad.jadwal.no_room') }}</p>
                </div>
            </li>
        @empty
            <li class="px-5 py-4 text-sm text-gray-500">{{ __('siakad::siakad.dasbor.today_empty') }}</li>
        @endforelse
    </ul>
</x-dk::card>
