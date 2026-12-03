@extends(theme_layout($layout ?? null, 'news-detail'))

@section('content')
    <article class="ed-article">
        <header class="ed-article-head ed-wrap">
            <a href="{{ $tautan['pengumuman'] }}" class="ed-back"><span class="ed-arrow" aria-hidden="true">←</span> {{ __('siakad::siakad.situs.back') }}</a>
            <p class="ed-eyebrow"><time datetime="{{ $item['tanggal_iso'] }}">{{ __('siakad::siakad.situs.published', ['date' => $item['tanggal']]) }}</time></p>
            <h1 class="ed-title">{{ $item['judul'] }}</h1>
            @if ($item['ringkas'] && $item['ringkas'] !== $item['isi'])<p class="ed-standfirst">{{ $item['ringkas'] }}</p>@endif
        </header>
        @if ($item['gambar'])
            <figure class="ed-figure ed-wrap"><img src="{{ $item['gambar'] }}" alt=""></figure>
        @endif
        <div class="ed-wrap">
            <div class="ed-measure">
                <div class="ed-plain @if (theme_option('drop_cap', true)) has-dropcap @endif">{{ $item['isi'] }}</div>
                @if ($item['lampiran'])
                    <p class="ed-attachment">
                        <a href="{{ $item['lampiran']['url'] }}" download>
                            <span class="ed-eyebrow">{{ __('siakad::siakad.situs.attachment') }}</span>
                            <span class="ed-attachment-name">{{ $item['lampiran']['nama'] }}</span>
                            <span class="ed-attachment-icon" aria-hidden="true">↓</span>
                        </a>
                    </p>
                @endif
            </div>
        </div>
    </article>
    @if (! empty($lainnya))
        <section class="ed-section ed-section-related">
            <div class="ed-wrap ed-narrow-wide">
                <header class="ed-section-head">
                    <h2 class="ed-section-title">{{ __('siakad::siakad.situs.other') }}</h2>
                    <a href="{{ $tautan['pengumuman'] }}" class="ed-textlink">{{ __('siakad::siakad.situs.all') }} <span class="ed-arrow" aria-hidden="true">→</span></a>
                </header>
                @foreach ($lainnya as $p)
                    @include('theme::partials.news-row', ['p' => $p])
                @endforeach
            </div>
        </section>
    @endif
@endsection
