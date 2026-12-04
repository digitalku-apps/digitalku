@extends(theme_layout($layout ?? null, 'news-detail'))

@section('content')
    @include('theme::partials.page-head', [
        'heading' => $item['judul'],
        'crumbs' => [[__('siakad::siakad.situs.announcements'), $tautan['pengumuman']]],
    ])
    <div class="cl-container cl-section cl-with-sidebar">
        <article class="cl-content cl-article">
            <p class="cl-article-meta">
                <svg class="cl-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 2v2H5a2 2 0 0 0-2 2v14c0 1.1.9 2 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-2V2h-2v2H9V2zm-2 8h14v10H5z"/></svg>
                <time datetime="{{ $item['tanggal_iso'] }}">{{ __('siakad::siakad.situs.published', ['date' => $item['tanggal']]) }}</time>
            </p>
            @if ($item['gambar'])
                <figure class="cl-figure-img"><img src="{{ $item['gambar'] }}" alt=""></figure>
            @endif
            <div class="cl-article-body">{{ $item['isi'] }}</div>
            @if ($item['lampiran'])
                <div class="cl-attachment">
                    <svg class="cl-attachment-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16c0 1.1.9 2 2 2h12a2 2 0 0 0 2-2V8zm4 18H6V4h7v5h5zM8 13h8v2H8zm0 4h8v2H8z"/></svg>
                    <span class="cl-attachment-name">{{ $item['lampiran']['nama'] }}</span>
                    <a href="{{ $item['lampiran']['url'] }}" class="cl-btn cl-btn-navy">
                        <svg class="cl-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M11 3h2v10l3.5-3.5 1.4 1.4L12 16.8l-5.9-5.9 1.4-1.4L11 13zM4 19h16v2H4z"/></svg>
                        {{ __('siakad::siakad.situs.attachment') }}
                    </a>
                </div>
            @endif
            <p class="cl-back"><a href="{{ $tautan['pengumuman'] }}"><span class="cl-arrow" aria-hidden="true">←</span> {{ __('siakad::siakad.situs.back') }}</a></p>
        </article>
        @include('theme::partials.sidebar', ['sideNews' => $lainnya ?? [], 'sideNewsTitle' => __('siakad::siakad.situs.other')])
    </div>
@endsection
