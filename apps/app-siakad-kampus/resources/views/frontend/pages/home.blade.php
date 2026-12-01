@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    <h1>{{ setting('general.identity.name') }}</h1>
    @if ($intro ?? null)<p>{{ $intro }}</p>@endif
@endsection
