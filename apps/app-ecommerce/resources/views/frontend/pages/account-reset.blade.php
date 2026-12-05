{{-- Fallback new password (theme contract: theme::pages.account-reset). Vars: $aksi, $token, $email, $tautan. --}}
@extends(theme_layout($layout ?? null, 'account'))

@section('content')
    <h1>{{ __('shop::shop.akun.reset') }}</h1>
    @include('frontend.partials.account-status')

    <form method="post" action="{{ $aksi }}" data-akun-reset>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <p><label>{{ __('shop::shop.akun.field.email') }}<br><input type="email" name="email" value="{{ old('email', $email) }}" required maxlength="255" autocomplete="email"></label></p>
        <p><label>{{ __('shop::shop.akun.field.password_baru') }}<br><input type="password" name="password" required minlength="8" autocomplete="new-password"></label></p>
        <p><label>{{ __('shop::shop.akun.field.password_confirmation') }}<br><input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></label></p>
        <p><button type="submit">{{ __('shop::shop.akun.simpan_password') }}</button></p>
    </form>
@endsection
