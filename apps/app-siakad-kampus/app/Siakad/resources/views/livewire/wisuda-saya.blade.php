@php
    $t = fn (string $k, array $r = []) => __('siakad::siakad.wisuda.'.$k, $r);
    $badge = ['diajukan' => 'info', 'disetujui' => 'warning', 'ditolak' => 'danger', 'lulus' => 'success'];
    $bisaDaftar = $periode !== null && $memenuhi && ($pengajuan === null || $pengajuan->status === 'ditolak');
@endphp
<div class="space-y-6" data-siakad-wisuda-saya>
    @if ($mahasiswa === null)
        <x-dk::alert variant="warning">{{ __('siakad::siakad.krs.not_student') }}</x-dk::alert>
    @else
        @if ($pengajuan)
            <x-dk::card :title="$t('my_application')" data-siakad-wisuda-application="{{ $pengajuan->tahap() }}">
                <div class="flex flex-wrap items-center gap-3">
                    <x-dk::badge :variant="$badge[$pengajuan->tahap()]">{{ $t('status_list.'.$pengajuan->tahap()) }}</x-dk::badge>
                    <span class="text-sm text-gray-600 dark:text-gray-400">{{ $pengajuan->periode?->nama }}</span>
                </div>
                <dl class="mt-4 grid gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
                    <div class="sm:col-span-2"><dt class="text-gray-500">{{ $t('judul_ta') }}</dt><dd>{{ $pengajuan->judul_ta }}</dd></div>
                    @if ($pengajuan->periode?->tanggal)<div><dt class="text-gray-500">{{ $t('tanggal') }}</dt><dd>{{ $pengajuan->periode->tanggal->translatedFormat('j F Y') }}{{ $pengajuan->periode->tempat ? ' · '.$pengajuan->periode->tempat : '' }}</dd></div>@endif
                    @if ($pengajuan->predikat)<div><dt class="text-gray-500">{{ $t('predikat') }}</dt><dd>{{ $t('predikat_list.'.$pengajuan->predikat) }}</dd></div>@endif
                    @if ($pengajuan->nomor_sk)<div><dt class="text-gray-500">{{ $t('nomor_sk') }}</dt><dd>{{ $pengajuan->nomor_sk }} · {{ $pengajuan->tanggal_yudisium?->translatedFormat('j F Y') }}</dd></div>@endif
                    @if ($pengajuan->catatan)<div class="sm:col-span-2"><dt class="text-gray-500">{{ $t('catatan') }}</dt><dd class="whitespace-pre-line">{{ $pengajuan->catatan }}</dd></div>@endif
                </dl>
            </x-dk::card>
        @endif

        @if ($pengajuan === null || $pengajuan->status === 'ditolak')
            <x-dk::card :title="$t('requirements')" data-help="{{ $t('help.requirements') }}">
                <ul class="divide-y divide-gray-100 dark:divide-gray-800" data-siakad-wisuda-requirements>
                    @foreach ($syarat as $key => $s)
                        <li class="flex items-center gap-3 py-2 text-sm" data-siakad-requirement="{{ $key }}" data-ok="{{ $s['ok'] ? '1' : '0' }}">
                            <x-dk::icon :name="$s['ok'] ? 'circle-check' : 'circle-x'" class="size-5 {{ $s['ok'] ? 'text-success-600' : 'text-danger-600' }}" />
                            <span class="flex-1">{{ $t('req.'.$key) }}</span>
                            <span class="tabular-nums text-gray-600 dark:text-gray-400">{{ $s['nilai'] }}@if ($s['nilai'] !== $s['syarat']) <span class="text-xs">({{ $s['syarat'] }})</span>@endif</span>
                        </li>
                    @endforeach
                </ul>
            </x-dk::card>

            @if ($periode === null)
                <x-dk::alert variant="info" data-siakad-wisuda-closed>{{ $t('closed') }}</x-dk::alert>
            @else
                <x-dk::card :title="$t('register_title', ['periode' => $periode->nama])" data-siakad-wisuda-register>
                    <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">
                        {{ $t('register_period', ['mulai' => $periode->daftar_mulai->translatedFormat('j M Y'), 'selesai' => $periode->daftar_selesai->translatedFormat('j M Y')]) }}
                        @if ($periode->tanggal) · {{ $t('ceremony_on', ['tanggal' => $periode->tanggal->translatedFormat('j F Y')]) }}@endif
                    </p>
                    @if ($periode->keterangan)<p class="mb-4 whitespace-pre-line text-sm">{{ $periode->keterangan }}</p>@endif
                    @if (! $memenuhi)
                        <x-dk::alert variant="warning" data-siakad-wisuda-not-eligible>{{ $t('not_eligible') }}</x-dk::alert>
                    @else
                        <x-dk::field :label="$t('judul_ta')" for="sia-wisuda-judul" :error="$errors->first('judul')" required>
                            <textarea id="sia-wisuda-judul" rows="3" wire:model="judul" class="dk-input" maxlength="500"></textarea>
                        </x-dk::field>
                        <div class="mt-4 flex justify-end">
                            <x-dk::button icon="send" wire:click="daftar" :disabled="! $bisaDaftar" data-siakad-wisuda-submit>{{ $t('register') }}</x-dk::button>
                        </div>
                    @endif
                </x-dk::card>
            @endif
        @endif
    @endif
</div>
