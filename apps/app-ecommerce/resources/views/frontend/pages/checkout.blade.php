{{-- Fallback checkout (theme contract: theme::pages.checkout).
     Vars: $baris (see cart), $subtotal, $perluKirim, $pengiriman: list of {kode, label, biaya, biaya_label, perlu_alamat, total_label},
     $perluHitung (address needed before rates), $alamatDraft (address used for the rates|null), $metode (code => label), $rekening (list), $alamatTersimpan (see account-addresses), $pelanggan {nama, email, telepon}|null, $aksi, $keranjang,
     $ringkasan {subtotal, ongkir, diskon|null, pajak|null, pajak_label|null, total} for the selected shipping option, $kupon {kode, label, deskripsi|null}|null, $kuponError|null.
     Fields: nama, email (guests), telepon, pengiriman, alamat_id or alamat[penerima|telepon|alamat|provinsi|kota|kecamatan|kode_pos], simpan_alamat, kupon, metode_bayar, catatan. A submit with hitung=1 stores the address and reloads the page with rates;
     pakai_kupon=1 applies the coupon in "kupon", hapus_kupon=1 removes it (both reload the page). Error key for coupons: kupon. --}}
@extends(theme_layout($layout ?? null, 'checkout'))

@php($f = fn (string $k) => __('shop::shop.akun.alamat.'.$k))

@section('content')
    <h1>{{ __('shop::shop.checkout.title') }}</h1>
    @if (session('status'))<p role="status">{{ session('status') }}</p>@endif
    @if ($errors->any())<div role="alert" data-checkout-errors><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

    <form method="post" action="{{ $aksi }}" data-checkout-form>
        @csrf
        <fieldset>
            <legend>{{ __('shop::shop.checkout.kontak') }}</legend>
            <p><label>{{ __('shop::shop.akun.field.nama') }} *<br><input name="nama" value="{{ old('nama', $pelanggan['nama'] ?? '') }}" required maxlength="150" autocomplete="name"></label></p>
            @if ($pelanggan)
                <p>{{ __('shop::shop.akun.field.email') }}: {{ $pelanggan['email'] }}</p>
            @else
                <p><label>{{ __('shop::shop.akun.field.email') }} *<br><input type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email"></label></p>
            @endif
            <p><label>{{ __('shop::shop.akun.field.telepon') }} *<br><input type="tel" name="telepon" value="{{ old('telepon', $pelanggan['telepon'] ?? '') }}" required maxlength="30" autocomplete="tel"></label></p>
        </fieldset>

        @if ($perluKirim)
            <fieldset data-checkout-alamat>
                <legend>{{ __('shop::shop.checkout.alamat') }}</legend>
                @foreach ($alamatTersimpan as $a)
                    <p><label><input type="radio" name="alamat_id" value="{{ $a['id'] }}" @checked((int) old('alamat_id', $a['utama'] ? $a['id'] : 0) === $a['id'])>
                        <strong>{{ $a['label'] ?: $a['penerima'] }}</strong> — {{ $a['ringkas'] }}</label></p>
                @endforeach
                @if ($alamatTersimpan !== [])
                    <p><label><input type="radio" name="alamat_id" value="" @checked(old('alamat_id') === '')> {{ __('shop::shop.checkout.alamat_baru') }}</label></p>
                @endif
                @foreach (['penerima' => 'name', 'telepon' => 'tel', 'provinsi' => 'address-level1', 'kota' => 'address-level2', 'kecamatan' => 'address-level3', 'kode_pos' => 'postal-code'] as $k => $ac)
                    <p><label>{{ $f($k) }}<br><input name="alamat[{{ $k }}]" value="{{ old('alamat.'.$k, $alamatDraft[$k] ?? '') }}" autocomplete="{{ $ac }}" maxlength="150"></label></p>
                    @if ($k === 'telepon')
                        <p><label>{{ $f('alamat') }}<br><textarea name="alamat[alamat]" rows="2" maxlength="500" autocomplete="street-address">{{ old('alamat.alamat', $alamatDraft['alamat'] ?? '') }}</textarea></label></p>
                    @endif
                @endforeach
                @if ($pelanggan)<p><label><input type="checkbox" name="simpan_alamat" value="1"> {{ __('shop::shop.checkout.simpan_alamat') }}</label></p>@endif
                <p><button type="submit" name="hitung" value="1" formnovalidate data-hitung-ongkir>{{ __('shop::shop.checkout.hitung_ongkir') }}</button></p>
            </fieldset>
            <fieldset>
                <legend>{{ __('shop::shop.checkout.pengiriman') }}</legend>
                @forelse ($pengiriman as $i => $o)
                    <p><label><input type="radio" name="pengiriman" value="{{ $o['kode'] }}" required @checked(old('pengiriman', $i === 0 ? $o['kode'] : null) === $o['kode'])>
                        {{ $o['label'] }} — {{ $o['biaya_label'] }} ({{ __('shop::shop.checkout.total') }}: {{ $o['total_label'] }})</label></p>
                @empty
                    @unless ($perluHitung)<p role="alert">{{ __('shop::shop.checkout.err.pengiriman') }}</p>@endunless
                @endforelse
                @if ($perluHitung)<p data-perlu-hitung>{{ __('shop::shop.checkout.isi_alamat_dulu') }}</p>@endif
            </fieldset>

        @endif

        <fieldset data-checkout-kupon>
            <legend>{{ __('shop::shop.kupon.kupon') }}</legend>
            @if ($kuponError)<p role="alert">{{ $kuponError }}</p>@endif
            @if ($kupon)
                <p data-kupon-aktif="{{ $kupon['kode'] }}"><strong>{{ $kupon['kode'] }}</strong> — {{ $kupon['label'] }}@if ($kupon['deskripsi']) · {{ $kupon['deskripsi'] }}@endif
                    <button type="submit" name="hapus_kupon" value="1" formnovalidate data-hapus-kupon>{{ __('shop::shop.kupon.hapus') }}</button></p>
            @else
                <p><label>{{ __('shop::shop.kupon.kode') }}<br><input name="kupon" value="{{ old('kupon') }}" maxlength="40" autocomplete="off"></label>
                    <button type="submit" name="pakai_kupon" value="1" formnovalidate data-pakai-kupon>{{ __('shop::shop.kupon.pakai') }}</button></p>
            @endif
        </fieldset>

        <fieldset>
            <legend>{{ __('shop::shop.checkout.pembayaran') }}</legend>
            @forelse ($metode as $kode => $label)
                <p><label><input type="radio" name="metode_bayar" value="{{ $kode }}" required @checked(old('metode_bayar', array_key_first($metode)) === $kode)> {{ $label }}</label></p>
            @empty
                <p role="alert">{{ __('shop::shop.checkout.err.metode') }}</p>
            @endforelse
        </fieldset>

        <p><label>{{ __('shop::shop.checkout.catatan') }}<br><textarea name="catatan" rows="2" maxlength="500">{{ old('catatan') }}</textarea></label></p>

        <h2>{{ __('shop::shop.checkout.ringkasan') }}</h2>
        <ul>@foreach ($baris as $b)<li>{{ $b['nama'] }}@if ($b['varian']) — {{ $b['varian'] }}@endif × {{ $b['qty'] }} = {{ $b['subtotal'] }}</li>@endforeach</ul>
        <table data-ringkasan>
            <tr><th>{{ __('shop::shop.keranjang.subtotal') }}</th><td>{{ $ringkasan['subtotal'] }}</td></tr>
            @if ($perluKirim && $pengiriman !== [])<tr><th>{{ __('shop::shop.pesanan.ongkir') }}</th><td>{{ $ringkasan['ongkir'] }}</td></tr>@endif
            @if ($ringkasan['diskon'])<tr><th>{{ __('shop::shop.pesanan.diskon') }}</th><td data-diskon>−{{ $ringkasan['diskon'] }}</td></tr>@endif
            @if ($ringkasan['pajak'])<tr><th>{{ $ringkasan['pajak_label'] }}</th><td data-pajak>{{ $ringkasan['pajak'] }}</td></tr>@endif
            <tr><th>{{ __('shop::shop.checkout.total') }}</th><td data-total><strong>{{ $ringkasan['total'] }}</strong></td></tr>
        </table>
        <p><button type="submit" data-buat-pesanan>{{ __('shop::shop.checkout.buat_pesanan') }}</button> <a href="{{ $keranjang }}">{{ __('shop::shop.checkout.kembali') }}</a></p>
    </form>
@endsection
