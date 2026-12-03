@php
    $t = fn (string $k, array $r = []) => __('siakad::siakad.krs.'.$k, $r);
    $variants = ['draf' => 'gray', 'diajukan' => 'warning', 'disetujui' => 'success', 'dikembalikan' => 'danger'];
@endphp
<div class="space-y-6">
    @if ($dosen === null)
        <x-dk::empty-state icon="user-round-x" :title="$t('not_dosen')" :description="$t('not_dosen_help')" />
    @else
        <x-dk::card>
            <div class="grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end" data-help="{{ $t('help.perwalian_filters') }}">
                <x-dk::field :label="__('siakad::siakad.semester.title')" for="sia-pw-sem">
                    <select id="sia-pw-sem" wire:model.live="semester" class="dk-input">
                        @foreach ($semesters as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach
                    </select>
                </x-dk::field>
                <x-dk::field :label="__('siakad::siakad.status')" for="sia-pw-status">
                    <select id="sia-pw-status" wire:model.live="status" class="dk-input">
                        <option value="">{{ __('siakad::siakad.jadwal.all') }}</option>
                        <option value="belum">{{ $t('status_list.belum') }}</option>
                        @foreach (\App\Siakad\Krs\Models\Krs::STATUS as $s)<option value="{{ $s }}">{{ $t('status_list.'.$s) }}</option>@endforeach
                    </select>
                </x-dk::field>
                <x-dk::button icon="check-check" wire:click="approveSelected" :disabled="$selected === []" data-siakad-bulk-approve data-help="{{ $t('help.bulk_approve') }}">{{ $t('approve_selected') }}</x-dk::button>
            </div>
            <p class="mt-3 text-sm text-gray-500">{{ $t('waiting', ['count' => $waiting]) }}</p>
        </x-dk::card>

        <x-dk::card :padding="false">
            <div class="overflow-x-auto">
                <table class="w-full text-sm" data-siakad-perwalian data-help="{{ $t('help.perwalian_table') }}">
                    <thead class="bg-gray-50 text-xs text-gray-500 uppercase dark:bg-gray-800/50">
                        <tr>
                            <th class="w-10 px-4 py-2"></th>
                            <th class="px-4 py-2 text-start">NIM</th>
                            <th class="px-4 py-2 text-start">{{ __('siakad::siakad.mahasiswa.nama') }}</th>
                            <th class="px-4 py-2 text-start">{{ __('siakad::siakad.mahasiswa.angkatan') }}</th>
                            <th class="px-4 py-2 text-start">{{ $t('title') }}</th>
                            <th class="px-4 py-2 text-end">SKS</th>
                            <th class="px-4 py-2 text-end">{{ $t('ips_lalu') }}</th>
                            <th class="px-4 py-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($rows as $row)
                            @php $k = $row['krs']; $m = $row['mahasiswa']; @endphp
                            <tr wire:key="pw-{{ $m->id }}">
                                <td class="px-4 py-2">
                                    @if ($k?->status === 'diajukan')
                                        <input type="checkbox" class="size-4 rounded border-gray-300 text-primary-600 dark:border-gray-700 dark:bg-gray-900" value="{{ $k->id }}" wire:model.live="selected" aria-label="{{ $m->nama }}">
                                    @endif
                                </td>
                                <td class="px-4 py-2 font-mono text-xs">{{ $m->nim }}</td>
                                <td class="px-4 py-2">{{ $m->nama }} @if ($m->status !== 'aktif')<x-dk::badge>{{ __('siakad::siakad.mahasiswa.status_list.'.$m->status) }}</x-dk::badge>@endif</td>
                                <td class="px-4 py-2">{{ $m->angkatan }}</td>
                                <td class="px-4 py-2"><x-dk::badge :variant="$variants[$k?->status] ?? 'gray'">{{ $t('status_list.'.($k?->status ?? 'belum')) }}</x-dk::badge></td>
                                <td class="px-4 py-2 text-end tabular-nums">{{ $k ? (int) $k->detail_sum_sks.' / '.$k->batas_sks : '—' }}</td>
                                <td class="px-4 py-2 text-end tabular-nums">{{ $k?->ips_lalu ?? '—' }}</td>
                                <td class="px-4 py-2 text-end">
                                    @if ($k)
                                        <x-dk::button size="sm" variant="ghost" icon="eye" :href="route('dk.siakad.admin.krs.show', $k->id)">{{ $t('open') }}</x-dk::button>
                                    @endif
                                    <x-dk::button size="sm" variant="ghost" icon="scroll-text" :href="route('dk.siakad.admin.nilai.mahasiswa.transkrip', $m->id)">{{ __('siakad::siakad.nilai.transkrip') }}</x-dk::button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-4 py-6 text-center text-gray-500">{{ $t('no_advisees') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-dk::card>
    @endif
</div>
