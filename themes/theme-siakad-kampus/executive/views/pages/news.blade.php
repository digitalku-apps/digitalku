@extends(theme_layout($layout ?? null, 'news'))

@section('content')
    @include('theme::partials.page-head', [
        'eyebrow' => setting('general.identity.short_name') ?: setting('general.identity.name'),
        'heading' => __('siakad::siakad.situs.announcements'),
        'lead' => __('siakad::siakad.situs.latest'),
    ])
    <section class="ex-wrap ex-section ex-section-tight">
        <div class="ex-cards">
            @forelse ($items as $p)
                @include('theme::partials.news-card', ['p' => $p])
            @empty
                <p class="ex-empty">{{ __('siakad::siakad.situs.empty') }}</p>
            @endforelse
        </div>
        @if ($halaman['dari'] > 1)
            <nav class="ex-pager" aria-label="{{ __('siakad::siakad.situs.announcements') }}">
                @if ($halaman['sebelum'])
                    <a href="{{ $halaman['sebelum'] }}" rel="prev" class="ex-btn ex-btn-soft"><span class="ex-arrow" aria-hidden="true">←</span> {{ __('siakad::siakad.situs.prev') }}</a>
                @else
                    <span></span>
                @endif
                <span class="ex-chip">{{ __('siakad::siakad.situs.page', ['page' => $halaman['ke'], 'total' => $halaman['dari']]) }}</span>
                @if ($halaman['berikut'])
                    <a href="{{ $halaman['berikut'] }}" rel="next" class="ex-btn ex-btn-soft">{{ __('siakad::siakad.situs.next') }} <span class="ex-arrow" aria-hidden="true">→</span></a>
                @else
                    <span></span>
                @endif
            </nav>
        @endif
    </section>
@endsection
