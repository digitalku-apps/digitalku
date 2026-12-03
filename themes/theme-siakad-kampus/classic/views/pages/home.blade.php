@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    <section @class(['classic-hero', 'classic-hero-gradient' => theme_option('hero_style') === 'gradient'])>
        <div class="classic-container">
            <h1>{{ theme_option('hero_title') ?: setting('general.identity.name') }}</h1>
            <p>{{ __('siakad::siakad.situs.login_lead') }}</p>
            @isset($tautan)
                <div class="classic-actions">
                    <a href="{{ $tautan['masuk'] }}" class="classic-button">{{ __('siakad::siakad.situs.login') }}</a>
                    <a href="{{ $tautan['pengumuman'] }}" class="classic-button classic-button-ghost">{{ __('siakad::siakad.situs.announcements') }}</a>
                </div>
            @endisset
        </div>
    </section>

    @isset($statistik)
        <section class="classic-container classic-stats">
            <div><strong>{{ number_format($statistik['mahasiswa'], 0, ',', '.') }}</strong><span>{{ __('siakad::siakad.situs.stat_students') }}</span></div>
            <div><strong>{{ number_format($statistik['dosen'], 0, ',', '.') }}</strong><span>{{ __('siakad::siakad.situs.stat_lecturers') }}</span></div>
            <div><strong>{{ $statistik['prodi'] }}</strong><span>{{ __('siakad::siakad.situs.stat_programs') }}</span></div>
        </section>
    @endisset

    <section class="classic-container classic-section" id="pengumuman">
        <div class="classic-section-head">
            <h2>{{ __('siakad::siakad.situs.latest') }}</h2>
            @isset($tautan)<a href="{{ $tautan['pengumuman'] }}">{{ __('siakad::siakad.situs.all') }} →</a>@endisset
        </div>
        @forelse ($pengumuman ?? [] as $p)
            @include('theme::partials.news-item', ['p' => $p])
        @empty
            <p class="classic-muted">{{ __('siakad::siakad.situs.empty') }}</p>
        @endforelse
    </section>

    @if (! empty($prodi))
        <section class="classic-container classic-section" id="prodi">
            <div class="classic-section-head"><h2>{{ __('siakad::siakad.situs.programs') }}</h2></div>
            <p class="classic-muted">{{ __('siakad::siakad.situs.programs_lead') }}</p>
            <ul class="classic-programs">
                @foreach ($prodi as $p)
                    <li>
                        <strong>{{ $p['label'] }}</strong>
                        @if ($p['fakultas'])<span>{{ $p['fakultas'] }}</span>@endif
                        @if ($p['akreditasi'])<em>{{ __('siakad::siakad.situs.accreditation', ['value' => $p['akreditasi']]) }}</em>@endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
@endsection
