{{-- Fallback customer sign-up (theme contract: theme::pages.account-register). Vars: $aksi, $tautan. Keep the hidden "situs_web" field (spam trap). --}}
@extends(theme_layout($layout ?? null, 'account'))

@php($f = fn (string $k) => __('shop::shop.akun.field.'.$k))

@section('content')
    <h1>{{ __('shop::shop.akun.daftar') }}</h1>
    @include('frontend.partials.account-status')

    <form method="post" action="{{ $aksi }}" data-akun-daftar>
        @csrf
        <div style="position: absolute; inset-inline-start: -10000px" aria-hidden="true">
            <label>Website <input type="text" name="situs_web" tabindex="-1" autocomplete="off"></label>
        </div>
        <p><label>{{ $f('nama') }} *<br><input name="nama" value="{{ old('nama') }}" required maxlength="150" autocomplete="name"></label></p>
        <p><label>{{ $f('email') }} *<br><input type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email"></label></p>
        <p><label>{{ $f('telepon') }}<br><input type="tel" name="telepon" value="{{ old('telepon') }}" maxlength="30" autocomplete="tel"></label></p>
        <p><label>{{ $f('password') }} *<br><input type="password" name="password" required minlength="8" autocomplete="new-password"></label></p>
        <p><label>{{ $f('password_confirmation') }} *<br><input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></label></p>
        <p><label><input type="checkbox" name="setuju" value="1" required @checked(old('setuju'))> {{ $f('setuju') }}</label></p>
        <p><button type="submit">{{ __('shop::shop.akun.daftar') }}</button></p>
    </form>

    <p>{{ __('shop::shop.akun.sudah_punya') }} <a href="{{ $tautan['masuk'] }}">{{ __('shop::shop.akun.masuk') }}</a></p>
@endsection
