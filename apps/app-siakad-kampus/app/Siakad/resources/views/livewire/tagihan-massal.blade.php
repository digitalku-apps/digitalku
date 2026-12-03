@php
    $t = fn (string $k, array $r = []) => __('siakad::siakad.keuangan.'.$k, $r);
    $rp = fn ($n) => \App\Siakad\Keuangan\Kasir::rupiah($n);
@endphp
<div class="space-y-6" data-siakad-bulk>
    <x-dk::card :title="$t('bulk_criteria')" data-help="{{ $t('help.criteria') }}">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-dk::field :label="__('siakad::siakad.semester.title')" for="sia-bulk-semester" :error="$errors->first('semesterId')">
                <select id="sia-bulk-semester" wire:model.live="semesterId" class="dk-input"><option value="">—</option>@foreach ($semesters as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach</select>
            </x-dk::field>
            <x-dk::field :label="$t('jenis')" for="sia-bulk-jenis">
                <select id="sia-bulk-jenis" wire:model.live="jenis" class="dk-input">@foreach (\App\Siakad\Keuangan\Models\Tarif::JENIS as $j)<option value="{{ $j }}">{{ $t('jenis_'.$j) }}</option>@endforeach</select>
            </x-dk::field>
            <x-dk::field :label="__('siakad::siakad.prodi.title')" for="sia-bulk-prodi">
                <select id="sia-bulk-prodi" wire:model.live="prodiId" class="dk-input"><option value="">{{ $t('all_in_scope') }}</option>@foreach ($prodis as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach</select>
            </x-dk::field>
            <x-dk::field :label="$t('due')" for="sia-bulk-due" :error="$errors->first('jatuhTempo')">
                <input id="sia-bulk-due" type="date" wire:model.live="jatuhTempo" class="dk-input">
            </x-dk::field>
        </div>
        <div class="mt-4 flex justify-end">
            <x-dk::button variant="outline" icon="eye" wire:click="showPreview" data-siakad-bulk-preview data-help="{{ $t('help.preview') }}">{{ $t('preview') }}</x-dk::button>
        </div>
    </x-dk::card>

    @if ($preview)
        <x-dk::card :title="$t('preview')" data-siakad-bulk-result>
            <x-slot:actions>
                <x-dk::button icon="receipt" :disabled="$baru->isEmpty()" data-siakad-bulk-create data-help="{{ $t('help.create') }}"
                              @click="dk.confirm({ message: {{ Js::from($t('bulk_confirm', ['count' => $baru->count(), 'total' => $rp($baru->sum('total'))])) }} }).then(ok => ok && $wire.create())">{{ $t('bulk_create', ['count' => $baru->count()]) }}</x-dk::button>
            </x-slot:actions>
            <p class="mb-3 text-sm" data-siakad-bulk-summary>{{ $t('bulk_summary', ['count' => $baru->count(), 'total' => $rp($baru->sum('total')), 'skip' => $sudah, 'norate' => $tanpaTarif]) }}</p>
            @if ($rows->isEmpty())
                <p class="text-sm text-gray-500">{{ $t('bulk_nobody') }}</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="text-xs uppercase text-gray-500"><tr class="border-b border-gray-200 dark:border-gray-800">
                            <th class="px-3 py-2 text-start">NIM</th><th class="px-3 py-2 text-start">{{ __('siakad::siakad.mahasiswa.nama') }}</th>
                            <th class="px-3 py-2 text-start">{{ $t('rate') }}</th><th class="px-3 py-2 text-end">{{ $t('nominal') }}</th>
                            <th class="px-3 py-2 text-end">{{ $t('discount') }}</th><th class="px-3 py-2 text-end">{{ $t('total') }}</th><th class="px-3 py-2"></th></tr></thead>
                        <tbody>
                            @foreach ($rows as $r)
                                <tr class="border-b border-gray-100 dark:border-gray-800" data-siakad-bulk-row="{{ $r['mahasiswa']->nim }}">
                                    <td class="px-3 py-2 font-mono text-xs">{{ $r['mahasiswa']->nim }}</td><td class="px-3 py-2">{{ $r['mahasiswa']->nama }}</td>
                                    <td class="px-3 py-2">{{ $r['tarif']?->nama ?? '—' }}</td>
                                    <td class="px-3 py-2 text-end tabular-nums">{{ $rp($r['subtotal']) }}</td><td class="px-3 py-2 text-end tabular-nums">{{ $r['potongan'] > 0 ? $rp($r['potongan']) : '—' }}</td>
                                    <td class="px-3 py-2 text-end font-semibold tabular-nums">{{ $rp($r['total']) }}</td>
                                    <td class="px-3 py-2 text-end">
                                        @if ($r['sudah'])<x-dk::badge variant="gray">{{ $t('already_billed') }}</x-dk::badge>
                                        @elseif ($r['tarif'] === null)<x-dk::badge variant="danger">{{ $t('no_rate') }}</x-dk::badge>
                                        @else<x-dk::badge variant="success">{{ $t('will_bill') }}</x-dk::badge>@endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-dk::card>
    @endif
</div>
