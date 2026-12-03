@extends(theme_layout($layout ?? null, 'news'))

@section('content')
    @include('theme::partials.page-head', [
        'eyebrow' => setting('general.identity.short_name') ?: setting('general.identity.name'),
        'heading' => __('siakad::siakad.situs.announcements'),
        'lead' => __('siakad::siakad.situs.latest'),
    ])
    <section class="m-wrap m-section m-section-tight">
        <div class="m-cards">
            @forelse ($items as $p)
                @include('theme::partials.news-card', ['p' => $p])
            @empty
                <p class="m-empty">{{ __('siakad::siakad.situs.empty') }}</p>
            @endforelse
        </div>
        @if ($halaman['dari'] > 1)
            <nav class="m-pager" aria-label="{{ __('siakad::siakad.situs.announcements') }}">
                @if ($halaman['sebelum'])
                    <a href="{{ $halaman['sebelum'] }}" rel="prev" class="m-btn m-btn-soft"><span class="m-arrow" aria-hidden="true">←</span> {{ __('siakad::siakad.situs.prev') }}</a>
                @else
                    <span></span>
                @endif
                <span class="m-chip">{{ __('siakad::siakad.situs.page', ['page' => $halaman['ke'], 'total' => $halaman['dari']]) }}</span>
                @if ($halaman['berikut'])
                    <a href="{{ $halaman['berikut'] }}" rel="next" class="m-btn m-btn-soft">{{ __('siakad::siakad.situs.next') }} <span class="m-arrow" aria-hidden="true">→</span></a>
                @else
                    <span></span>
                @endif
            </nav>
        @endif
    </section>
@endsection
