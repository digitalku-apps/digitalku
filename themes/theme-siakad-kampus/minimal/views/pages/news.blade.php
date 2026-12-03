@extends(theme_layout($layout ?? null, 'news'))

@section('content')
    <section class="ed-pagehead">
        <div class="ed-wrap"><div class="ed-pagehead-inner">
            <p class="ed-eyebrow">{{ setting('general.identity.short_name') ?: setting('general.identity.name') }}</p>
            <h1 class="ed-title">{{ __('siakad::siakad.situs.announcements') }}</h1>
        </div></div>
    </section>
    <section class="ed-section ed-section-tight">
        <div class="ed-wrap">
            @forelse ($items as $p)
                @include('theme::partials.news-row', ['p' => $p])
            @empty
                <p class="ed-muted">{{ __('siakad::siakad.situs.empty') }}</p>
            @endforelse
            @if ($halaman['dari'] > 1)
                <nav class="ed-pager" aria-label="{{ __('siakad::siakad.situs.announcements') }}">
                    @if ($halaman['sebelum'])<a href="{{ $halaman['sebelum'] }}" rel="prev"><span class="ed-arrow" aria-hidden="true">←</span> {{ __('siakad::siakad.situs.prev') }}</a>@else<span></span>@endif
                    <span class="ed-pager-count">{{ __('siakad::siakad.situs.page', ['page' => $halaman['ke'], 'total' => $halaman['dari']]) }}</span>
                    @if ($halaman['berikut'])<a href="{{ $halaman['berikut'] }}" rel="next">{{ __('siakad::siakad.situs.next') }} <span class="ed-arrow" aria-hidden="true">→</span></a>@else<span></span>@endif
                </nav>
            @endif
        </div>
    </section>
@endsection
