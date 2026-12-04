@php
    $t = fn (string $k, array $r = []) => __('siakad::siakad.pmb.'.$k, $r);
    $f = fn (string $k) => __('siakad::siakad.pmb.field.'.$k);
    $badge = ['baru' => 'info', 'diverifikasi' => 'warning', 'diterima' => 'success', 'ditolak' => 'danger'];
    $row = fn (string $label, $value) => $value !== null && $value !== '' ? [$label, $value] : null;
    $rows = array_filter([
        $row($f('nik'), $p->nik),
        $row($f('jenis_kelamin'), $p->jenis_kelamin ? $t('gender.'.$p->jenis_kelamin) : null),
        $row($f('tempat_lahir').' / '.$f('tanggal_lahir'), trim(($p->tempat_lahir ?? '').', '.$p->tanggal_lahir->translatedFormat('j F Y'), ', ')),
        $row($f('nama_ibu'), $p->nama_ibu),
        $row($f('email'), $p->email),
        $row($f('telepon'), $p->telepon),
        $row($f('alamat'), $p->alamat),
        $row($f('asal_sekolah'), trim(($p->asal_sekolah ?? '').($p->tahun_lulus ? ' ('.$p->tahun_lulus.')' : ''))),
        $row($f('kelas_program'), __('siakad::siakad.mahasiswa.kelas_list.'.$p->kelas_program)),
    ]);
@endphp
<div class="space-y-6" data-siakad-pmb="{{ $p->status }}">
    @if ($error)<x-dk::alert variant="danger" data-siakad-pmb-error>{{ $error }}</x-dk::alert>@endif

    <div class="grid gap-4 sm:grid-cols-3">
        <x-dk::card>
            <p class="text-sm text-gray-500">{{ __('siakad::siakad.status') }}</p>
            <p class="mt-1"><x-dk::badge :variant="$badge[$p->status]" data-siakad-pmb-status>{{ $t('status_list.'.$p->status) }}</x-dk::badge></p>
            <p class="mt-2 text-xs text-gray-500">{{ $t('tanggal_daftar') }}: {{ $p->created_at?->translatedFormat('j M Y H:i') }}</p>
        </x-dk::card>
        <x-dk::card>
            <p class="text-sm text-gray-500">{{ $t('gelombang') }}</p>
            <p class="mt-1 font-medium">{{ $p->gelombang?->nama }}</p>
            <p class="mt-2 text-xs text-gray-500">{{ __('siakad::siakad.mahasiswa.angkatan') }} {{ $p->gelombang?->angkatan }}</p>
        </x-dk::card>
        <x-dk::card>
            <p class="text-sm text-gray-500">{{ $t('choices') }}</p>
            <ol class="mt-1 list-decimal ps-5 text-sm">
                <li>{{ $p->prodi1?->label() }}</li>
                @if ($p->prodi2)<li>{{ $p->prodi2->label() }}</li>@endif
            </ol>
            @if ($p->prodiDiterima)<p class="mt-2 text-xs text-success-700 dark:text-success-400">{{ $t('accepted_in') }}: {{ $p->prodiDiterima->label() }}</p>@endif
        </x-dk::card>
    </div>

    <x-dk::card :title="$t('section_biodata')">
        <dl class="grid gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
            @foreach ($rows as [$label, $value])
                <div><dt class="text-gray-500">{{ $label }}</dt><dd class="whitespace-pre-line">{{ $value }}</dd></div>
            @endforeach
        </dl>
        <div class="mt-4 flex flex-wrap gap-2" data-help="{{ $t('help.files') }}">
            @foreach (['foto', 'ijazah'] as $jenis)
                @if ($p->{'berkas_'.$jenis})
                    <x-dk::button size="sm" variant="outline" icon="paperclip" :href="route('dk.siakad.admin.pmb.berkas', [$p->id, $jenis])" target="_blank" data-siakad-pmb-file="{{ $jenis }}">{{ $f($jenis) }}</x-dk::button>
                @else
                    <x-dk::badge variant="gray">{{ $f($jenis) }}: {{ $t('no_file') }}</x-dk::badge>
                @endif
            @endforeach
        </div>
        @if ($p->catatan)<p class="mt-4 text-sm"><span class="text-gray-500">{{ $t('catatan') }}:</span> <span class="whitespace-pre-line">{{ $p->catatan }}</span></p>@endif
    </x-dk::card>

    @if ($canUpdate)
        @if (in_array($p->status, ['baru', 'diverifikasi'], true))
            <x-dk::card :title="$t('decision')" data-siakad-pmb-decision data-help="{{ $t('help.decision') }}">
                @if ($p->status === 'baru')
                    <div class="mb-4 flex items-center justify-between gap-3 rounded-lg bg-gray-50 p-3 text-sm dark:bg-gray-800/50">
                        <span>{{ $t('verify_help') }}</span>
                        <x-dk::button size="sm" variant="outline" icon="check-check" wire:click="verifikasi" data-siakad-pmb-verify>{{ $t('verify') }}</x-dk::button>
                    </div>
                @endif
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-dk::field :label="$t('accept_into')" for="sia-pmb-prodi">
                        <select id="sia-pmb-prodi" wire:model="prodi" class="dk-input">
                            @foreach ($pilihan as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach
                        </select>
                    </x-dk::field>
                    <x-dk::field :label="$t('catatan')" for="sia-pmb-catatan" :help="$t('catatan_help')">
                        <textarea id="sia-pmb-catatan" rows="2" wire:model="catatan" class="dk-input" maxlength="2000"></textarea>
                    </x-dk::field>
                </div>
                <div class="mt-4 flex flex-wrap justify-end gap-2">
                    <x-dk::button variant="danger" icon="x" data-siakad-pmb-refuse
                                  @click="dk.confirm({ message: {{ Js::from($t('refuse_confirm')) }} }).then(ok => ok && $wire.tolak())">{{ $t('refuse') }}</x-dk::button>
                    <x-dk::button icon="check" wire:click="terima" data-siakad-pmb-accept>{{ $t('accept') }}</x-dk::button>
                </div>
            </x-dk::card>
        @elseif ($p->status === 'diterima' && $p->mahasiswa_id === null)
            <x-dk::card :title="$t('enrol')" data-siakad-pmb-enrol data-help="{{ $t('help.enrol') }}">
                <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">{{ $t('enrol_help') }}</p>
                <div class="flex flex-wrap items-end gap-3">
                    <x-dk::field label="NIM" for="sia-pmb-nim" class="min-w-56 flex-1">
                        <input id="sia-pmb-nim" wire:model="nim" class="dk-input" maxlength="30">
                    </x-dk::field>
                    <x-dk::button icon="user-plus" wire:click="jadikanMahasiswa" data-siakad-pmb-enrol-submit>{{ $t('enrol') }}</x-dk::button>
                </div>
            </x-dk::card>
        @endif
    @endif

    @if ($p->mahasiswa)
        <x-dk::alert variant="success" data-siakad-pmb-student>{{ $t('is_student', ['nim' => $p->mahasiswa->nim]) }}</x-dk::alert>
    @endif
</div>
