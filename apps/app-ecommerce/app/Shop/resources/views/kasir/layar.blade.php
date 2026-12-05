@php
    $t = fn (string $k, array $r = []) => __('shop::shop.kasir.'.$k, $r);
    $rp = fn ($n) => \App\Shop\Support\Rupiah::format((int) $n);
    $input = 'w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-700 dark:bg-gray-900';
    $btn = 'inline-flex items-center justify-center gap-1 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:hover:bg-gray-800';
@endphp
<div class="flex min-h-screen flex-col bg-gray-50 text-gray-900 dark:bg-gray-950 dark:text-gray-100" data-kasir
     x-data
     x-on:keydown.window.f2.prevent="$refs.cari?.focus()"
     x-on:keydown.window.f9.prevent="$wire.proses()"
     x-on:dk-kasir-struk.window="window.open($event.detail.url, 'struk', 'width=420,height=680')">
    <header class="flex flex-wrap items-center gap-2 border-b border-gray-200 bg-white px-4 py-2 dark:border-gray-800 dark:bg-gray-900">
        <a href="{{ route('dk.shop.admin.pesanan') }}" class="{{ $btn }}" title="{{ $t('keluar') }}"><x-dk::icon name="arrow-left" class="size-4" /></a>
        <h1 class="text-base font-semibold">{{ $t('title') }}</h1>
        @if ($shift)
            <span class="text-xs text-gray-500" data-shift="{{ $shift->id }}">{{ $t('shift_info', ['nama' => auth()->user()->name, 'waktu' => $shift->dibuka_at->timezone((string) setting('general.regional.timezone', config('app.timezone')))->format('H:i')]) }}</span>
            <div class="ms-auto flex flex-wrap gap-2">
                <button type="button" class="{{ $btn }}" wire:click="bukaPanel('riwayat')" data-panel-riwayat><x-dk::icon name="history" class="size-4" />{{ $t('riwayat') }}</button>
                <button type="button" class="{{ $btn }}" wire:click="bukaPanel('kas')" data-panel-kas><x-dk::icon name="wallet" class="size-4" />{{ $t('kas') }}</button>
                @if ($bisaRetur)<button type="button" class="{{ $btn }}" wire:click="bukaPanel('retur')" data-panel-retur><x-dk::icon name="undo-2" class="size-4" />{{ $t('retur') }}</button>@endif
                <button type="button" class="{{ $btn }}" wire:click="bukaPanel('tutup')" data-panel-tutup><x-dk::icon name="lock" class="size-4" />{{ $t('tutup_shift') }}</button>
            </div>
        @endif
    </header>

    @if ($pesan)
        <div class="border-b border-amber-200 bg-amber-50 px-4 py-2 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-100" role="status" data-kasir-pesan>{{ $pesan }}</div>
    @endif

    @if (! $shift)
        <form wire:submit="bukaShift" class="mx-auto mt-16 w-full max-w-sm space-y-4 rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900" data-buka-shift>
            <h2 class="text-lg font-semibold">{{ $t('buka_shift') }}</h2>
            <p class="text-sm text-gray-500">{{ $t('buka_shift_help') }}</p>
            <label class="block text-sm font-medium">{{ $t('kas_awal') }}
                <input type="number" min="0" wire:model="kasAwal" class="{{ $input }} mt-1" autofocus>
            </label>
            @error('kasAwal')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
            <button type="submit" class="w-full rounded-lg bg-primary-600 px-4 py-2.5 font-semibold text-white hover:bg-primary-700">{{ $t('buka_shift') }}</button>
        </form>
    @else
        <div class="grid flex-1 gap-4 p-4 lg:grid-cols-12">
            <section class="space-y-3 lg:col-span-7">
                @if ($panel === 'kas')
                    <form wire:submit="simpanKas" class="space-y-3 rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900" data-form-kas>
                        <h2 class="font-semibold">{{ $t('kas') }}</h2>
                        <div class="grid gap-3 sm:grid-cols-3">
                            <select wire:model="jenisKas" class="{{ $input }}">@foreach (\App\Shop\Kasir\Models\CashMove::MANUAL as $j)<option value="{{ $j }}">{{ $t('kas_'.$j) }}</option>@endforeach</select>
                            <input type="number" min="1" wire:model="jumlahKas" placeholder="{{ $t('jumlah') }}" class="{{ $input }}">
                            <input type="text" wire:model="catatanKas" maxlength="255" placeholder="{{ $t('catatan') }}" class="{{ $input }}">
                        </div>
                        @error('jumlahKas')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                        <button type="submit" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white">{{ $t('simpan') }}</button>
                    </form>
                @elseif ($panel === 'tutup' && $ringkasan)
                    <form wire:submit="tutupShift" class="space-y-3 rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900" data-form-tutup>
                        <h2 class="font-semibold">{{ $t('tutup_shift') }}</h2>
                        <dl class="grid grid-cols-2 gap-x-4 gap-y-1 text-sm">
                            <dt class="text-gray-500">{{ $t('kas_awal') }}</dt><dd class="text-end">{{ $rp($shift->kas_awal) }}</dd>
                            <dt class="text-gray-500">{{ $t('transaksi') }}</dt><dd class="text-end">{{ $ringkasan['transaksi'] }} · {{ $rp($ringkasan['penjualan']) }}</dd>
                            @foreach ($ringkasan['per_metode'] as $m => $n)<dt class="text-gray-500">{{ __('shop::shop.checkout.metode.'.$m) }}</dt><dd class="text-end">{{ $rp($n) }}</dd>@endforeach
                            <dt class="text-gray-500">{{ $t('kembalian') }}</dt><dd class="text-end">−{{ $rp($ringkasan['kembalian']) }}</dd>
                            @foreach (['masuk' => '', 'keluar' => '−', 'setor' => '−', 'retur' => '−'] as $k => $tanda)
                                @if ($ringkasan[$k] > 0)<dt class="text-gray-500">{{ $t('kas_'.$k) }}</dt><dd class="text-end">{{ $tanda }}{{ $rp($ringkasan[$k]) }}</dd>@endif
                            @endforeach
                            <dt class="font-semibold">{{ $t('kas_seharusnya') }}</dt><dd class="text-end font-semibold" data-kas-seharusnya>{{ $rp($ringkasan['kas_seharusnya']) }}</dd>
                        </dl>
                        <label class="block text-sm font-medium">{{ $t('kas_dihitung') }}<input type="number" min="0" wire:model="kasDihitung" class="{{ $input }} mt-1"></label>
                        @error('kasDihitung')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                        <input type="text" wire:model="catatanTutup" maxlength="500" placeholder="{{ $t('catatan') }}" class="{{ $input }}">
                        <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white" wire:confirm="{{ $t('tutup_confirm') }}">{{ $t('tutup_shift') }}</button>
                    </form>
                @elseif ($panel === 'retur')
                    <div class="space-y-3 rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900" data-form-retur>
                        <h2 class="font-semibold">{{ $t('retur') }}</h2>
                        <form wire:submit="cariRetur" class="flex gap-2">
                            <input type="text" wire:model="nomorRetur" placeholder="{{ $t('nomor_transaksi') }}" class="{{ $input }}">
                            <button type="submit" class="{{ $btn }}">{{ $t('cari') }}</button>
                        </form>
                        @error('nomorRetur')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                        @if ($orderRetur)
                            <form wire:submit="simpanRetur" class="space-y-3">
                                <table class="w-full text-sm">
                                    @foreach ($orderRetur->items as $i)
                                        @php($sisa = $i->qty - $i->qty_retur)
                                        <tr class="border-b border-gray-100 dark:border-gray-800"><td class="py-1">{{ $i->nama }}@if ($i->varian) — {{ $i->varian }}@endif<br><span class="text-xs text-gray-500">{{ $t('terjual', ['qty' => $i->qty, 'retur' => $i->qty_retur]) }}</span></td>
                                            <td class="w-24 py-1"><input type="number" min="0" max="{{ $sisa }}" wire:model="qtyRetur.{{ $i->id }}" @disabled($sisa === 0) class="{{ $input }}" data-qty-retur="{{ $i->id }}"></td></tr>
                                    @endforeach
                                </table>
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <select wire:model="metodeRetur" class="{{ $input }}">@foreach ($metode as $m)<option value="{{ $m }}">{{ __('shop::shop.checkout.metode.'.$m) }}</option>@endforeach</select>
                                    <input type="text" wire:model="alasanRetur" maxlength="500" placeholder="{{ $t('alasan') }}" class="{{ $input }}">
                                </div>
                                @error('alasanRetur')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                                <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white">{{ $t('simpan_retur') }}</button>
                            </form>
                        @endif
                    </div>
                @elseif ($panel === 'riwayat')
                    <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900" data-riwayat>
                        <h2 class="mb-2 font-semibold">{{ $t('riwayat') }}</h2>
                        <table class="w-full text-sm">
                            @forelse ($riwayat as $o)
                                <tr class="border-b border-gray-100 dark:border-gray-800"><td class="py-1.5">{{ $o->nomor }}<br><span class="text-xs text-gray-500">{{ $o->created_at->timezone((string) setting('general.regional.timezone', config('app.timezone')))->format('H:i') }} · {{ __('shop::shop.checkout.metode.'.$o->metode_bayar) }}@if ($o->status !== 'selesai') · {{ $o->statusLabel() }}@endif</span></td>
                                    <td class="text-end">{{ $rp($o->total) }}</td>
                                    <td class="w-20 text-end"><a href="{{ route('dk.shop.admin.kasir.struk', ['order' => $o->id, 'cetak' => 1]) }}" target="struk" class="text-primary-600 hover:underline">{{ $t('cetak') }}</a></td></tr>
                            @empty
                                <tr><td class="py-2 text-gray-500">{{ $t('belum_ada') }}</td></tr>
                            @endforelse
                        </table>
                    </div>
                @endif

                <input type="search" x-ref="cari" wire:model.live.debounce.300ms="cari" wire:keydown.enter.prevent="scan" autofocus autocomplete="off"
                       placeholder="{{ $t('cari_placeholder') }}" class="{{ $input }} py-3 text-base" data-kasir-cari>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 xl:grid-cols-4" data-kasir-hasil>
                    @foreach ($hasil as $v)
                        <button type="button" wire:click="tambah({{ $v->id }})" class="rounded-lg border border-gray-200 bg-white p-3 text-start hover:border-primary-500 dark:border-gray-800 dark:bg-gray-900" data-tambah="{{ $v->id }}">
                            <span class="block text-sm font-medium leading-tight">{{ $v->product->nama() }}</span>
                            @if ($v->label() !== '')<span class="block text-xs text-gray-500">{{ $v->label() }}</span>@endif
                            <span class="mt-1 block text-sm font-semibold">{{ $rp($v->harga) }}</span>
                            <span class="block text-xs text-gray-500">{{ $v->sku }}@if ($v->kelola_stok) · {{ $t('stok', ['n' => $v->stok]) }}@endif</span>
                        </button>
                    @endforeach
                </div>
                <p class="text-xs text-gray-500">{{ $t('pintasan') }}</p>
            </section>

            <section class="space-y-3 lg:col-span-5">
                <div class="rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900" data-kasir-keranjang>
                    @forelse ($keranjang as $id => $l)
                        @php($v = $variants[$id] ?? null)
                        @if ($v)
                            <div class="flex items-start gap-2 border-b border-gray-100 p-3 last:border-0 dark:border-gray-800" data-baris="{{ $id }}">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium">{{ $v->product->nama() }}@if ($v->label() !== '') — {{ $v->label() }}@endif</p>
                                    <p class="text-xs text-gray-500">{{ $rp($v->harga) }}</p>
                                    <label class="mt-1 flex items-center gap-1 text-xs text-gray-500">{{ $t('diskon') }}
                                        <input type="number" min="0" wire:model.live.debounce.500ms="keranjang.{{ $id }}.diskon" class="w-24 rounded border border-gray-300 px-2 py-0.5 text-xs dark:border-gray-700 dark:bg-gray-900"></label>
                                </div>
                                <div class="flex items-center gap-1">
                                    <button type="button" class="size-7 rounded border border-gray-300 dark:border-gray-700" wire:click="ubahQty({{ $id }}, {{ $l['qty'] - 1 }})" aria-label="−">−</button>
                                    <input type="number" min="1" wire:model.live.debounce.500ms="keranjang.{{ $id }}.qty" class="w-14 rounded border border-gray-300 px-1 py-0.5 text-center text-sm dark:border-gray-700 dark:bg-gray-900" data-qty="{{ $id }}">
                                    <button type="button" class="size-7 rounded border border-gray-300 dark:border-gray-700" wire:click="ubahQty({{ $id }}, {{ $l['qty'] + 1 }})" aria-label="+">+</button>
                                </div>
                                <div class="w-24 text-end text-sm font-medium">{{ $rp(max(0, $v->harga * $l['qty'] - (int) $l['diskon'])) }}</div>
                                <button type="button" class="text-gray-400 hover:text-red-600" wire:click="ubahQty({{ $id }}, 0)" aria-label="{{ $t('hapus') }}"><x-dk::icon name="x" class="size-4" /></button>
                            </div>
                        @endif
                    @empty
                        <p class="p-6 text-center text-sm text-gray-500" data-keranjang-kosong>{{ $terakhir ? $t('selesai') : $t('kosong') }}</p>
                        @if ($terakhir)
                            <p class="pb-4 text-center"><a href="{{ route('dk.shop.admin.kasir.struk', ['order' => $terakhir, 'cetak' => 1]) }}" target="struk" class="text-sm font-medium text-primary-600 hover:underline" data-struk-terakhir>{{ $t('cetak_struk') }}</a></p>
                        @endif
                    @endforelse
                </div>

                <div class="space-y-2 rounded-xl border border-gray-200 bg-white p-3 dark:border-gray-800 dark:bg-gray-900">
                    @if ($customer)
                        <p class="flex items-center justify-between text-sm" data-pelanggan="{{ $customer->id }}"><span><x-dk::icon name="user" class="inline size-4" /> {{ $customer->nama }} · {{ $customer->telepon ?? $customer->email }}</span>
                            <button type="button" class="text-xs text-red-600" wire:click="pilihPelanggan(null)">{{ $t('hapus') }}</button></p>
                    @else
                        <input type="search" wire:model.live.debounce.400ms="cariPelanggan" placeholder="{{ $t('cari_pelanggan') }}" class="{{ $input }}">
                        @foreach ($pelanggan as $c)
                            <button type="button" class="block w-full rounded px-2 py-1 text-start text-sm hover:bg-gray-100 dark:hover:bg-gray-800" wire:click="pilihPelanggan({{ $c->id }})">{{ $c->nama }} <span class="text-gray-500">· {{ $c->email }}</span></button>
                        @endforeach
                    @endif
                    <label class="flex items-center justify-between gap-2 text-sm">{{ $t('diskon_total') }}
                        <input type="number" min="0" wire:model.live.debounce.500ms="diskonTotal" class="w-32 rounded border border-gray-300 px-2 py-1 text-end text-sm dark:border-gray-700 dark:bg-gray-900"></label>
                    @if ($batasDiskon !== null)<p class="text-xs text-gray-500">{{ $t('batas_diskon', ['batas' => rtrim(rtrim(number_format($batasDiskon, 2, ',', '.'), '0'), ',')]) }}</p>@endif
                </div>

                @if ($rincian)
                    <div class="space-y-2 rounded-xl border border-gray-200 bg-white p-3 dark:border-gray-800 dark:bg-gray-900" data-kasir-bayar>
                        <dl class="grid grid-cols-2 gap-y-0.5 text-sm">
                            <dt class="text-gray-500">{{ __('shop::shop.keranjang.subtotal') }}</dt><dd class="text-end">{{ $rp($rincian->subtotal) }}</dd>
                            @if ($rincian->diskon)<dt class="text-gray-500">{{ __('shop::shop.pesanan.diskon') }}</dt><dd class="text-end">−{{ $rp($rincian->diskon) }}</dd>@endif
                            @if ($rincian->pajak)<dt class="text-gray-500">{{ $rincian->pajakLabel() }}</dt><dd class="text-end">{{ $rp($rincian->pajak) }}</dd>@endif
                            <dt class="text-lg font-bold">{{ __('shop::shop.checkout.total') }}</dt><dd class="text-end text-2xl font-bold" data-kasir-total>{{ $rp($rincian->total) }}</dd>
                        </dl>
                        @foreach ($bayar as $i => $b)
                            <div class="flex gap-2" wire:key="bayar-{{ $i }}">
                                <select wire:model.live="bayar.{{ $i }}.metode" class="{{ $input }} w-32">@foreach ($metode as $m)<option value="{{ $m }}">{{ __('shop::shop.checkout.metode.'.$m) }}</option>@endforeach</select>
                                <input type="number" min="0" wire:model.live.debounce.400ms="bayar.{{ $i }}.jumlah" placeholder="{{ $t('jumlah') }}" class="{{ $input }}" data-bayar-jumlah="{{ $i }}">
                                @if ($b['metode'] !== 'tunai')<input type="text" wire:model="bayar.{{ $i }}.referensi" maxlength="100" placeholder="{{ $t('referensi') }}" class="{{ $input }}">@endif
                                @if (count($bayar) > 1)<button type="button" class="text-gray-400 hover:text-red-600" wire:click="hapusBayar({{ $i }})"><x-dk::icon name="x" class="size-4" /></button>@endif
                            </div>
                        @endforeach
                        <div class="flex gap-2">
                            <button type="button" class="{{ $btn }}" wire:click="uangPas" data-uang-pas>{{ $t('uang_pas') }}</button>
                            <button type="button" class="{{ $btn }}" wire:click="tambahBayar">{{ $t('tambah_metode') }}</button>
                        </div>
                        <p class="flex justify-between text-sm">
                            @if ($kurang > 0)<span class="text-red-600">{{ $t('kurang') }}</span><span class="font-semibold text-red-600">{{ $rp($kurang) }}</span>
                            @else<span>{{ $t('kembalian') }}</span><span class="text-lg font-bold" data-kembalian>{{ $rp($kembalian) }}</span>@endif
                        </p>
                        <input type="text" wire:model="catatan" maxlength="500" placeholder="{{ $t('catatan') }}" class="{{ $input }}">
                        <button type="button" wire:click="proses" wire:loading.attr="disabled" @disabled($kurang > 0)
                                class="w-full rounded-lg bg-primary-600 px-4 py-3 text-lg font-bold text-white hover:bg-primary-700 disabled:opacity-50" data-kasir-proses>{{ $t('bayar') }} (F9)</button>
                    </div>
                @endif
            </section>
        </div>
    @endif
</div>
