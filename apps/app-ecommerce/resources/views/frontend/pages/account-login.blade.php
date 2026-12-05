{{-- Fallback customer sign-in (theme contract: theme::pages.account-login). Vars: $aksi, $tautan {beranda, masuk, daftar|null, lupa}. --}}
@extends(theme_layout($layout ?? null, 'account'))

@section('content')
    <h1>{{ __('shop::shop.akun.masuk') }}</h1>
    @include('frontend.partials.account-status')

    <form method="post" action="{{ $aksi }}" data-akun-masuk>
        @csrf
        <p><label>{{ __('shop::shop.akun.field.email') }}<br><input type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" autofocus></label></p>
        <p><label>{{ __('shop::shop.akun.field.password') }}<br><input type="password" name="password" required autocomplete="current-password"></label></p>
        <p><label><input type="checkbox" name="ingat" value="1"> {{ __('shop::shop.akun.field.ingat') }}</label></p>
        <p><button type="submit">{{ __('shop::shop.akun.masuk') }}</button></p>
    </form>

    <p><a href="{{ $tautan['lupa'] }}">{{ __('shop::shop.akun.lupa') }}</a></p>
    @if ($tautan['daftar'])
        <p>{{ __('shop::shop.akun.belum_punya') }} <a href="{{ $tautan['daftar'] }}">{{ __('shop::shop.akun.daftar') }}</a></p>
    @endif
@endsection
