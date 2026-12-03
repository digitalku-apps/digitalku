@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    <section class="modern-hero">
        <div class="modern-wrap modern-hero-grid">
            <div>
                <p class="modern-eyebrow">{{ __('siakad::siakad.situs.welcome', ['name' => setting('general.identity.short_name') ?: setting('general.identity.name')]) }}</p>
                <h1>{{ theme_option('hero_title') ?: setting('general.identity.name') }}</h1>
                <p class="modern-lead">{{ theme_option('hero_subtitle') ?: __('siakad::siakad.situs.login_lead') }}</p>
                @isset($tautan)
                    <div class="modern-actions">
                        <a href="{{ $tautan['masuk'] }}" class="modern-btn">{{ __('siakad::siakad.situs.login') }}</a>
                        <a href="{{ $tautan['pengumuman'] }}" class="modern-btn modern-btn-light">{{ __('siakad::siakad.situs.announcements') }}</a>
                    </div>
                @endisset
            </div>
            @if (! empty($pengumuman))
                <aside class="modern-hero-card">
                    <p class="modern-eyebrow">{{ __('siakad::siakad.situs.latest') }}</p>
                    @foreach (array_slice($pengumuman, 0, 2) as $p)
                        <a href="{{ $p['url'] }}"><time>{{ $p['tanggal'] }}</time><span>{{ $p['judul'] }}</span></a>
                    @endforeach
                </aside>
            @endif
        </div>
    </section>

    @if (isset($statistik) && theme_option('show_stats', true))
        <section class="modern-wrap modern-stats">
            <div class="modern-stat modern-stat-1"><strong>{{ number_format($statistik['mahasiswa'], 0, ',', '.') }}</strong><span>{{ __('siakad::siakad.situs.stat_students') }}</span></div>
            <div class="modern-stat modern-stat-2"><strong>{{ number_format($statistik['dosen'], 0, ',', '.') }}</strong><span>{{ __('siakad::siakad.situs.stat_lecturers') }}</span></div>
            <div class="modern-stat modern-stat-3"><strong>{{ $statistik['prodi'] }}</strong><span>{{ __('siakad::siakad.situs.stat_programs') }}</span></div>
        </section>
    @endif

    <section class="modern-wrap modern-section">
        <div class="modern-section-head">
            <h2>{{ __('siakad::siakad.situs.latest') }}</h2>
            @isset($tautan)<a href="{{ $tautan['pengumuman'] }}">{{ __('siakad::siakad.situs.all') }} →</a>@endisset
        </div>
        <div class="modern-cards">
            @forelse ($pengumuman ?? [] as $p)
                @include('theme::partials.news-card', ['p' => $p])
            @empty
                <p class="modern-muted">{{ __('siakad::siakad.situs.empty') }}</p>
            @endforelse
        </div>
    </section>

    @if (! empty($prodi))
        <section class="modern-band">
            <div class="modern-wrap modern-section">
                <div class="modern-section-head"><h2>{{ __('siakad::siakad.situs.programs') }}</h2></div>
                <p class="modern-muted">{{ __('siakad::siakad.situs.programs_lead') }}</p>
                <div class="modern-programs">
                    @foreach ($prodi as $p)
                        <div class="modern-program">
                            <span class="modern-badge">{{ $p['jenjang'] }}</span>
                            <strong>{{ $p['nama'] }}</strong>
                            @if ($p['fakultas'])<small>{{ $p['fakultas'] }}</small>@endif
                            @if ($p['akreditasi'])<em>{{ __('siakad::siakad.situs.accreditation', ['value' => $p['akreditasi']]) }}</em>@endif
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
