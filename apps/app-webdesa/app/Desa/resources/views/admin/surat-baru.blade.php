{{-- Drawer: letter made at the counter. --}}
@php($t = fn (string $k, array $r = []) => __("desa::desa.surat.{$k}", $r))
<div>
    <x-dk::drawer name="desa-surat-baru" :title="$t('create')" size="lg" :confirm-dirty="false"
                  x-on:dk-drawer-open.window="if ($event.detail.name === name) $wire.open()">
        <div class="space-y-4" data-surat-baru>
            <x-dk::field :label="$t('pemohon')" for="surat-cari" :help="$t('cari_help')" :error="$errors->first('pendudukId')">
                @if ($penduduk)
                    <div class="flex items-center justify-between rounded-md border border-gray-200 px-3 py-2 text-sm dark:border-gray-800">
                        <span>{{ $penduduk->nama }} · <span class="font-mono">{{ $penduduk->nikSamar() }}</span></span>
                        <button type="button" class="text-xs text-primary-600 hover:underline" wire:click="$set('pendudukId', null)">{{ $t('ganti') }}</button>
                    </div>
                @else
                    <input id="surat-cari" type="search" wire:model.live.debounce.300ms="cari" class="dk-input" autocomplete="off">
                    @if ($hasil->isNotEmpty())
                        <ul class="mt-1 divide-y divide-gray-100 rounded-md border border-gray-200 text-sm dark:divide-gray-800 dark:border-gray-800" data-surat-hasil>
                            @foreach ($hasil as $p)
                                <li><button type="button" class="w-full px-3 py-2 text-start hover:bg-gray-50 dark:hover:bg-gray-900" wire:click="pilih({{ $p->id }})">{{ $p->nama }}
                                    <span class="font-mono text-xs text-gray-500">{{ $p->nikSamar() }}</span> <span class="text-xs text-gray-500">· {{ $p->tanggal_lahir->format('Y') }}</span></button></li>
                            @endforeach
                        </ul>
                    @elseif (mb_strlen(trim($cari)) >= 3)
                        <p class="mt-1 text-xs text-gray-500">{{ $t('tidak_ditemukan') }}</p>
                    @endif
                @endif
            </x-dk::field>
            <x-dk::field :label="$t('jenis')" for="surat-jenis" :error="$errors->first('jenisId')">
                <select id="surat-jenis" wire:model.live="jenisId" class="dk-input">
                    <option value="">—</option>
                    @foreach ($jenisOpsi as $id => $nama)<option value="{{ $id }}">{{ $nama }}</option>@endforeach
                </select>
            </x-dk::field>
            @if ($jenis)
                @foreach ($jenis->daftarIsian() as $d)
                    <x-dk::field :label="$d['label']" :for="'baru-'.$d['kunci']" :required="$d['wajib']" :error="$errors->first('isian.'.$d['kunci'])">
                        @if ($d['tipe'] === 'textarea')
                            <textarea id="baru-{{ $d['kunci'] }}" wire:model="isian.{{ $d['kunci'] }}" rows="3" class="dk-input"></textarea>
                        @else
                            <input id="baru-{{ $d['kunci'] }}" type="{{ $d['tipe'] === 'date' ? 'date' : ($d['tipe'] === 'number' ? 'number' : 'text') }}" wire:model="isian.{{ $d['kunci'] }}" class="dk-input">
                        @endif
                    </x-dk::field>
                @endforeach
            @endif
        </div>
        <x-slot:footer>
            <x-dk::button variant="ghost" @click="close()">{{ __('dk::ui.cancel') }}</x-dk::button>
            <x-dk::button icon="file-check" wire:click="simpan" wire:loading.attr="disabled" data-surat-simpan>{{ $t('buat_terbitkan') }}</x-dk::button>
        </x-slot:footer>
    </x-dk::drawer>
</div>
