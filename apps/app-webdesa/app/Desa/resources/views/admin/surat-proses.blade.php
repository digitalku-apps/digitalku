{{-- Drawer: work on one letter. $surat or null (not opened yet). --}}
@php($t = fn (string $k, array $r = []) => __("desa::desa.surat.{$k}", $r))
<div>
    <x-dk::drawer name="desa-surat-proses" :title="$surat ? $surat->jenis->nama.' · '.$surat->kode : $t('kelola')" size="lg" :confirm-dirty="false"
                  x-on:dk-drawer-open.window="if ($event.detail.name === name) $wire.open($event.detail.params ?? {})">
        @if ($surat)
            <div class="space-y-5" data-surat-proses="{{ $surat->id }}">
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    <x-dk::badge :variant="\App\Desa\Surat\Models\Surat::WARNA[$surat->status]">{{ $surat->statusLabel() }}</x-dk::badge>
                    <span class="text-gray-500">{{ $t('sumber_'.$surat->sumber) }} · {{ $surat->created_at->timezone(\App\Desa\Situs\Situs::zona())->format('d/m/Y H:i') }}</span>
                    @if ($surat->nomor)<span class="font-mono">{{ $surat->nomor }}</span>@endif
                </div>

                <section>
                    <h3 class="mb-1 text-sm font-semibold">{{ $t('pemohon') }}</h3>
                    <p class="text-sm">{{ $surat->penduduk->nama }} · <span class="font-mono">{{ $surat->penduduk->nikSamar() }}</span>
                        @can('desa.penduduk.view')<a href="{{ route('dk.desa.admin.penduduk.show', $surat->penduduk_id) }}" class="ms-2 text-primary-600 hover:underline">{{ __('desa::desa.penduduk.detail') }}</a>@endcan</p>
                    @if ($surat->penduduk->status !== 'hidup')<p class="text-xs text-danger-600">{{ $t('pemohon_tidak_hidup') }}</p>@endif
                    @if ($surat->email || $surat->telepon)<p class="text-xs text-gray-500">{{ collect([$surat->email, $surat->telepon])->filter()->implode(' · ') }}</p>@endif
                </section>

                @if ($surat->lampiran)
                    <section>
                        <h3 class="mb-1 text-sm font-semibold">{{ $t('lampiran') }}</h3>
                        <ul class="text-sm">@foreach ($surat->lampiran as $i => $l)<li><a href="{{ route('dk.desa.admin.surat.lampiran', [$surat->id, $i]) }}" class="text-primary-600 hover:underline" target="_blank">{{ $t('lampiran_ke', ['n' => $i + 1]) }} ({{ strtoupper(pathinfo($l, PATHINFO_EXTENSION)) }})</a></li>@endforeach</ul>
                    </section>
                @endif

                @php($terbuka = in_array($surat->status, ['diajukan', 'diproses', 'menunggu_ttd'], true))
                @if ($surat->jenis->daftarIsian())
                    <section class="space-y-3">
                        <h3 class="text-sm font-semibold">{{ $t('isian') }}</h3>
                        @foreach ($surat->jenis->daftarIsian() as $d)
                            <x-dk::field :label="$d['label']" :for="'isian-'.$d['kunci']" :error="$errors->first('isian.'.$d['kunci'])">
                                @if ($d['tipe'] === 'textarea')
                                    <textarea id="isian-{{ $d['kunci'] }}" wire:model="isian.{{ $d['kunci'] }}" rows="3" class="dk-input" @disabled(! $terbuka)></textarea>
                                @else
                                    <input id="isian-{{ $d['kunci'] }}" type="{{ $d['tipe'] === 'date' ? 'date' : ($d['tipe'] === 'number' ? 'number' : 'text') }}" wire:model="isian.{{ $d['kunci'] }}" class="dk-input" @disabled(! $terbuka)>
                                @endif
                            </x-dk::field>
                        @endforeach
                    </section>
                @endif

                @if ($surat->status === 'ditolak' && $surat->alasan_tolak)
                    <x-dk::alert variant="danger">{{ $t('alasan_tolak') }}: {{ $surat->alasan_tolak }}</x-dk::alert>
                @endif
                @if ($surat->status === 'menunggu_ttd')
                    <x-dk::alert variant="info">{{ $t('menunggu_ttd_info') }}</x-dk::alert>
                @endif

                <div class="flex flex-wrap gap-2 border-t border-gray-200 pt-4 dark:border-gray-800">
                    @can('desa.surat.proses')
                        @if ($surat->status === 'diajukan')
                            <x-dk::button variant="outline" icon="loader" wire:click="proses" data-surat-aksi="proses">{{ $t('aksi_proses') }}</x-dk::button>
                        @endif
                        @if (in_array($surat->status, ['diajukan', 'diproses'], true))
                            @if ($surat->jenis->daftarIsian())<x-dk::button variant="outline" icon="save" wire:click="simpanIsian">{{ $t('aksi_simpan_isian') }}</x-dk::button>@endif
                            <x-dk::button icon="check" wire:click="selesaikan" wire:loading.attr="disabled" data-surat-aksi="selesaikan">{{ $surat->jenis->perlu_ttd ? $t('aksi_ajukan_ttd') : $t('aksi_selesaikan') }}</x-dk::button>
                        @endif
                        @if ($surat->status === 'selesai')
                            <x-dk::button variant="outline" icon="refresh-cw" wire:click="buatUlang">{{ $t('aksi_buat_ulang') }}</x-dk::button>
                        @endif
                    @endcan
                    @can('desa.surat.ttd')
                        @if ($surat->status === 'menunggu_ttd')
                            <x-dk::button icon="pen-line" wire:click="setujui" wire:loading.attr="disabled" data-surat-aksi="setujui">{{ $t('aksi_setujui') }}</x-dk::button>
                        @endif
                    @endcan
                    @if ($surat->selesai())
                        <x-dk::button variant="outline" icon="download" :href="route('dk.desa.admin.surat.unduh', $surat->id)">{{ $t('unduh_pdf') }}</x-dk::button>
                    @endif
                </div>

                @can('desa.surat.proses')
                    @if ($terbuka)
                        <section class="space-y-2 rounded-lg border border-danger-200 p-3 dark:border-danger-900">
                            <x-dk::field :label="$t('alasan_tolak')" for="surat-alasan" :error="$errors->first('alasan')">
                                <textarea id="surat-alasan" wire:model="alasan" rows="2" class="dk-input"></textarea>
                            </x-dk::field>
                            <x-dk::button variant="danger" size="sm" icon="x" wire:click="tolak" wire:confirm="{{ $t('tolak_konfirmasi') }}" data-surat-aksi="tolak">{{ $t('aksi_tolak') }}</x-dk::button>
                        </section>
                    @endif
                @endcan
            </div>
        @endif
    </x-dk::drawer>
</div>
