@extends(theme_layout($layout ?? null, 'news-detail'))

@section('content')
    @include('theme::partials.page-head', [
        'narrow' => true,
        'back' => ['url' => $tautan['pengumuman'], 'label' => __('siakad::siakad.situs.back')],
        'heading' => $item['judul'],
        'meta' => __('siakad::siakad.situs.published', ['date' => $item['tanggal']]),
    ])

    <div class="ad-wrap ad-narrow ad-article-wrap">
        <article class="ad-article-card">
            @if ($item['gambar'])
                <figure class="ad-cover"><img src="{{ $item['gambar'] }}" alt="{{ $item['judul'] }}"></figure>
            @endif
            <div class="ad-article-body">
                <time class="ad-chip" datetime="{{ $item['tanggal_iso'] }}">{{ $item['tanggal'] }}</time>
                <div class="ad-plain">{{ $item['isi'] }}</div>

                @if ($item['lampiran'])
                    <a href="{{ $item['lampiran']['url'] }}" class="ad-attachment" download>
                        <span class="ad-attachment-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="24" height="24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6Zm0 2.5L17.5 8H14V4.5ZM12 18l-4-4h2.5v-4h3v4H16l-4 4Z" fill="currentColor"/></svg>
                        </span>
                        <span class="ad-attachment-text">
                            <strong>{{ __('siakad::siakad.situs.attachment') }}</strong>
                            <span><bdi>{{ $item['lampiran']['nama'] }}</bdi></span>
                        </span>
                        <span class="ad-attachment-go" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="20" height="20"><path d="M12 4v12m0 0-5-5m5 5 5-5M5 20h14" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </span>
                    </a>
                @endif
            </div>
        </article>
    </div>

    @if (! empty($lainnya))
        <section class="ad-wrap ad-section">
            <div class="ad-section-head">
                <h2>{{ __('siakad::siakad.situs.other') }}</h2>
                <a href="{{ $tautan['pengumuman'] }}" class="ad-btn ad-btn-soft">{{ __('siakad::siakad.situs.all') }} <span class="ad-arrow" aria-hidden="true">→</span></a>
            </div>
            <div class="ad-cards">
                @foreach ($lainnya as $p)
                    @include('theme::partials.news-card', ['p' => $p])
                @endforeach
            </div>
        </section>
    @endif
@endsection
