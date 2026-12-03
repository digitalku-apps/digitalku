@extends(theme_layout($layout ?? null, 'news'))

@section('content')
    <section class="classic-page-head">
        <div class="classic-container"><h1>{{ __('siakad::siakad.situs.announcements') }}</h1></div>
    </section>
    <section class="classic-container classic-section">
        @forelse ($items as $p)
            @include('theme::partials.news-item', ['p' => $p])
        @empty
            <p class="classic-muted">{{ __('siakad::siakad.situs.empty') }}</p>
        @endforelse
        @if ($halaman['dari'] > 1)
            <nav class="classic-pager" aria-label="{{ __('siakad::siakad.situs.announcements') }}">
                @if ($halaman['sebelum'])<a href="{{ $halaman['sebelum'] }}" rel="prev">← {{ __('siakad::siakad.situs.prev') }}</a>@else<span></span>@endif
                <span>{{ __('siakad::siakad.situs.page', ['page' => $halaman['ke'], 'total' => $halaman['dari']]) }}</span>
                @if ($halaman['berikut'])<a href="{{ $halaman['berikut'] }}" rel="next">{{ __('siakad::siakad.situs.next') }} →</a>@else<span></span>@endif
            </nav>
        @endif
    </section>
@endsection
