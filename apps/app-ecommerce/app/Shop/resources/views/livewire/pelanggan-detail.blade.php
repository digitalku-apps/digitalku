@php
    $t = fn (string $k, array $r = []) => __('shop::shop.pelanggan.'.$k, $r);
    $rp = fn ($n) => \App\Shop\Support\Rupiah::format((int) $n);
    $tz = (string) setting('general.regional.timezone', config('app.timezone'));
    $w = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->timezone($tz)->translatedFormat('j M Y H:i') : '—';
@endphp
<div class="space-y-6" data-shop-pelanggan="{{ $c->id }}">
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" data-help="{{ $t('help.summary') }}">
        <x-dk::stat-card variant="primary" :label="$t('jumlah_pesanan')" :value="number_format($ringkasan['pesanan'], 0, ',', '.')" icon="shopping-bag" />
        <x-dk::stat-card variant="success" :label="$t('total_belanja')" :value="$rp($ringkasan['belanja'])" icon="wallet" />
        <x-dk::stat-card variant="info" :label="$t('rata_belanja')" :value="$rp($ringkasan['rata'])" icon="chart-column" />
        <x-dk::stat-card variant="accent" :label="$t('terakhir_belanja')" :value="$ringkasan['terakhir'] ? $w($ringkasan['terakhir']) : '—'" icon="calendar" />
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-dk::card :title="$t('riwayat_pesanan')" data-help="{{ $t('help.orders') }}">
                @if ($pesanan->isEmpty())
                    <x-dk::empty-state icon="shopping-bag" :title="$t('pesanan_kosong')" />
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm" data-shop-pelanggan-pesanan>
                            <thead class="text-xs uppercase text-gray-500">
                                <tr><th class="py-2 text-start">{{ __('shop::shop.pesanan.nomor') }}</th><th class="text-start">{{ __('shop::shop.pesanan.tanggal') }}</th><th class="text-start">{{ __('shop::shop.pesanan.status_kolom') }}</th><th class="text-end">{{ __('shop::shop.checkout.total') }}</th></tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @foreach ($pesanan as $o)
                                    <tr>
                                        <td class="py-2"><a href="{{ route('dk.shop.admin.pesanan.show', $o->id) }}" class="font-medium text-primary-600 hover:underline">{{ $o->nomor }}</a>
                                            @if ($o->kanal === \App\Shop\Pesanan\Models\Order::KASIR)<span class="ms-1 text-xs text-gray-500">({{ __('shop::shop.pesanan.kanal_kasir') }})</span>@endif</td>
                                        <td>{{ $w($o->created_at) }}</td>
                                        <td><x-dk::badge :variant="\App\Shop\Pesanan\Models\Order::WARNA[$o->status]">{{ $o->statusLabel() }}</x-dk::badge></td>
                                        <td class="text-end">{{ $rp($o->total) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($ringkasan['pesanan'] > $pesanan->count())
                        <p class="mt-3 text-xs text-gray-500">{{ $t('pesanan_terbaru', ['n' => $pesanan->count(), 'total' => $ringkasan['pesanan']]) }}</p>
                    @endif
                @endif
            </x-dk::card>

            <x-dk::card :title="__('shop::shop.akun.menu.unduhan')" data-help="{{ $t('help.downloads') }}">
                @if ($unduhan->isEmpty())
                    <p class="text-sm text-gray-500">{{ $t('unduhan_kosong') }}</p>
                @else
                    <ul class="divide-y divide-gray-100 text-sm dark:divide-gray-800" data-shop-pelanggan-unduhan>
                        @foreach ($unduhan as $d)
                            @php($st = $unduhStatus($d))
                            <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                                <span>{{ $d->item->namaLengkap() }} · <a href="{{ route('dk.shop.admin.pesanan.show', $d->order_id) }}" class="text-primary-600 hover:underline">{{ $d->order->nomor }}</a></span>
                                <span class="flex items-center gap-2 text-xs text-gray-500">
                                    {{ $t('diunduh', ['n' => $d->jumlah]) }}@if ($d->batas !== null) / {{ $d->batas }}@endif
                                    <x-dk::badge :variant="$st === 'tersedia' ? 'success' : ($st === 'dicabut' ? 'danger' : 'warning')">{{ __('shop::shop.unduhan.status.'.$st) }}</x-dk::badge>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-dk::card>
        </div>

        <div class="space-y-6">
            <x-dk::card :title="$t('profil')">
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-gray-500">{{ $t('email') }}</dt><dd class="text-end break-all">{{ $c->email }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-gray-500">{{ $t('telepon') }}</dt><dd class="text-end" dir="ltr">{{ $c->telepon ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-gray-500">{{ $t('status_email') }}</dt><dd><x-dk::badge :variant="$c->email_verified_at ? 'success' : 'warning'">{{ $c->email_verified_at ? $t('terverifikasi') : $t('belum_verifikasi') }}</x-dk::badge></dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-gray-500">{{ $t('status') }}</dt><dd>
                        @if ($c->trashed())
                            <x-dk::badge variant="danger">{{ $t('terhapus') }}</x-dk::badge>
                        @else
                            <x-dk::badge :variant="$c->aktif ? 'success' : 'gray'" data-shop-pelanggan-status>{{ $c->aktif ? $t('aktif') : $t('nonaktif') }}</x-dk::badge>
                        @endif
                    </dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-gray-500">{{ $t('terdaftar') }}</dt><dd class="text-end">{{ $w($c->created_at) }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-gray-500">{{ $t('login_terakhir') }}</dt><dd class="text-end">{{ $w($c->login_terakhir_at) }}</dd></div>
                </dl>
                @can('shop.pelanggan.update')
                    @unless ($c->trashed())
                        <div class="mt-4" data-help="{{ $t('help.status') }}">
                            @if ($c->aktif)
                                <x-dk::button variant="outline" icon="user-x" class="w-full" wire:click="setAktif(false)" wire:confirm="{{ $t('nonaktifkan_confirm') }}" data-shop-nonaktifkan>{{ $t('nonaktifkan') }}</x-dk::button>
                            @else
                                <x-dk::button icon="user-check" class="w-full" wire:click="setAktif(true)" data-shop-aktifkan>{{ $t('aktifkan') }}</x-dk::button>
                            @endif
                        </div>
                    @endunless
                @endcan
            </x-dk::card>

            <x-dk::card :title="__('shop::shop.akun.menu.alamat')">
                @forelse ($alamat as $a)
                    <div @class(['text-sm', 'mt-3 border-t border-gray-100 pt-3 dark:border-gray-800' => ! $loop->first])>
                        <div class="font-medium">{{ $a->label ?: $a->penerima }} @if ($a->utama)<x-dk::badge variant="primary">{{ $t('utama') }}</x-dk::badge>@endif</div>
                        <div class="text-gray-500">{{ $a->penerima }} · <span dir="ltr">{{ $a->telepon }}</span></div>
                        <div class="text-gray-500">{{ $a->ringkas() }}</div>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">{{ $t('alamat_kosong') }}</p>
                @endforelse
            </x-dk::card>

            <x-dk::card :title="__('shop::shop.akun.menu.wishlist')" data-help="{{ $t('help.wishlist') }}">
                @forelse ($wishlist as $p)
                    <div class="flex items-center justify-between gap-2 py-1 text-sm" data-shop-pelanggan-wishlist="{{ $p->id }}">
                        @if ($p->trashed())
                            <span class="text-gray-500">{{ $p->nama() }}</span>
                        @else
                            <a href="{{ route('dk.shop.admin.produk.show', $p->id) }}" class="hover:underline">{{ $p->nama() }}</a>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-gray-500">{{ $t('wishlist_kosong') }}</p>
                @endforelse
            </x-dk::card>
        </div>
    </div>
</div>
