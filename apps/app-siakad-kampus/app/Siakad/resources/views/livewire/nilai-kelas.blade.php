@php
    $t = fn (string $k, array $r = []) => __('siakad::siakad.nilai.'.$k, $r);
    $total = $komponen->sum(fn ($k) => (float) $k->bobot);
    $tidakSyarat = $rows->reject(fn ($r) => $r['syarat']);
@endphp
<div class="space-y-6" data-siakad-nilai="{{ $kelas->nilaiTerkunci() ? 'terkunci' : 'draf' }}">
    <div class="grid gap-4 sm:grid-cols-3">
        <x-dk::card data-help="{{ $t('help.status') }}">
            <p class="text-sm text-gray-500">{{ __('siakad::siakad.status') }}</p>
            <p class="mt-2">
                @if ($kelas->nilaiTerkunci())
                    <x-dk::badge variant="success">{{ $t('status_locked') }}</x-dk::badge>
                    <span class="mt-1 block text-xs text-gray-500">{{ $kelas->nilai_dikunci_at?->translatedFormat('j M Y H:i') }}</span>
                @else
                    <x-dk::badge variant="warning">{{ $t('status_draft') }}</x-dk::badge>
                    <span class="mt-1 block text-xs text-gray-500">{{ $t('draft_help') }}</span>
                @endif
            </p>
        </x-dk::card>
        <x-dk::stat-card variant="primary" :label="$t('participants')" :value="$rows->count()" icon="users" />
        <x-dk::stat-card variant="accent" :label="$t('graded')" :value="$rows->filter(fn ($r) => $r['detail']->nilai_huruf !== null)->count().' / '.$rows->count()" icon="clipboard-check" />
    </div>

    @if ($error)<x-dk::alert variant="danger" data-siakad-nilai-error>{{ $error }}</x-dk::alert>@endif
    @if ($tidakSyarat->isNotEmpty())
        <x-dk::alert variant="warning" :title="$t('attendance_warning', ['min' => $minimal])" data-siakad-nilai-warning>
            {{ $tidakSyarat->map(fn ($r) => $r['mahasiswa']?->nim.' '.$r['mahasiswa']?->nama.' ('.$r['persen'].'%)')->implode(', ') }}
        </x-dk::alert>
    @endif

    <x-dk::card :title="$t('components')" data-help="{{ $t('help.components') }}">
        @if ($canEditKomponen)
            <x-slot:actions>
                @unless ($editKomponen)
                    <x-dk::button size="sm" variant="outline" icon="pencil" wire:click="startKomponen" data-siakad-edit-components>{{ $t('edit_components') }}</x-dk::button>
                @endunless
            </x-slot:actions>
        @endif
        @if ($editKomponen)
            <div class="space-y-2" data-siakad-components-form>
                @foreach ($komponenForm as $i => $row)
                    <div class="grid grid-cols-[1fr_6rem_9rem_auto] items-center gap-2" wire:key="kf-{{ $i }}">
                        <input type="text" maxlength="50" wire:model="komponenForm.{{ $i }}.nama" class="dk-input" aria-label="{{ $t('component_name') }}" placeholder="{{ $t('component_name') }}">
                        <input type="number" step="0.01" min="0" max="100" wire:key="weight-{{ $i }}" wire:model.live="komponenForm.{{ $i }}.bobot" class="dk-input" aria-label="{{ $t('weight') }}" data-siakad-weight="{{ $i }}">
                        <select wire:model="komponenForm.{{ $i }}.sumber" class="dk-input" aria-label="{{ $t('source') }}">
                            <option value="">{{ $t('source_manual') }}</option>
                            <option value="presensi">{{ $t('source_presensi') }}</option>
                        </select>
                        <button type="button" class="text-gray-400 hover:text-danger-600" wire:click="removeKomponen({{ $i }})" aria-label="{{ __('siakad::siakad.delete') }}"><x-dk::icon name="x" class="size-4" /></button>
                    </div>
                @endforeach
                @php $sum = collect($komponenForm)->sum(fn ($r) => (float) ($r['bobot'] ?: 0)); @endphp
                <p @class(['text-sm', 'text-danger-600' => abs($sum - 100) > 0.001, 'text-gray-500' => abs($sum - 100) <= 0.001])>{{ $t('total', ['total' => $sum]) }}</p>
                <div class="flex justify-between gap-2">
                    <x-dk::button size="sm" variant="ghost" icon="plus" wire:click="addKomponen">{{ $t('add_component') }}</x-dk::button>
                    <div class="flex gap-2">
                        <x-dk::button size="sm" variant="ghost" wire:click="$set('editKomponen', false)">{{ __('dk::ui.cancel') }}</x-dk::button>
                        <x-dk::button size="sm" icon="check" wire:click="saveKomponen" data-siakad-save-components>{{ __('dk::ui.save') }}</x-dk::button>
                    </div>
                </div>
            </div>
        @else
            <ul class="flex flex-wrap gap-2 text-sm">
                @forelse ($komponen as $k)
                    <li><x-dk::badge :variant="$k->sumber === 'presensi' ? 'info' : 'gray'">{{ $k->nama }} · {{ $k->persen() }}%</x-dk::badge></li>
                @empty
                    <li class="text-gray-500">{{ $t('no_components') }}</li>
                @endforelse
            </ul>
            @if ($canEdit && ! $canEditKomponen)<p class="mt-2 text-xs text-gray-500">{{ $t('components_fixed') }}</p>@endif
        @endif
    </x-dk::card>

    <x-dk::card :title="$t('sheet')" :padding="false">
        <div class="overflow-x-auto">
            <table class="w-full text-sm" data-siakad-grade-sheet data-help="{{ $t('help.sheet') }}">
                <thead class="bg-gray-50 text-xs text-gray-500 uppercase dark:bg-gray-800/50">
                    <tr>
                        <th class="px-4 py-2 text-start">NIM</th>
                        <th class="px-4 py-2 text-start">{{ __('siakad::siakad.mahasiswa.nama') }}</th>
                        @foreach ($komponen as $k)<th class="px-2 py-2 text-end">{{ $k->nama }}<span class="block font-normal normal-case">{{ $k->persen() }}%</span></th>@endforeach
                        <th class="px-3 py-2 text-end">{{ $t('final') }}</th>
                        <th class="px-3 py-2 text-center">{{ $t('letter') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse ($rows as $r)
                        @php $d = $r['detail']; $shown = $canEdit ? $r['preview'] : ($d->nilai_huruf ? ['angka' => (float) $d->nilai_angka, 'huruf' => $d->nilai_huruf] : null); @endphp
                        <tr wire:key="ns-{{ $d->id }}">
                            <td class="px-4 py-2 font-mono text-xs">{{ $r['mahasiswa']?->nim }}</td>
                            <td class="px-4 py-2">
                                {{ $r['mahasiswa']?->nama }}
                                @unless ($r['syarat'])<x-dk::badge variant="warning" title="{{ $t('attendance_warning', ['min' => $minimal]) }}">{{ $r['persen'] }}%</x-dk::badge>@endunless
                            </td>
                            @foreach ($komponen as $k)
                                <td class="px-2 py-1.5 text-end">
                                    @if ($k->sumber === 'presensi' || ! $canEdit)
                                        <span class="tabular-nums text-gray-600 dark:text-gray-400">{{ $r['values'][$k->id] === null ? '—' : rtrim(rtrim(number_format($r['values'][$k->id], 2, '.', ''), '0'), '.') }}</span>
                                    @else
                                        <input type="number" step="0.01" min="0" max="100" wire:key="score-{{ $d->id }}-{{ $k->id }}" wire:model="nilai.{{ $d->id }}.{{ $k->id }}"
                                               class="dk-input h-8 w-20 py-0 text-end text-sm tabular-nums" aria-label="{{ $r['mahasiswa']?->nim }} {{ $k->nama }}" data-siakad-score="{{ $r['mahasiswa']?->nim }}-{{ $loop->index }}">
                                    @endif
                                </td>
                            @endforeach
                            <td class="px-3 py-2 text-end font-medium tabular-nums">{{ $shown ? rtrim(rtrim(number_format($shown['angka'], 2, '.', ''), '0'), '.') : '—' }}</td>
                            <td class="px-3 py-2 text-center font-semibold" data-siakad-letter="{{ $r['mahasiswa']?->nim }}">{{ $shown['huruf'] ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $komponen->count() + 4 }}" class="px-4 py-6 text-center text-gray-500">{{ __('siakad::siakad.presensi.no_participants') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 p-4 dark:border-gray-800">
            <p class="text-xs text-gray-500">{{ $t('scale') }}: {{ collect($skala->rows)->map(fn ($s) => $s['huruf'].' ≥ '.$s['min'])->implode(' · ') }}</p>
            @if ($canEdit && $rows->isNotEmpty())
                <div class="flex gap-2" data-help="{{ $t('help.save') }}">
                    <x-dk::button variant="outline" icon="save" wire:click="save" data-siakad-save-grades>{{ $t('save_draft') }}</x-dk::button>
                    <x-dk::button icon="lock" data-siakad-lock-grades
                                  @click="dk.confirm({ message: {{ Js::from($t('lock_confirm')) }} }).then(ok => ok && $wire.lock())">{{ $t('lock') }}</x-dk::button>
                </div>
            @endif
        </div>
    </x-dk::card>

    @if ($canUnlock)
        <x-dk::card :title="$t('unlock_title')" data-siakad-unlock data-help="{{ $t('help.unlock') }}">
            <x-dk::field :label="$t('reason')" for="sia-nilai-reason" :help="$t('reason_help')">
                <textarea id="sia-nilai-reason" rows="2" wire:model="alasan" class="dk-input" maxlength="500"></textarea>
            </x-dk::field>
            <div class="mt-3 flex justify-end"><x-dk::button variant="danger" icon="lock-open" wire:click="unlock">{{ $t('unlock') }}</x-dk::button></div>
        </x-dk::card>
    @endif
</div>
