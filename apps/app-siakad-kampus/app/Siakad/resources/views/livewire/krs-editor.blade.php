@php
    $t = fn (string $k, array $r = []) => __('siakad::siakad.krs.'.$k, $r);
    $statusVariant = ['draf' => 'gray', 'diajukan' => 'warning', 'disetujui' => 'success', 'dikembalikan' => 'danger'][$krs->status] ?? 'gray';
    $sem = $krs->semester;
@endphp
<div class="space-y-6" data-siakad-krs="{{ $krs->status }}">
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" data-help="{{ $t('help.summary') }}">
        <x-dk::card>
            <p class="text-sm text-gray-500">{{ __('siakad::siakad.status') }}</p>
            <p class="mt-2"><x-dk::badge :variant="$statusVariant">{{ $t('status_list.'.$krs->status) }}</x-dk::badge></p>
            @if ($krs->diajukan_at)<p class="mt-2 text-xs text-gray-500">{{ $t('submitted_at', ['at' => $krs->diajukan_at->translatedFormat('j M Y H:i')]) }}</p>@endif
        </x-dk::card>
        <x-dk::stat-card variant="primary" :label="$t('sks_taken')" :value="$total.' / '.$krs->batas_sks" icon="sigma" />
        <x-dk::stat-card variant="accent" :label="$t('ips_lalu')" :value="$krs->ips_lalu ?? '—'" icon="trending-up" />
        <x-dk::stat-card variant="info" :label="$t('dosen_wali')" :value="$krs->mahasiswa?->dosenWali?->namaLengkap() ?? '—'" icon="user-round-check" />
    </div>

    @if ($krs->catatan)
        <x-dk::alert :variant="$krs->status === 'dikembalikan' ? 'warning' : 'info'" :title="$t('note_from_wali')">{{ $krs->catatan }}</x-dk::alert>
    @endif
    @if ($isOwner && ! $periodeOpen && $krs->isOpen())
        <x-dk::alert variant="info">{{ $t('outside_period', ['mulai' => $sem?->krs_mulai?->translatedFormat('j M Y') ?? '—', 'selesai' => $sem?->krs_selesai?->translatedFormat('j M Y') ?? '—']) }}</x-dk::alert>
    @endif
    @if ($error)
        <x-dk::alert variant="danger" data-siakad-krs-error>{{ $error }}</x-dk::alert>
    @endif

    <x-dk::card :title="$t('chosen')" :padding="false" data-help="{{ $t('help.chosen') }}">
        <x-slot:actions>
            @if ($krs->status === 'disetujui')
                <x-dk::button size="sm" variant="outline" icon="printer" :href="route('dk.siakad.admin.krs.cetak', $krs->id)" target="_blank">{{ $t('print') }}</x-dk::button>
            @endif
        </x-slot:actions>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-xs text-gray-500 uppercase dark:bg-gray-800/50">
                    <tr>
                        <th class="px-4 py-2 text-start">{{ __('siakad::siakad.matakuliah.kode') }}</th>
                        <th class="px-4 py-2 text-start">{{ __('siakad::siakad.matakuliah.title') }}</th>
                        <th class="px-4 py-2 text-start">{{ __('siakad::siakad.kelas.nama') }}</th>
                        <th class="px-4 py-2 text-end">SKS</th>
                        <th class="px-4 py-2 text-start">{{ __('siakad::siakad.kelas.jadwal') }}</th>
                        @if ($canEdit)<th class="px-4 py-2"></th>@endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse ($krs->detail as $d)
                        <tr wire:key="kd-{{ $d->id }}">
                            <td class="px-4 py-2 font-mono text-xs">{{ $d->mataKuliah?->kode }}</td>
                            <td class="px-4 py-2">{{ $d->mataKuliah?->getTranslation('nama', app()->getLocale()) }}</td>
                            <td class="px-4 py-2">{{ $d->kelas?->nama }}</td>
                            <td class="px-4 py-2 text-end tabular-nums">{{ $d->sks }}</td>
                            <td class="px-4 py-2 text-xs text-gray-600 dark:text-gray-400">{{ $d->kelas?->jadwal->map(fn ($j) => $j->waktu().($j->ruang ? ' · '.$j->ruang->kode : ''))->implode('; ') ?: '—' }}</td>
                            @if ($canEdit)
                                <td class="px-4 py-2 text-end">
                                    <button type="button" class="text-gray-400 hover:text-danger-600" title="{{ $t('remove') }}" aria-label="{{ $t('remove') }}" wire:click="remove({{ $d->id }})">
                                        <x-dk::icon name="x" class="size-4" />
                                    </button>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">{{ $t('nothing_chosen') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="flex flex-wrap items-center justify-end gap-2 border-t border-gray-100 p-4 dark:border-gray-800">
            @if (($isOwner || $isManager) && $krs->isOpen() && $canEdit)
                <x-dk::button icon="send" wire:loading.attr="disabled" data-siakad-krs-submit data-help="{{ $t('help.submit') }}"
                              @click="dk.confirm({ message: {{ Js::from($t('submit_confirm')) }} }).then(ok => ok && $wire.submit())">{{ $t('submit') }}</x-dk::button>
            @endif
            @if (($isOwner || $isManager) && $krs->status === 'diajukan')
                <x-dk::button variant="outline" icon="undo-2" wire:click="withdraw">{{ $t('withdraw') }}</x-dk::button>
            @endif
            @if ($isOwner && $krs->status === 'disetujui' && $revisiOpen)
                <x-dk::button variant="outline" icon="pencil" wire:click="reopen">{{ $t('reopen') }}</x-dk::button>
            @endif
        </div>
    </x-dk::card>

    @if ($canDecide)
        <x-dk::card :title="$t('decide_title')" data-siakad-krs-decide data-help="{{ $t('help.decide') }}">
            <dl class="mb-4 grid gap-3 text-sm sm:grid-cols-3">
                <div><dt class="text-gray-500">{{ $t('ipk') }}</dt><dd class="font-medium">{{ $rekap['ipk'] ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">{{ $t('sks_lulus') }}</dt><dd class="font-medium">{{ $rekap['sks'] }}</dd></div>
                <div><dt class="text-gray-500">{{ $t('semester_ke') }}</dt><dd class="font-medium">{{ $semesterKe ?? '—' }}</dd></div>
            </dl>
            <x-dk::field :label="$t('note')" for="sia-krs-note" :help="$t('note_help')">
                <textarea id="sia-krs-note" rows="2" wire:model="catatan" class="dk-input" maxlength="1000"></textarea>
            </x-dk::field>
            <div class="mt-4 flex flex-wrap justify-end gap-2">
                <x-dk::button variant="outline" icon="undo-2" wire:click="returnKrs" data-siakad-krs-return>{{ $t('return') }}</x-dk::button>
                <x-dk::button icon="circle-check" wire:click="approve" data-siakad-krs-approve>{{ $t('approve') }}</x-dk::button>
            </div>
        </x-dk::card>
    @endif

    @if ($canEdit)
        <x-dk::card :title="$t('offered')" :padding="false" data-help="{{ $t('help.offered') }}">
            <div class="overflow-x-auto">
                <table class="w-full text-sm" data-siakad-krs-offered>
                    <thead class="bg-gray-50 text-xs text-gray-500 uppercase dark:bg-gray-800/50">
                        <tr>
                            <th class="px-4 py-2 text-start">{{ __('siakad::siakad.matakuliah.title') }}</th>
                            <th class="px-4 py-2 text-start">{{ __('siakad::siakad.kelas.nama') }}</th>
                            <th class="px-4 py-2 text-end">SKS</th>
                            <th class="px-4 py-2 text-start">{{ __('siakad::siakad.kelas.jadwal') }}</th>
                            <th class="px-4 py-2 text-start">{{ __('siakad::siakad.kelas.dosen') }}</th>
                            <th class="px-4 py-2 text-end">{{ $t('seats') }}</th>
                            <th class="px-4 py-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($ditawarkan as $k)
                            @php $taken = in_array($k->mata_kuliah_id, $diambil, true); @endphp
                            <tr wire:key="off-{{ $k->id }}" @class(['opacity-50' => $taken])>
                                <td class="px-4 py-2">
                                    <span class="font-mono text-xs text-gray-500">{{ $k->mataKuliah?->kode }}</span> {{ $k->mataKuliah?->getTranslation('nama', app()->getLocale()) }}
                                    @if ($k->mataKuliah?->prasyarat->isNotEmpty())
                                        <span class="block text-xs text-gray-500">{{ $t('requires', ['mk' => $k->mataKuliah->prasyarat->map(fn ($p) => $p->kode.' ≥ '.$p->pivot->nilai_minimal)->implode(', ')]) }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2">{{ $k->nama }}</td>
                                <td class="px-4 py-2 text-end tabular-nums">{{ $k->mataKuliah?->sks }}</td>
                                <td class="px-4 py-2 text-xs text-gray-600 dark:text-gray-400">{{ $k->jadwal->map(fn ($j) => $j->waktu().($j->ruang ? ' · '.$j->ruang->kode : ''))->implode('; ') ?: '—' }}</td>
                                <td class="px-4 py-2 text-xs">{{ $k->dosen->map->namaLengkap()->implode(', ') ?: '—' }}</td>
                                <td class="px-4 py-2 text-end tabular-nums">{{ $k->peserta_count }}{{ $k->kuota ? ' / '.$k->kuota : '' }}</td>
                                <td class="px-4 py-2 text-end">
                                    @unless ($taken)
                                        <x-dk::button size="sm" variant="outline" icon="plus" wire:click="add({{ $k->id }})" wire:loading.attr="disabled">{{ $t('take') }}</x-dk::button>
                                    @endunless
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-6 text-center text-gray-500">{{ $t('nothing_offered') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-dk::card>
    @endif
</div>
