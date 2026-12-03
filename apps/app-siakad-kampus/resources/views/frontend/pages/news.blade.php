@extends(theme_layout($layout ?? null, 'news'))

@section('content')
    <h1>{{ __('siakad::siakad.situs.announcements') }}</h1>
    @forelse ($items as $p)
        <article><h3><a href="{{ $p['url'] }}">{{ $p['judul'] }}</a></h3><small>{{ $p['tanggal'] }}</small><p>{{ $p['ringkas'] }}</p></article>
    @empty
        <p>{{ __('siakad::siakad.situs.empty') }}</p>
    @endforelse
    <p>
        @if ($halaman['sebelum'])<a href="{{ $halaman['sebelum'] }}" rel="prev">{{ __('siakad::siakad.situs.prev') }}</a>@endif
        @if ($halaman['berikut'])<a href="{{ $halaman['berikut'] }}" rel="next">{{ __('siakad::siakad.situs.next') }}</a>@endif
    </p>
@endsection
