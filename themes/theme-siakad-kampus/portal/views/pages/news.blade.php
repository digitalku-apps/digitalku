@extends(theme_layout($layout ?? null, 'news'))

@section('content')
    @include('theme::partials.page-head', [
        'eyebrow' => setting('general.identity.short_name') ?: setting('general.identity.name'),
        'heading' => __('siakad::siakad.situs.announcements'),
        'lead' => __('siakad::siakad.situs.latest'),
    ])
    <section class="pt-wrap pt-section pt-section-tight">
        <div class="pt-cards">
            @forelse ($items as $p)
                @include('theme::partials.news-card', ['p' => $p])
            @empty
                <p class="pt-empty">{{ __('siakad::siakad.situs.empty') }}</p>
            @endforelse
        </div>
        @if ($halaman['dari'] > 1)
            <nav class="pt-pager" aria-label="{{ __('siakad::siakad.situs.announcements') }}">
                @if ($halaman['sebelum'])
                    <a href="{{ $halaman['sebelum'] }}" rel="prev" class="pt-btn pt-btn-soft"><span class="pt-arrow" aria-hidden="true">←</span> {{ __('siakad::siakad.situs.prev') }}</a>
                @else
                    <span></span>
                @endif
                <span class="pt-chip">{{ __('siakad::siakad.situs.page', ['page' => $halaman['ke'], 'total' => $halaman['dari']]) }}</span>
                @if ($halaman['berikut'])
                    <a href="{{ $halaman['berikut'] }}" rel="next" class="pt-btn pt-btn-soft">{{ __('siakad::siakad.situs.next') }} <span class="pt-arrow" aria-hidden="true">→</span></a>
                @else
                    <span></span>
                @endif
            </nav>
        @endif
    </section>
@endsection
