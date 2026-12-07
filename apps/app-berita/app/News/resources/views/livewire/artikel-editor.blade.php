@php
    $t = fn (string $k, array $r = []) => __('news::news.artikel.'.$k, $r);
    $tz = (string) preference('general.regional.timezone', null, config('app.timezone'));
    $w = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->timezone($tz)->translatedFormat('j M Y H:i') : '—';
@endphp
<div class="grid gap-6 lg:grid-cols-3" @unless ($readOnly || $artikel === null) wire:poll.60s="denyut" @endunless data-news-editor>
    <div class="space-y-4 lg:col-span-2">
        @if ($readOnly)
            <x-dk::alert variant="info" data-news-readonly>{{ $t('hanya_baca') }}</x-dk::alert>
        @endif
        @if ($pemegangKunci)
            <x-dk::alert variant="warning" data-news-terkunci>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span>{{ $t('sedang_disunting', ['nama' => $pemegangKunci->name]) }}</span>
                    <x-dk::button size="sm" variant="outline" wire:click="ambilAlih" data-news-ambil-alih>{{ $t('ambil_alih') }}</x-dk::button>
                </div>
            </x-dk::alert>
        @endif
        <x-dk::card>
            @include('dk::livewire.form.body')
        </x-dk::card>
    </div>

    <div class="space-y-6">
        <x-dk::card :title="$t('panel_status')" data-help="{{ $t('help.status') }}">
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between gap-3"><dt class="text-gray-500">{{ $t('status_kolom') }}</dt>
                    <dd>@if ($artikel)<x-dk::badge :variant="\App\News\Artikel\Models\Article::WARNA[$artikel->statusTampil()]" data-news-status="{{ $artikel->statusTampil() }}">{{ $artikel->statusLabel() }}</x-dk::badge>@else<x-dk::badge variant="gray">{{ $t('status.baru') }}</x-dk::badge>@endif</dd></div>
                @if ($artikel)
                    <div class="flex justify-between gap-3"><dt class="text-gray-500">{{ $t('penulis') }}</dt><dd class="text-end">{{ $artikel->byline() ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-gray-500">{{ $t('waktu_terbit') }}</dt><dd class="text-end">{{ $w($artikel->diterbitkan_at) }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-gray-500">{{ $t('editor') }}</dt><dd class="text-end">{{ $artikel->editor?->name ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-gray-500">{{ $t('diperbarui') }}</dt><dd class="text-end">{{ $w($artikel->updated_at) }}</dd></div>
                @endif
            </dl>

            @if ($artikel)
                <x-dk::button variant="link" icon="external-link" :href="\App\News\Situs\Portal::artikelUrl($artikel)" target="_blank" class="mt-3" data-news-lihat>{{ $artikel->tayang() ? $t('lihat') : $t('pratinjau') }}</x-dk::button>
            @endif
            @unless ($readOnly)
                <div class="mt-4 grid gap-2">
                    <x-dk::button type="submit" :form="$formId" variant="outline" icon="save" wire:loading.attr="disabled" data-news-simpan>{{ $t('simpan') }}</x-dk::button>
                    @if ($boleh['kirim'])
                        <x-dk::button variant="outline" icon="send" wire:click="kirim" wire:loading.attr="disabled" data-news-kirim>{{ $t('kirim_review') }}</x-dk::button>
                    @endif
                    @if ($boleh['terbit'])
                        <x-dk::button icon="globe" wire:click="terbit" wire:loading.attr="disabled" data-news-terbit>{{ $artikel?->status === \App\News\Artikel\Models\Article::TERBIT ? $t('perbarui_terbit') : $t('terbitkan') }}</x-dk::button>
                    @endif
                    @if ($boleh['tarik'])
                        <x-dk::button variant="ghost" icon="eye-off" wire:click="tarik" wire:confirm="{{ $t('tarik_confirm') }}" data-news-tarik>{{ $t('tarik') }}</x-dk::button>
                    @endif
                    @if ($boleh['arsip'])
                        <x-dk::button variant="ghost" icon="archive" wire:click="arsipkan" wire:confirm="{{ $t('arsip_confirm') }}" data-news-arsip>{{ $t('arsipkan') }}</x-dk::button>
                    @endif
                </div>
            @endunless
        </x-dk::card>

        @if ($artikel)
            <x-dk::card :title="$t('catatan_redaksi')" data-help="{{ $t('help.catatan') }}">
                <div class="space-y-2">
                    <x-dk::textarea wire:model="catatan" rows="3" :placeholder="$t('catatan_placeholder')" data-news-catatan />
                    @error('catatan')<p class="text-xs text-danger-600">{{ $message }}</p>@enderror
                    <div class="flex flex-wrap gap-2">
                        <x-dk::button size="sm" variant="outline" wire:click="tambahCatatan" data-news-tambah-catatan>{{ $t('tambah_catatan') }}</x-dk::button>
                        @if ($boleh['kembalikan'])
                            <x-dk::button size="sm" variant="danger" icon="undo-2" wire:click="kembalikan" data-news-kembalikan>{{ $t('kembalikan') }}</x-dk::button>
                        @endif
                    </div>
                </div>
                <ul class="mt-4 space-y-3 text-sm" data-news-notes>
                    @forelse ($artikel->notes as $n)
                        <li @class(['rounded-md p-2', 'bg-warning-50 dark:bg-warning-950/30' => $n->jenis === \App\News\Artikel\Models\Note::KEMBALI])>
                            <div class="text-xs text-gray-500">{{ $n->user?->name ?? '—' }} · {{ $w($n->created_at) }}</div>
                            <div class="whitespace-pre-line">{{ $n->isi }}</div>
                        </li>
                    @empty
                        <li class="text-gray-500">{{ $t('catatan_kosong') }}</li>
                    @endforelse
                </ul>
            </x-dk::card>

            <x-dk::card :title="$t('revisi')" data-help="{{ $t('help.revisi') }}">
                <ul class="divide-y divide-gray-100 text-sm dark:divide-gray-800" data-news-revisi>
                    @foreach ($artikel->revisions as $r)
                        <li class="flex items-center justify-between gap-2 py-2">
                            <span><span class="font-medium">{{ $w($r->created_at) }}</span><br><span class="text-xs text-gray-500">{{ $r->user?->name ?? '—' }} · {{ \Illuminate\Support\Str::limit($r->judul, 40) }}</span></span>
                            @if ($boleh['pulihkan'] && ! $loop->first)
                                <x-dk::button size="sm" variant="ghost" icon="history" wire:click="pulihkan({{ $r->id }})" wire:confirm="{{ $t('pulihkan_confirm') }}">{{ $t('pulihkan') }}</x-dk::button>
                            @elseif ($loop->first)
                                <span class="text-xs text-gray-500">{{ $t('revisi_terkini') }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </x-dk::card>
        @endif
    </div>
</div>
