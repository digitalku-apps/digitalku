@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    <h1>{{ setting('general.identity.name') }}</h1>
    @if ($intro ?? null)<p>{{ $intro }}</p>@endif
    @isset($tautan)
        <p><a href="{{ $tautan['masuk'] }}">{{ __('shop::shop.situs.login') }}</a></p>
    @endisset
@endsection
