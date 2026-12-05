{{-- Fallback order page (theme contract: theme::pages.order).
     Vars: $pesanan {nomor, status, metode (transfer|cod|online), status_label, tanggal, nama, email, telepon, alamat|null, pengiriman, resi, metode_bayar,
     subtotal, ongkir, diskon|null, pajak|null, pajak_label|null, kupon|null, total, batas_bayar|null, catatan}, $item (list), $riwayat (list), $bukti (list),
     $rekening (list), $lacak ({status, riwayat: list of {waktu, keterangan}}|null), $online ({status, status_label}|null: latest online payment),
     $unduhan (digital items once paid: list of {nama, varian, nomor, pesanan_url, url|null, status (tersedia|habis|kedaluwarsa|dicabut), status_label, sisa|null, jumlah, kedaluwarsa|null}),
     $aksi {bukti|null (POST multipart), bayar|null (POST, goes to the payment gateway), batal|null (POST), invoice, akun|null}. Error bag for receipts: bukti. --}}
@extends(theme_layout($layout ?? null, 'order'))

@section('content')
    <h1>{{ __('shop::shop.pesanan.title_nomor', ['nomor' => $pesanan['nomor']]) }}</h1>
    @include('frontend.partials.account-status')
    <p data-status="{{ $pesanan['status'] }}"><strong>{{ $pesanan['status_label'] }}</strong> · {{ $pesanan['tanggal'] }}</p>
    <p>{{ __('shop::shop.pesanan.simpan_tautan') }}</p>

    @if ($pesanan['batas_bayar'])
        <section data-bayar>
            <h2>{{ __('shop::shop.pesanan.cara_bayar') }}</h2>
            <p>{{ __(($pesanan['metode'] ?? null) === 'online' ? 'shop::shop.pesanan.bayar_sebelum_online' : 'shop::shop.pesanan.bayar_sebelum', ['total' => $pesanan['total'], 'batas' => $pesanan['batas_bayar']]) }}</p>
            @if ($rekening)<ul data-rekening>@foreach ($rekening as $r)<li>{{ $r }}</li>@endforeach</ul>@endif
            @if ($online ?? null)<p data-online="{{ $online['status'] }}">{{ __('shop::shop.pesanan.online_status') }}: {{ $online['status_label'] }}</p>@endif
            @if ($aksi['bayar'] ?? null)
                <form method="post" action="{{ $aksi['bayar'] }}">@csrf <button type="submit" data-bayar-online>{{ __('shop::shop.pesanan.bayar_online') }}</button></form>
            @endif
        </section>
    @endif

    @if ($bukti)
        <section><h2>{{ __('shop::shop.pesanan.bukti') }}</h2>
            <ul>@foreach ($bukti as $b)<li data-bukti="{{ $b['status'] }}">{{ $b['tanggal'] }} · {{ $b['jumlah'] }} · {{ $b['status_label'] }}@if ($b['catatan']) — {{ $b['catatan'] }}@endif</li>@endforeach</ul>
        </section>
    @endif

    @if ($aksi['bukti'])
        <section>
            <h2>{{ __('shop::shop.pesanan.unggah_bukti') }}</h2>
            @include('frontend.partials.account-status', ['bag' => 'bukti'])
            <form method="post" action="{{ $aksi['bukti'] }}" enctype="multipart/form-data" data-form-bukti>
                @csrf
                <p><label>{{ __('shop::shop.pesanan.field.nama_pengirim') }} *<br><input name="nama_pengirim" value="{{ old('nama_pengirim') }}" required maxlength="150"></label></p>
                <p><label>{{ __('shop::shop.pesanan.field.bank_tujuan') }}<br><input name="bank_tujuan" value="{{ old('bank_tujuan') }}" maxlength="150"></label></p>
                <p><label>{{ __('shop::shop.pesanan.field.jumlah') }} *<br><input type="number" name="jumlah" value="{{ old('jumlah') }}" required min="1"></label></p>
                <p><label>{{ __('shop::shop.pesanan.field.tanggal') }} *<br><input type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" required></label></p>
                <p><label>{{ __('shop::shop.pesanan.field.berkas') }} *<br><input type="file" name="berkas" accept="image/jpeg,image/png,application/pdf" required></label></p>
                <p><button type="submit">{{ __('shop::shop.pesanan.kirim_bukti') }}</button></p>
            </form>
        </section>
    @endif

    @if ($unduhan)
        <section data-unduhan>
            <h2>{{ __('shop::shop.unduhan.title') }}</h2>
            @include('frontend.partials.download-list', ['daftar' => $unduhan, 'nomor' => false])
        </section>
    @endif

    <section>
        <h2>{{ __('shop::shop.pesanan.rincian') }}</h2>
        <table>
            <tbody>
                @foreach ($item as $i)
                    <tr><td>{{ $i['nama'] }}@if ($i['varian']) — {{ $i['varian'] }}@endif</td><td>{{ $i['harga'] }} × {{ $i['qty'] }}</td><td>{{ $i['subtotal'] }}</td></tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr><th colspan="2">{{ __('shop::shop.keranjang.subtotal') }}</th><td>{{ $pesanan['subtotal'] }}</td></tr>
                <tr><th colspan="2">{{ __('shop::shop.pesanan.ongkir') }}</th><td>{{ $pesanan['ongkir'] }}</td></tr>
                @if ($pesanan['diskon'])<tr><th colspan="2">{{ __('shop::shop.pesanan.diskon') }}@if ($pesanan['kupon'] ?? null) ({{ $pesanan['kupon'] }})@endif</th><td>−{{ $pesanan['diskon'] }}</td></tr>@endif
                @if ($pesanan['pajak'])<tr><th colspan="2">{{ $pesanan['pajak_label'] ?? __('shop::shop.pesanan.pajak') }}</th><td>{{ $pesanan['pajak'] }}</td></tr>@endif
                <tr><th colspan="2">{{ __('shop::shop.checkout.total') }}</th><td data-total><strong>{{ $pesanan['total'] }}</strong></td></tr>
            </tfoot>
        </table>
        <p>{{ __('shop::shop.checkout.pembayaran') }}: {{ $pesanan['metode_bayar'] }}</p>
        @if ($pesanan['pengiriman'])<p>{{ __('shop::shop.checkout.pengiriman') }}: {{ $pesanan['pengiriman'] }}@if ($pesanan['resi']) · {{ __('shop::shop.pesanan.resi') }}: <strong>{{ $pesanan['resi'] }}</strong>@endif</p>@endif
        @if ($pesanan['alamat'])
            <p>{{ $pesanan['alamat']['penerima'] ?? '' }} · {{ $pesanan['alamat']['telepon'] ?? '' }}<br>
                {{ implode(', ', array_filter([$pesanan['alamat']['alamat'] ?? null, $pesanan['alamat']['kecamatan'] ?? null, $pesanan['alamat']['kota'] ?? null, $pesanan['alamat']['provinsi'] ?? null, $pesanan['alamat']['kode_pos'] ?? null])) }}</p>
        @endif
        <p><a href="{{ $aksi['invoice'] }}">{{ __('shop::shop.pesanan.unduh_invoice') }}</a></p>
    </section>

    @if ($lacak)
        <section data-lacak><h2>{{ __('shop::shop.pesanan.lacak') }}: {{ $lacak['status'] }}</h2>
            <ol>@foreach ($lacak['riwayat'] as $r)<li>{{ $r['waktu'] }} — {{ $r['keterangan'] }}</li>@endforeach</ol>
        </section>
    @endif

    <section><h2>{{ __('shop::shop.pesanan.riwayat') }}</h2>
        <ol>@foreach ($riwayat as $r)<li>{{ $r['waktu'] }} — {{ $r['status'] }}@if ($r['catatan']) ({{ $r['catatan'] }})@endif</li>@endforeach</ol>
    </section>

    @if ($aksi['batal'])
        <form method="post" action="{{ $aksi['batal'] }}" onsubmit="return confirm(@js(__('shop::shop.pesanan.batal_confirm')))">
            @csrf <button type="submit" data-batal>{{ __('shop::shop.pesanan.batalkan') }}</button>
        </form>
    @endif
    @if ($aksi['akun'])<p><a href="{{ $aksi['akun'] }}">{{ __('shop::shop.akun.menu.pesanan') }}</a></p>@endif
@endsection
