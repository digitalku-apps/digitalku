@php
    $t = fn (string $k, array $r = []) => __('shop::shop.pesanan.'.$k, $r);
    $rp = fn ($n) => \App\Shop\Support\Rupiah::format((int) $n);
    $tz = (string) setting('general.regional.timezone', config('app.timezone'));
    $w = fn ($d) => $d?->copy()->timezone($tz)->translatedFormat('j M Y H:i');
@endphp
<div class="space-y-6" data-shop-pesanan="{{ $o->id }}">
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" data-help="{{ $t('help.summary') }}">
        <x-dk::stat-card :variant="\App\Shop\Pesanan\Models\Order::WARNA[$o->status] === 'gray' ? 'secondary' : \App\Shop\Pesanan\Models\Order::WARNA[$o->status]" :label="$t('status_kolom')" :value="$o->statusLabel()" icon="activity" />
        <x-dk::stat-card variant="primary" :label="__('shop::shop.checkout.total')" :value="$rp($o->total)" icon="wallet" />
        <x-dk::stat-card variant="success" :label="$t('dibayar')" :value="$rp($o->dibayar)" icon="badge-check" />
        <x-dk::stat-card variant="secondary" :label="__('shop::shop.checkout.pembayaran')" :value="__('shop::shop.checkout.metode.'.$o->metode_bayar)" icon="credit-card" />
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-dk::card :title="$t('rincian')">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="text-start text-xs uppercase text-gray-500">
                            <tr><th class="py-2 text-start">{{ __('shop::shop.keranjang.produk') }}</th><th class="text-start">SKU</th><th class="text-end">{{ __('shop::shop.keranjang.harga') }}</th><th class="text-end">{{ __('shop::shop.keranjang.qty') }}</th><th class="text-end">{{ __('shop::shop.keranjang.subtotal') }}</th></tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach ($o->items as $i)
                                <tr data-item="{{ $i->sku }}">
                                    <td class="py-2">@if ($i->product_id)<a href="{{ route('dk.shop.admin.produk.show', $i->product_id) }}" class="hover:underline">{{ $i->namaLengkap() }}</a>@else{{ $i->namaLengkap() }}@endif</td>
                                    <td class="font-mono text-xs">{{ $i->sku }}</td>
                                    <td class="text-end">{{ $rp($i->harga) }}</td><td class="text-end">{{ $i->qty }}</td><td class="text-end">{{ $rp($i->subtotal) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="text-sm">
                            <tr><td colspan="4" class="pt-3 text-end text-gray-500">{{ __('shop::shop.keranjang.subtotal') }}</td><td class="pt-3 text-end">{{ $rp($o->subtotal) }}</td></tr>
                            <tr><td colspan="4" class="text-end text-gray-500">{{ $t('ongkir') }} @if ($o->pengiriman_label)({{ $o->pengiriman_label }})@endif</td><td class="text-end">{{ $rp($o->ongkir) }}</td></tr>
                            @if ($o->diskon > 0)<tr><td colspan="4" class="text-end text-gray-500">{{ $t('diskon') }}@if ($o->kupon_kode) ({{ $o->kupon_kode }})@endif</td><td class="text-end">−{{ $rp($o->diskon) }}</td></tr>@endif
                            @if ($o->pajak > 0)<tr><td colspan="4" class="text-end text-gray-500">{{ $o->pajakLabel() }}</td><td class="text-end">{{ $rp($o->pajak) }}</td></tr>@endif
                            <tr class="font-semibold"><td colspan="4" class="text-end">{{ __('shop::shop.checkout.total') }}</td><td class="text-end">{{ $rp($o->total) }}</td></tr>
                        </tfoot>
                    </table>
                </div>
            </x-dk::card>

            @if ($o->kanal === \App\Shop\Pesanan\Models\Order::KASIR)
                <x-dk::card :title="__('shop::shop.kasir.title')" data-help="{{ $t('help.kasir') }}" data-shop-kasir>
                    <dl class="grid grid-cols-2 gap-y-1 text-sm">
                        <dt class="text-gray-500">{{ $t('kasir_oleh') }}</dt><dd class="text-end">{{ $o->user?->name ?? '—' }}</dd>
                        @foreach ($o->payments as $p)<dt class="text-gray-500">{{ __('shop::shop.checkout.metode.'.$p->metode) }}@if ($p->referensi) · {{ $p->referensi }}@endif</dt><dd class="text-end">{{ $rp($p->jumlah) }}</dd>@endforeach
                        @if ($o->kembalian > 0)<dt class="text-gray-500">{{ __('shop::shop.kasir.kembalian') }}</dt><dd class="text-end">{{ $rp($o->kembalian) }}</dd>@endif
                        @foreach ($o->returns as $r)<dt class="text-gray-500">{{ $r->nomor }} ({{ __('shop::shop.checkout.metode.'.$r->metode) }})</dt><dd class="text-end">−{{ $rp($r->total) }}</dd>@endforeach
                    </dl>
                    <p class="mt-3"><a href="{{ route('dk.shop.admin.kasir.struk', $o->id) }}" target="struk" class="text-sm font-medium text-primary-600 hover:underline">{{ __('shop::shop.kasir.cetak_struk') }}</a></p>
                </x-dk::card>
            @endif

            @if ($o->metode_bayar === \App\Shop\Pesanan\Models\Order::ONLINE)
                <x-dk::card :title="$t('online_status')" data-help="{{ $t('help.online') }}" data-shop-online>
                    @if ($online)
                        <div class="flex flex-wrap items-center gap-2 text-sm">
                            <x-dk::badge :variant="$online->statusVariant()">{{ __('payment::payment.statuses.'.$online->status) }}</x-dk::badge>
                            <span>{{ $rp($online->amount) }}</span>
                            <span class="font-mono text-xs text-gray-500">{{ $online->order_id }}</span>
                            <span class="text-gray-500">{{ $w($online->created_at) }}</span>
                        </div>
                    @else
                        <p class="text-sm text-gray-500">{{ $t('online_belum') }}</p>
                    @endif
                </x-dk::card>
            @endif

            @if ($o->metode_bayar === \App\Shop\Pesanan\Models\Order::TRANSFER)
                <x-dk::card :title="$t('bukti')" data-help="{{ $t('help.bukti') }}" data-shop-bukti>
                    @forelse ($o->proofs as $p)
                        <div class="border-b border-gray-100 py-3 last:border-0 dark:border-gray-800" data-bukti="{{ $p->id }}">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="text-sm">
                                    <strong>{{ $p->nama_pengirim }}</strong> · {{ $rp($p->jumlah) }} · {{ $p->tanggal->translatedFormat('j M Y') }}
                                    @if ($p->bank_tujuan)<span class="text-gray-500">→ {{ $p->bank_tujuan }}</span>@endif
                                    <x-dk::badge :variant="['menunggu' => 'warning', 'diterima' => 'success', 'ditolak' => 'danger'][$p->status]">{{ $t('bukti_status.'.$p->status) }}</x-dk::badge>
                                    @if ($p->jumlah !== $o->sisaBayar() && $p->status === 'menunggu')<span class="text-xs text-warning-700">{{ $t('jumlah_beda', ['sisa' => $rp($o->sisaBayar())]) }}</span>@endif
                                </div>
                                <x-dk::button size="sm" variant="outline" icon="download" wire:click="unduhBukti({{ $p->id }})">{{ $t('lihat_bukti') }}</x-dk::button>
                            </div>
                            @if ($p->status !== 'menunggu')
                                <p class="mt-1 text-xs text-gray-500">{{ $p->pemeriksa?->name }} · {{ $w($p->diperiksa_at) }}@if ($p->catatan) — {{ $p->catatan }}@endif</p>
                            @elseif ($canUpdate)
                                <div class="mt-3 flex flex-wrap items-end gap-2">
                                    <x-dk::button size="sm" icon="check" wire:click="terimaBukti({{ $p->id }})" wire:confirm="{{ $t('terima_confirm') }}" data-terima-bukti>{{ $t('terima') }}</x-dk::button>
                                    <div class="min-w-48 flex-1"><x-dk::input name="alasanTolak" wire:model="alasanTolak" :placeholder="$t('alasan_tolak')" /></div>
                                    <x-dk::button size="sm" variant="danger" icon="x" wire:click="tolakBukti({{ $p->id }})" data-tolak-bukti>{{ $t('tolak') }}</x-dk::button>
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">{{ $t('bukti_kosong') }}</p>
                    @endforelse
                </x-dk::card>
            @endif

            <x-dk::card :title="$t('riwayat')">
                <ol class="space-y-2 text-sm">
                    @foreach ($o->histories as $h)
                        <li><span class="text-gray-500">{{ $w($h->created_at) }}</span> — <strong>{{ $t('status.'.$h->ke) }}</strong>
                            <span class="text-gray-500">({{ $h->user?->name ?? $t('oleh.'.$h->oleh) }})</span>@if ($h->catatan) · {{ $h->catatan }}@endif</li>
                    @endforeach
                </ol>
            </x-dk::card>
        </div>

        <div class="space-y-6">
            @if ($pilihan !== [])
                <x-dk::card :title="$t('ubah_status')" data-help="{{ $t('help.status') }}" data-shop-ubah-status>
                    <form wire:submit="ubahStatus" class="space-y-3">
                        <x-dk::select name="statusBaru" wire:model.live="statusBaru" :label="$t('status_baru')" :placeholder="'—'" :options="collect($pilihan)->mapWithKeys(fn ($s) => [$s => $t('status.'.$s)])->all()" />
                        @if ($statusBaru === \App\Shop\Pesanan\Models\Order::DIKIRIM)
                            <x-dk::input name="resi" wire:model="resi" :label="$t('resi')" />
                        @endif
                        <x-dk::textarea name="catatanStatus" wire:model="catatanStatus" :label="$t('catatan_status')" rows="2" :help="$t('catatan_status_help')" />
                        <x-dk::button type="submit" icon="arrow-right">{{ $t('simpan_status') }}</x-dk::button>
                    </form>
                </x-dk::card>
            @endif

            <x-dk::card :title="$t('pembeli')">
                <dl class="space-y-1 text-sm">
                    <div>{{ $o->nama }}</div>
                    <div class="text-gray-500">{{ $o->email }} · {{ $o->telepon }}</div>
                    <div class="text-xs text-gray-500">@if ($o->customer_id)@can('shop.pelanggan.view')<a href="{{ route('dk.shop.admin.pelanggan.show', $o->customer_id) }}" class="text-primary-600 hover:underline" data-shop-pelanggan-link>{{ $t('pelanggan_terdaftar') }}</a>@else{{ $t('pelanggan_terdaftar') }}@endcan @else{{ $t('tamu') }}@endif</div>
                    @if ($o->catatan)<div class="mt-2 rounded bg-gray-50 p-2 dark:bg-gray-800">{{ $o->catatan }}</div>@endif
                </dl>
            </x-dk::card>

            <x-dk::card :title="__('shop::shop.checkout.pengiriman')">
                <div class="space-y-1 text-sm">
                    <div>{{ $o->pengiriman_label ?? $t('tanpa_kirim') }}</div>
                    @if ($o->alamat)
                        <div>{{ $o->alamat['penerima'] ?? '' }} · {{ $o->alamat['telepon'] ?? '' }}</div>
                        <div class="text-gray-500">{{ implode(', ', array_filter([$o->alamat['alamat'] ?? null, $o->alamat['kecamatan'] ?? null, $o->alamat['kota'] ?? null, $o->alamat['provinsi'] ?? null, $o->alamat['kode_pos'] ?? null])) }}</div>
                    @endif
                    <div class="text-xs text-gray-500">{{ $t('berat') }}: {{ number_format($o->berat / 1000, 2, ',', '.') }} kg</div>
                    @if ($o->resi)<div>{{ $t('resi') }}: <strong class="font-mono">{{ $o->resi }}</strong></div>@endif
                    @if ($bisaResi && $canUpdate)
                        <div class="pt-2"><x-dk::button size="sm" icon="ticket" wire:click="buatResi" wire:confirm="{{ $t('buat_resi_confirm') }}" data-buat-resi>{{ $t('buat_resi') }}</x-dk::button></div>
                    @endif
                    @if ($lacak)
                        <div class="pt-2" data-lacak>
                            <div class="text-xs font-semibold uppercase text-gray-500">{{ $t('lacak') }}: {{ $lacak['status'] }}</div>
                            <ol class="mt-1 space-y-1 text-xs">@foreach (array_slice($lacak['riwayat'], 0, 8) as $r)<li><span class="text-gray-500">{{ $r['waktu'] }}</span> — {{ $r['keterangan'] }}</li>@endforeach</ol>
                        </div>
                    @endif
                </div>
            </x-dk::card>

            @if ($canUpdate)
                <x-dk::card :title="$t('catatan_internal')">
                    <form wire:submit="simpanCatatan" class="space-y-3">
                        <x-dk::input name="resi" wire:model="resi" :label="$t('resi')" />
                        <x-dk::textarea name="catatanAdmin" wire:model="catatanAdmin" rows="3" :help="$t('catatan_internal_help')" />
                        <x-dk::button type="submit" variant="outline" icon="save">{{ __('shop::shop.akun.simpan') }}</x-dk::button>
                    </form>
                </x-dk::card>
            @endif
        </div>
    </div>
</div>
