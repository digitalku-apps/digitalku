@extends(theme_layout($layout ?? null, 'news-detail'))

@section('content')
    <p><a href="{{ $tautan['pengumuman'] }}">{{ __('siakad::siakad.situs.back') }}</a></p>
    <h1>{{ $item['judul'] }}</h1>
    <small>{{ __('siakad::siakad.situs.published', ['date' => $item['tanggal']]) }}</small>
    @if ($item['gambar'])<p><img src="{{ $item['gambar'] }}" alt="" style="max-inline-size: 100%"></p>@endif
    <div style="white-space: pre-line">{{ $item['isi'] }}</div>
    @if ($item['lampiran'])<p><a href="{{ $item['lampiran']['url'] }}">{{ __('siakad::siakad.situs.attachment') }}: {{ $item['lampiran']['nama'] }}</a></p>@endif
@endsection
