{{-- Fallback account overview (theme contract: theme::pages.account).
     Vars: $menuAkun, $pelanggan {nama, email, telepon, sejak}, $alamatUtama (array|null, see account-addresses),
     $aksi {profil, password, hapus, keluar, alamat}. Error bags: profil, password, hapus. --}}
@extends(theme_layout($layout ?? null, 'account'))

@php($f = fn (string $k) => __('shop::shop.akun.field.'.$k))

@section('content')
    <h1>{{ __('shop::shop.akun.halo', ['nama' => $pelanggan['nama']]) }}</h1>
    @include('frontend.partials.account-menu')
    @include('frontend.partials.account-status')

    <section data-akun-alamat-utama>
        <h2>{{ __('shop::shop.akun.alamat_utama') }}</h2>
        @if ($alamatUtama)
            <p><strong>{{ $alamatUtama['penerima'] }}</strong> · {{ $alamatUtama['telepon'] }}<br>{{ $alamatUtama['ringkas'] }}</p>
        @else
            <p>{{ __('shop::shop.akun.alamat_kosong') }}</p>
        @endif
        <p><a href="{{ $aksi['alamat'] }}">{{ __('shop::shop.akun.kelola_alamat') }}</a></p>
    </section>

    <section>
        <h2>{{ __('shop::shop.akun.profil') }}</h2>
        @include('frontend.partials.account-status', ['bag' => 'profil'])
        <form method="post" action="{{ $aksi['profil'] }}" data-akun-profil>
            @csrf @method('PUT')
            <p><label>{{ $f('nama') }}<br><input name="nama" value="{{ old('nama', $pelanggan['nama']) }}" required maxlength="150" autocomplete="name"></label></p>
            <p><label>{{ $f('email') }}<br><input type="email" name="email" value="{{ old('email', $pelanggan['email']) }}" required maxlength="255" autocomplete="email"></label>
                <br><small>{{ __('shop::shop.akun.email_ubah_hint') }}</small></p>
            <p><label>{{ $f('telepon') }}<br><input type="tel" name="telepon" value="{{ old('telepon', $pelanggan['telepon']) }}" maxlength="30" autocomplete="tel"></label></p>
            <p><button type="submit">{{ __('shop::shop.akun.simpan') }}</button></p>
        </form>
    </section>

    <section>
        <h2>{{ __('shop::shop.akun.ganti_password') }}</h2>
        @include('frontend.partials.account-status', ['bag' => 'password'])
        <form method="post" action="{{ $aksi['password'] }}" data-akun-password>
            @csrf @method('PUT')
            <p><label>{{ $f('password_lama') }}<br><input type="password" name="password_lama" required autocomplete="current-password"></label></p>
            <p><label>{{ $f('password_baru') }}<br><input type="password" name="password" required minlength="8" autocomplete="new-password"></label></p>
            <p><label>{{ $f('password_confirmation') }}<br><input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></label></p>
            <p><button type="submit">{{ __('shop::shop.akun.simpan_password') }}</button></p>
        </form>
    </section>

    <section>
        <form method="post" action="{{ $aksi['keluar'] }}">
            @csrf
            <button type="submit" data-akun-keluar>{{ __('shop::shop.akun.keluar') }}</button>
        </form>
    </section>

    <section data-akun-hapus>
        <h2>{{ __('shop::shop.akun.hapus') }}</h2>
        <p>{{ __('shop::shop.akun.hapus_intro') }}</p>
        @include('frontend.partials.account-status', ['bag' => 'hapus'])
        <form method="post" action="{{ $aksi['hapus'] }}" onsubmit="return confirm(@js(__('shop::shop.akun.hapus_confirm')))">
            @csrf @method('DELETE')
            <p><label>{{ $f('password') }}<br><input type="password" name="password_hapus" required autocomplete="current-password"></label></p>
            <p><button type="submit">{{ __('shop::shop.akun.hapus') }}</button></p>
        </form>
    </section>
@endsection
