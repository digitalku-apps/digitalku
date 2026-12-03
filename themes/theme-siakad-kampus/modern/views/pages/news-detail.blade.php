@extends(theme_layout($layout ?? null, 'news-detail'))

@section('content')
    <section class="modern-page-head">
        <div class="modern-wrap modern-narrow">
            <a href="{{ $tautan['pengumuman'] }}" class="modern-back">← {{ __('siakad::siakad.situs.back') }}</a>
            <h1>{{ $item['judul'] }}</h1>
            <time datetime="{{ $item['tanggal_iso'] }}">{{ __('siakad::siakad.situs.published', ['date' => $item['tanggal']]) }}</time>
        </div>
    </section>
    <article class="modern-wrap modern-narrow modern-section modern-article">{{ $item['isi'] }}</article>
    @if (! empty($lainnya))
        <section class="modern-wrap modern-section">
            <div class="modern-section-head"><h2>{{ __('siakad::siakad.situs.other') }}</h2></div>
            <div class="modern-cards">
                @foreach ($lainnya as $p)
                    @include('theme::partials.news-card', ['p' => $p])
                @endforeach
            </div>
        </section>
    @endif
@endsection
