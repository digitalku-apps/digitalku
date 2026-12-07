{{-- Fallback home (theme contract: theme::pages.home). Vars: $intro, $tautan {masuk}. --}}
@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    <h1>{{ setting('general.identity.name', config('app.name')) }}</h1>
    @if ($intro ?? null)<p>{{ $intro }}</p>@endif
    <p><a href="{{ $tautan['masuk'] }}">{{ __('news::news.situs.masuk_redaksi') }}</a></p>
@endsection
