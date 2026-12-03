@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    <h1>{{ setting('general.identity.name') }}</h1>
    @if ($intro ?? null)<p>{{ $intro }}</p>@endif
    @isset($tautan)
        <p><a href="{{ $tautan['masuk'] }}">{{ __('siakad::siakad.situs.login') }}</a> · <a href="{{ $tautan['pengumuman'] }}">{{ __('siakad::siakad.situs.announcements') }}</a></p>
    @endisset
    <h2>{{ __('siakad::siakad.situs.latest') }}</h2>
    @forelse ($pengumuman ?? [] as $p)
        <article><h3><a href="{{ $p['url'] }}">{{ $p['judul'] }}</a></h3><small>{{ $p['tanggal'] }}</small><p>{{ $p['ringkas'] }}</p></article>
    @empty
        <p>{{ __('siakad::siakad.situs.empty') }}</p>
    @endforelse
    @if (! empty($prodi))
        <h2>{{ __('siakad::siakad.situs.programs') }}</h2>
        <ul>@foreach ($prodi as $p)<li>{{ $p['label'] }}</li>@endforeach</ul>
    @endif
@endsection
