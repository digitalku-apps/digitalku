@extends(theme_layout($layout ?? null, 'news-detail'))

@section('content')
    <article class="minimal-section minimal-article">
        <a href="{{ $tautan['pengumuman'] }}" class="minimal-link">← {{ __('siakad::siakad.situs.back') }}</a>
        <h1>{{ $item['judul'] }}</h1>
        <time datetime="{{ $item['tanggal_iso'] }}">{{ __('siakad::siakad.situs.published', ['date' => $item['tanggal']]) }}</time>
        <div class="minimal-body">{{ $item['isi'] }}</div>
    </article>
    @if (! empty($lainnya))
        <section class="minimal-section">
            <h2>{{ __('siakad::siakad.situs.other') }}</h2>
            @foreach ($lainnya as $p)
                @include('theme::partials.news-row', ['p' => $p])
            @endforeach
        </section>
    @endif
@endsection
