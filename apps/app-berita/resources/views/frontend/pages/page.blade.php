{{-- Fallback static page (theme contract: theme::pages.page). Vars: $halaman {judul, isi, diperbarui}, $redaksi (list of author profiles). --}}
@extends(theme_layout($layout ?? null, 'page'))

@section('content')
    <h1>{{ $halaman['judul'] }}</h1>
    <div data-halaman-isi>{{ $halaman['isi'] }}</div>
    @if ($redaksi)
        <ul data-redaksi>@foreach ($redaksi as $p)<li><a href="{{ $p['url'] }}">{{ $p['nama'] }}</a>@if ($p['jabatan']) — {{ $p['jabatan'] }}@endif</li>@endforeach</ul>
    @endif
@endsection
