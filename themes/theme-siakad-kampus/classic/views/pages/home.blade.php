@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    <section @class(['cl-hero', 'cl-hero-plain' => theme_option('hero_style', 'gradient') === 'plain'])>
        <div class="cl-container cl-hero-inner">
            @if ($short = setting('general.identity.short_name'))
                <p class="cl-eyebrow">{{ __('siakad::siakad.situs.welcome', ['name' => $short]) }}</p>
            @endif
            <h1>{{ theme_option('hero_title') ?: setting('general.identity.name') }}</h1>
            <div class="cl-ornament" aria-hidden="true"><span></span><i></i><span></span></div>
            <p class="cl-hero-lead">{{ theme_option('hero_tagline') ?: __('siakad::siakad.situs.login_lead') }}</p>
            @isset($tautan)
                <div class="cl-actions">
                    <a href="{{ $tautan['masuk'] }}" class="cl-btn cl-btn-gold">{{ __('siakad::siakad.situs.login') }}</a>
                    <a href="{{ $tautan['pengumuman'] }}" class="cl-btn cl-btn-outline">{{ __('siakad::siakad.situs.announcements') }}</a>
                </div>
            @endisset
        </div>
    </section>

    @if (isset($statistik) && theme_option('show_figures', true))
        <section class="cl-container cl-figures" aria-label="{{ __('siakad::siakad.situs.about') }}">
            <div class="cl-figure"><strong>{{ number_format($statistik['mahasiswa'], 0, ',', '.') }}</strong><span>{{ __('siakad::siakad.situs.stat_students') }}</span></div>
            <div class="cl-figure"><strong>{{ number_format($statistik['dosen'], 0, ',', '.') }}</strong><span>{{ __('siakad::siakad.situs.stat_lecturers') }}</span></div>
            <div class="cl-figure"><strong>{{ number_format($statistik['prodi'], 0, ',', '.') }}</strong><span>{{ __('siakad::siakad.situs.stat_programs') }}</span></div>
        </section>
    @endif

    <div class="cl-container cl-section cl-with-sidebar" id="pengumuman">
        <section class="cl-content">
            <div class="cl-section-head">
                <h2 class="cl-section-title">{{ __('siakad::siakad.situs.latest') }}</h2>
                @isset($tautan)<a href="{{ $tautan['pengumuman'] }}" class="cl-more">{{ __('siakad::siakad.situs.all') }} <span class="cl-arrow" aria-hidden="true">→</span></a>@endisset
            </div>
            <div class="cl-news-list">
                @forelse ($pengumuman ?? [] as $p)
                    @include('theme::partials.news-row', ['p' => $p])
                @empty
                    <p class="cl-muted">{{ __('siakad::siakad.situs.empty') }}</p>
                @endforelse
            </div>
        </section>
        @include('theme::partials.sidebar')
    </div>

    @if (! empty($prodi))
        <section class="cl-programs-band" id="prodi">
            <div class="cl-container cl-section">
                <div class="cl-section-head cl-section-head-center">
                    <h2 class="cl-section-title">{{ __('siakad::siakad.situs.programs') }}</h2>
                    <p class="cl-muted">{{ __('siakad::siakad.situs.programs_lead') }}</p>
                </div>
                <div class="cl-faculties">
                    @foreach (collect($prodi)->groupBy(fn ($p) => $p['fakultas'] ?? '') as $fakultas => $daftar)
                        <section class="cl-faculty">
                            @if ($fakultas !== '')<h3 class="cl-faculty-name">{{ $fakultas }}</h3>@endif
                            <ul class="cl-program-list">
                                @foreach ($daftar as $p)
                                    <li>
                                        <span class="cl-level">{{ $p['jenjang'] }}</span>
                                        <span class="cl-program-name">{{ $p['nama'] }}</span>
                                        @if ($p['akreditasi'])<span class="cl-accr">{{ __('siakad::siakad.situs.accreditation', ['value' => $p['akreditasi']]) }}</span>@endif
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
