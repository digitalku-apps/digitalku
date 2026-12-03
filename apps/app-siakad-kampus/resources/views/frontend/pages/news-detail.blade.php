@extends(theme_layout($layout ?? null, 'news-detail'))

@section('content')
    <p><a href="{{ $tautan['pengumuman'] }}">{{ __('siakad::siakad.situs.back') }}</a></p>
    <h1>{{ $item['judul'] }}</h1>
    <small>{{ __('siakad::siakad.situs.published', ['date' => $item['tanggal']]) }}</small>
    <div style="white-space: pre-line">{{ $item['isi'] }}</div>
@endsection
