{{-- Fallback "check your email" (theme contract: theme::pages.account-verify). Vars: $email, $aksi (resend), $keluar, $tautan. --}}
@extends(theme_layout($layout ?? null, 'account'))

@section('content')
    <h1>{{ __('shop::shop.akun.verifikasi') }}</h1>
    @include('frontend.partials.account-status')
    <p data-akun-verifikasi>{{ __('shop::shop.akun.verifikasi_intro', ['email' => $email]) }}</p>

    <form method="post" action="{{ $aksi }}">
        @csrf
        <button type="submit">{{ __('shop::shop.akun.kirim_ulang') }}</button>
    </form>
    <form method="post" action="{{ $keluar }}">
        @csrf
        <button type="submit">{{ __('shop::shop.akun.keluar') }}</button>
    </form>
@endsection
