@php
    $t = fn (string $k, array $r = []) => __('siakad::siakad.presensi.'.$k, $r);
    $statusColor = ['hadir' => 'success', 'izin' => 'info', 'sakit' => 'warning', 'alpa' => 'danger'];
    $kuliah = $pertemuan->where('jenis', 'kuliah')->count();
    $kurang = $rekap->reject(fn ($r) => $r['memenuhi']);
@endphp
<div class="space-y-6">
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" data-help="{{ $t('help.stats') }}">
        <x-dk::stat-card variant="primary" :label="$t('held')" :value="$pertemuan->count().' / '.$rencana" icon="calendar-check" />
        <x-dk::stat-card variant="accent" :label="$t('participants')" :value="$peserta->count()" icon="users" />
        <x-dk::stat-card variant="info" :label="$t('average')" :value="$rata === null ? '—' : $rata.'%'" icon="percent" />
        <x-dk::stat-card variant="success" :label="$t('below_min', ['min' => $minimal])" :value="$kurang->count()" icon="triangle-alert" :variant="$kurang->isEmpty() ? 'primary' : 'danger'" />
    </div>

    @if ($kurang->isNotEmpty())
        <x-dk::alert variant="danger" :title="$t('not_eligible_title', ['min' => $minimal])" data-siakad-not-eligible>
            {{ $kurang->map(fn ($r) => $r['mahasiswa']->nim.' '.$r['mahasiswa']->nama.' ('.$r['persen'].'%)')->implode(', ') }}
        </x-dk::alert>
    @endif

    <div class="grid gap-6 lg:grid-cols-[22rem_1fr]">
        <x-dk::card :title="$t('meetings')" :padding="false" data-help="{{ $t('help.meetings') }}">
            @if ($canEdit)
                <x-slot:actions>
                    <x-dk::button size="sm" icon="plus" wire:click="startCreate" data-siakad-open-meeting>{{ $t('open') }}</x-dk::button>
                </x-slot:actions>
            @endif
            <ul class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($pertemuan as $p)
                    <li wire:key="pt-{{ $p->id }}" @class(['flex items-center gap-2 px-4 py-2.5 text-sm', 'bg-primary-50 dark:bg-primary-950/40' => $selected?->id === $p->id])>
                        <button type="button" class="min-w-0 flex-1 text-start" wire:click="select({{ $p->id }})">
                            <span class="font-medium text-gray-900 dark:text-gray-100">{{ $t('ke_n', ['n' => $p->ke]) }}</span>
                            @if ($p->jenis !== 'kuliah')<x-dk::badge variant="info">{{ $t('jenis_list.'.$p->jenis) }}</x-dk::badge>@endif
                            <span class="block truncate text-xs text-gray-500">{{ $p->tanggal->translatedFormat('j M Y') }} · {{ $p->topik }}</span>
                        </button>
                        <span class="text-xs tabular-nums text-gray-500" title="{{ $t('status_list.hadir') }}">{{ $p->hadir_count }}/{{ $peserta->count() }}</span>
                        @if ($canEdit)
                            <button type="button" class="text-gray-400 hover:text-danger-600" title="{{ $t('delete') }}" aria-label="{{ $t('delete') }}"
                                    @click="dk.confirm({ message: {{ Js::from($t('delete_confirm')) }}, danger: true }).then(ok => ok && $wire.deletePertemuan({{ $p->id }}))">
                                <x-dk::icon name="x" class="size-4" />
                            </button>
                        @endif
                    </li>
                @empty
                    <li class="px-4 py-6 text-center text-sm text-gray-500">{{ $t('no_meetings') }}</li>
                @endforelse
            </ul>
        </x-dk::card>

        <div class="space-y-6">
            @if ($creating && $canEdit)
                <x-dk::card :title="$t('open_title')">
                    <form wire:submit="create" class="grid gap-4 sm:grid-cols-3" data-siakad-meeting-form>
                        <x-dk::field :label="$t('ke')" for="sia-pt-ke" :error="$errors->first('baru.ke')">
                            <input id="sia-pt-ke" type="number" min="1" max="32" wire:model="baru.ke" class="dk-input">
                        </x-dk::field>
                        <x-dk::field :label="$t('jenis')" for="sia-pt-jenis" :error="$errors->first('baru.jenis')">
                            <select id="sia-pt-jenis" wire:model="baru.jenis" class="dk-input">
                                @foreach (\App\Siakad\Presensi\Models\Pertemuan::JENIS as $j)<option value="{{ $j }}">{{ $t('jenis_list.'.$j) }}</option>@endforeach
                            </select>
                        </x-dk::field>
                        <x-dk::field :label="$t('tanggal')" for="sia-pt-tgl" :error="$errors->first('baru.tanggal')">
                            <input id="sia-pt-tgl" type="date" wire:model="baru.tanggal" class="dk-input" dir="ltr">
                        </x-dk::field>
                        <div class="sm:col-span-3">
                            <x-dk::field :label="$t('topik')" for="sia-pt-topik" :error="$errors->first('baru.topik')" required>
                                <input id="sia-pt-topik" type="text" maxlength="255" wire:model="baru.topik" class="dk-input">
                            </x-dk::field>
                        </div>
                        <div class="sm:col-span-3">
                            <x-dk::field :label="$t('catatan')" for="sia-pt-cat" :help="$t('catatan_help')">
                                <textarea id="sia-pt-cat" rows="2" wire:model="baru.catatan" class="dk-input"></textarea>
                            </x-dk::field>
                        </div>
                        <div class="flex justify-end gap-2 sm:col-span-3">
                            <x-dk::button variant="ghost" wire:click="$set('creating', false)">{{ __('dk::ui.cancel') }}</x-dk::button>
                            <x-dk::button type="submit" icon="check">{{ $t('open') }}</x-dk::button>
                        </div>
                    </form>
                </x-dk::card>
            @elseif ($selected)
                <x-dk::card :title="$t('ke_n', ['n' => $selected->ke]).' · '.$selected->tanggal->translatedFormat('j M Y')" :padding="false" data-siakad-attendance data-help="{{ $t('help.attendance') }}">
                    <div class="border-b border-gray-100 px-5 py-3 text-sm dark:border-gray-800">
                        <p class="font-medium text-gray-900 dark:text-gray-100">{{ $selected->topik }}</p>
                        @if ($selected->catatan)<p class="mt-1 text-gray-600 dark:text-gray-400">{{ $selected->catatan }}</p>@endif
                    </div>
                    @if ($canEdit && $selfCheckIn)
                        <div class="border-b border-gray-100 px-5 py-4 dark:border-gray-800" data-siakad-self-checkin data-help="{{ $t('help.self_checkin') }}">
                            <livewire:dk-attendance-host source="siakad.pertemuan" :subject="$selected->id" wire:key="att-{{ $selected->id }}" />
                        </div>
                    @endif
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 text-xs text-gray-500 uppercase dark:bg-gray-800/50">
                                <tr>
                                    <th class="px-4 py-2 text-start">NIM</th>
                                    <th class="px-4 py-2 text-start">{{ __('siakad::siakad.mahasiswa.nama') }}</th>
                                    <th class="px-4 py-2 text-start">{{ __('siakad::siakad.status') }}</th>
                                    <th class="px-4 py-2 text-start">{{ $t('keterangan') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse ($peserta as $m)
                                    <tr wire:key="ps-{{ $m->id }}">
                                        <td class="px-4 py-2 font-mono text-xs">{{ $m->nim }}</td>
                                        <td class="px-4 py-2">{{ $m->nama }}</td>
                                        <td class="px-4 py-2">
                                            @if ($canEdit)
                                                <div class="inline-flex overflow-hidden rounded-md border border-gray-200 dark:border-gray-700" role="radiogroup" aria-label="{{ $m->nama }}">
                                                    @foreach (\App\Siakad\Presensi\Models\Presensi::STATUS as $s)
                                                        <label @class(['cursor-pointer px-2.5 py-1 text-xs font-medium border-e last:border-e-0 border-gray-200 dark:border-gray-700',
                                                            'bg-success-600 text-white' => ($status[$m->id] ?? 'hadir') === $s && $s === 'hadir',
                                                            'bg-info-600 text-white' => ($status[$m->id] ?? '') === $s && $s === 'izin',
                                                            'bg-warning-500 text-white' => ($status[$m->id] ?? '') === $s && $s === 'sakit',
                                                            'bg-danger-600 text-white' => ($status[$m->id] ?? '') === $s && $s === 'alpa'])
                                                               title="{{ $t('status_list.'.$s) }}">
                                                            <input type="radio" class="sr-only" value="{{ $s }}" wire:model.live="status.{{ $m->id }}" data-siakad-status="{{ $m->nim }}-{{ $s }}">
                                                            {{ $t('short.'.$s) }}
                                                        </label>
                                                    @endforeach
                                                </div>
                                            @else
                                                <x-dk::badge :variant="$statusColor[$status[$m->id] ?? 'hadir']">{{ $t('status_list.'.($status[$m->id] ?? 'hadir')) }}</x-dk::badge>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2">
                                            @if ($canEdit)
                                                <input type="text" maxlength="255" wire:model="keterangan.{{ $m->id }}" class="dk-input h-8 py-0 text-xs" aria-label="{{ $t('keterangan') }}">
                                            @else
                                                <span class="text-xs text-gray-600">{{ $keterangan[$m->id] ?? '' }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-4 py-6 text-center text-gray-500">{{ $t('no_participants') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($canEdit && $peserta->isNotEmpty())
                        <div class="flex justify-end gap-2 border-t border-gray-100 p-4 dark:border-gray-800">
                            <x-dk::button variant="outline" icon="check-check" wire:click="allPresent">{{ $t('all_present') }}</x-dk::button>
                            <x-dk::button icon="save" wire:click="save" data-siakad-save-attendance>{{ __('dk::ui.save') }}</x-dk::button>
                        </div>
                    @endif
                </x-dk::card>
            @endif

            <x-dk::card :title="$t('recap')" :padding="false" data-help="{{ $t('help.recap') }}">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm" data-siakad-recap>
                        <thead class="bg-gray-50 text-xs text-gray-500 uppercase dark:bg-gray-800/50">
                            <tr>
                                <th class="px-4 py-2 text-start">NIM</th>
                                <th class="px-4 py-2 text-start">{{ __('siakad::siakad.mahasiswa.nama') }}</th>
                                @foreach (\App\Siakad\Presensi\Models\Presensi::STATUS as $s)<th class="px-3 py-2 text-end" title="{{ $t('status_list.'.$s) }}">{{ $t('short.'.$s) }}</th>@endforeach
                                <th class="px-4 py-2 text-end">%</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($rekap as $r)
                                <tr wire:key="rk-{{ $r['mahasiswa']->id }}" @class(['text-danger-700 dark:text-danger-400' => ! $r['memenuhi']])>
                                    <td class="px-4 py-2 font-mono text-xs">{{ $r['mahasiswa']->nim }}</td>
                                    <td class="px-4 py-2">{{ $r['mahasiswa']->nama }}</td>
                                    @foreach (\App\Siakad\Presensi\Models\Presensi::STATUS as $s)<td class="px-3 py-2 text-end tabular-nums">{{ $r[$s] }}</td>@endforeach
                                    <td class="px-4 py-2 text-end tabular-nums font-medium">{{ $r['persen'] === null ? '—' : $r['persen'].'%' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="px-4 py-6 text-center text-gray-500">{{ $t('no_participants') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <p class="border-t border-gray-100 px-4 py-2 text-xs text-gray-500 dark:border-gray-800">{{ $t('recap_help', ['n' => $kuliah, 'min' => $minimal]) }}</p>
            </x-dk::card>
        </div>
    </div>
</div>
