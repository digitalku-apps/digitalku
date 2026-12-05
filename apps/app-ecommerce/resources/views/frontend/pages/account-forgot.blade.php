{{-- Fallback forgot password (theme contract: theme::pages.account-forgot). Vars: $aksi, $tautan. --}}
@extends(theme_layout($layout ?? null, 'account'))

@section('content')
    <h1>{{ __('shop::shop.akun.lupa') }}</h1>
    <p>{{ __('shop::shop.akun.lupa_intro') }}</p>
    @include('frontend.partials.account-status')

    <form method="post" action="{{ $aksi }}" data-akun-lupa>
        @csrf
        <p><label>{{ __('shop::shop.akun.field.email') }}<br><input type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email"></label></p>
        <p><button type="submit">{{ __('shop::shop.akun.kirim_tautan') }}</button></p>
    </form>
    <p><a href="{{ $tautan['masuk'] }}">{{ __('shop::shop.akun.kembali_masuk') }}</a></p>
@endsection
