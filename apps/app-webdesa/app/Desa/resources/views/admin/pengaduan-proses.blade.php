{{-- Drawer: read and answer one complaint. $pengaduan or null (not opened yet). Reporter text is plain text. --}}
@php($t = fn (string $k, array $r = []) => __("desa::desa.pengaduan.{$k}", $r))
<div>
    <x-dk::drawer name="desa-pengaduan-proses" :title="$pengaduan ? $pengaduan->kode : $t('kelola')" size="lg"
                  x-on:dk-drawer-open.window="if ($event.detail.name === name) $wire.open($event.detail.params ?? {})">
        @if ($pengaduan)
            <div class="space-y-5" data-pengaduan-proses="{{ $pengaduan->id }}">
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    <x-dk::badge :variant="\App\Desa\Pengaduan\Models\Pengaduan::WARNA[$pengaduan->status]">{{ $pengaduan->statusLabel() }}</x-dk::badge>
                    <span class="text-gray-500">{{ $pengaduan->kategoriLabel() }} · {{ $pengaduan->created_at->timezone(\App\Desa\Situs\Situs::zona())->format('d/m/Y H:i') }}</span>
                </div>

                <section>
                    <h3 class="text-base font-semibold">{{ $pengaduan->judul }}</h3>
                    <p class="mt-1 whitespace-pre-line text-sm">{{ $pengaduan->isi }}</p>
                </section>

                <section>
                    <h3 class="mb-1 text-sm font-semibold">{{ $t('pelapor') }}</h3>
                    <p class="text-sm">{{ $pengaduan->nama }}</p>
                    <p class="text-xs text-gray-500">{{ collect([$pengaduan->telepon, $pengaduan->email])->filter()->implode(' · ') }}</p>
                </section>

                @if ($pengaduan->foto)
                    <section>
                        <h3 class="mb-1 text-sm font-semibold">{{ $t('foto') }}</h3>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($pengaduan->foto as $i => $f)
                                <a href="{{ route('dk.desa.admin.pengaduan.foto', [$pengaduan->id, $i]) }}" target="_blank" class="block">
                                    <img src="{{ route('dk.desa.admin.pengaduan.foto', [$pengaduan->id, $i]) }}" alt="{{ $t('foto_ke', ['n' => $i + 1]) }}" class="size-24 rounded-lg border border-gray-200 object-cover dark:border-gray-800">
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif

                @can('desa.pengaduan.update')
                    <form wire:submit="simpan" class="space-y-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                        <x-dk::field :label="$t('status')" for="pengaduan-status" :error="$errors->first('status')">
                            <select id="pengaduan-status" wire:model="status" class="dk-input">
                                @foreach (\App\Desa\Pengaduan\Models\Pengaduan::statusOptions() as $v => $label)<option value="{{ $v }}">{{ $label }}</option>@endforeach
                            </select>
                        </x-dk::field>
                        <x-dk::field :label="$t('tanggapan')" for="pengaduan-tanggapan" :help="$t('tanggapan_hint')" :error="$errors->first('tanggapan')">
                            <textarea id="pengaduan-tanggapan" wire:model="tanggapan" rows="4" class="dk-input"></textarea>
                        </x-dk::field>
                        <label class="flex items-start gap-2 text-sm">
                            <input type="checkbox" wire:model="publik" class="mt-0.5 rounded border-gray-300">
                            <span>{{ $t('publik_label') }}<span class="block text-xs text-gray-500">{{ $t('publik_hint') }}</span></span>
                        </label>
                        <x-dk::button type="submit" icon="save" wire:loading.attr="disabled" data-pengaduan-simpan>{{ __('dk::ui.save') }}</x-dk::button>
                    </form>
                @else
                    @if ($pengaduan->tanggapan)
                        <section><h3 class="mb-1 text-sm font-semibold">{{ $t('tanggapan') }}</h3><p class="whitespace-pre-line text-sm">{{ $pengaduan->tanggapan }}</p></section>
                    @endif
                @endcan
                @if ($pengaduan->ditanggapi_at)
                    <p class="text-xs text-gray-500">{{ $t('ditanggapi_oleh', ['nama' => $pengaduan->petugas?->name ?? '—', 'waktu' => $pengaduan->ditanggapi_at->timezone(\App\Desa\Situs\Situs::zona())->format('d/m/Y H:i')]) }}</p>
                @endif
            </div>
        @endif
    </x-dk::drawer>
</div>
