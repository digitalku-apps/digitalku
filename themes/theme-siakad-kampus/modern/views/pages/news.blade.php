@extends(theme_layout($layout ?? null, 'news'))

@section('content')
    <section class="modern-page-head">
        <div class="modern-wrap"><h1>{{ __('siakad::siakad.situs.announcements') }}</h1></div>
    </section>
    <section class="modern-wrap modern-section">
        <div class="modern-cards">
            @forelse ($items as $p)
                @include('theme::partials.news-card', ['p' => $p])
            @empty
                <p class="modern-muted">{{ __('siakad::siakad.situs.empty') }}</p>
            @endforelse
        </div>
        @if ($halaman['dari'] > 1)
            <nav class="modern-pager" aria-label="{{ __('siakad::siakad.situs.announcements') }}">
                @if ($halaman['sebelum'])<a href="{{ $halaman['sebelum'] }}" rel="prev" class="modern-btn modern-btn-outline">← {{ __('siakad::siakad.situs.prev') }}</a>@else<span></span>@endif
                <span>{{ __('siakad::siakad.situs.page', ['page' => $halaman['ke'], 'total' => $halaman['dari']]) }}</span>
                @if ($halaman['berikut'])<a href="{{ $halaman['berikut'] }}" rel="next" class="modern-btn modern-btn-outline">{{ __('siakad::siakad.situs.next') }} →</a>@else<span></span>@endif
            </nav>
        @endif
    </section>
@endsection
