{{-- Address form. $url, $method (POST|PUT), $nilai (current values, [] for new). --}}
@php($f = fn (string $k) => __('shop::shop.akun.alamat.'.$k))
@php($v = fn (string $k) => $nilai === [] ? old($k) : ($nilai[$k] ?? ''))
<form method="post" action="{{ $url }}" data-akun-alamat-form>
    @csrf
    @if ($method !== 'POST') @method($method) @endif
    <p><label>{{ $f('label') }}<br><input name="label" value="{{ $v('label') }}" maxlength="50" placeholder="{{ $f('label_hint') }}"></label></p>
    <p><label>{{ $f('penerima') }} *<br><input name="penerima" value="{{ $v('penerima') }}" required maxlength="150" autocomplete="name"></label></p>
    <p><label>{{ $f('telepon') }} *<br><input type="tel" name="telepon" value="{{ $v('telepon') }}" required maxlength="30" autocomplete="tel"></label></p>
    <p><label>{{ $f('alamat') }} *<br><textarea name="alamat" rows="2" required maxlength="500" autocomplete="street-address">{{ $v('alamat') }}</textarea></label></p>
    <p><label>{{ $f('provinsi') }} *<br><input name="provinsi" value="{{ $v('provinsi') }}" required maxlength="100" autocomplete="address-level1"></label></p>
    <p><label>{{ $f('kota') }} *<br><input name="kota" value="{{ $v('kota') }}" required maxlength="100" autocomplete="address-level2"></label></p>
    <p><label>{{ $f('kecamatan') }}<br><input name="kecamatan" value="{{ $v('kecamatan') }}" maxlength="100" autocomplete="address-level3"></label></p>
    <p><label>{{ $f('kode_pos') }}<br><input name="kode_pos" value="{{ $v('kode_pos') }}" maxlength="10" autocomplete="postal-code" inputmode="numeric"></label></p>
    <p><label><input type="checkbox" name="utama" value="1" @checked($nilai['utama'] ?? false)> {{ $f('utama') }}</label></p>
    <p><button type="submit">{{ __('shop::shop.akun.simpan') }}</button></p>
</form>
