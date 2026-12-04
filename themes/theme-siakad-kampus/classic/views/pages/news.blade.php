@extends(theme_layout($layout ?? null, 'news'))

@section('content')
    @include('theme::partials.page-head', ['heading' => __('siakad::siakad.situs.announcements')])
    <div class="cl-container cl-section cl-with-sidebar">
        <section class="cl-content">
            <div class="cl-news-list">
                @forelse ($items as $p)
                    @include('theme::partials.news-row', ['p' => $p])
                @empty
                    <p class="cl-muted">{{ __('siakad::siakad.situs.empty') }}</p>
                @endforelse
            </div>
            @if ($halaman['dari'] > 1)
                <nav class="cl-pager" aria-label="{{ __('siakad::siakad.situs.announcements') }}">
                    @if ($halaman['sebelum'])<a href="{{ $halaman['sebelum'] }}" rel="prev" class="cl-btn cl-btn-line"><span class="cl-arrow" aria-hidden="true">←</span> {{ __('siakad::siakad.situs.prev') }}</a>@else<span></span>@endif
                    <span class="cl-pager-info">{{ __('siakad::siakad.situs.page', ['page' => $halaman['ke'], 'total' => $halaman['dari']]) }}</span>
                    @if ($halaman['berikut'])<a href="{{ $halaman['berikut'] }}" rel="next" class="cl-btn cl-btn-line">{{ __('siakad::siakad.situs.next') }} <span class="cl-arrow" aria-hidden="true">→</span></a>@else<span></span>@endif
                </nav>
            @endif
        </section>
        @include('theme::partials.sidebar')
    </div>
@endsection
