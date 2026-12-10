@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    <section class="ex-hero">
        <div class="ex-wrap ex-hero-inner">
            <p class="ex-tag">{{ __('siakad::siakad.situs.welcome', ['name' => setting('general.identity.short_name') ?: setting('general.identity.name')]) }}</p>
            <h1>{{ theme_option('hero_title') ?: setting('general.identity.name') }}</h1>
            <p class="ex-hero-lead">{{ theme_option('hero_subtitle') ?: __('siakad::siakad.situs.login_lead') }}</p>
            @isset($tautan)
                <div class="ex-actions">
                    @foreach (menu('header') as $item)
                        @if (str_ends_with((string) parse_url($item['url'], PHP_URL_PATH), '/pmb'))
                            <a href="{{ $item['url'] }}" class="ex-btn ex-btn-accent ex-btn-lg">{{ $item['label'] }} <span class="ex-arrow" aria-hidden="true">→</span></a>
                        @endif
                    @endforeach
                    <a href="{{ $tautan['masuk'] }}" class="ex-btn ex-btn-outline ex-btn-lg">{{ __('siakad::siakad.situs.login') }}</a>
                </div>
            @endisset
        </div>
    </section>

    @if (isset($statistik) && theme_option('show_stats', true))
        <section class="ex-wrap ex-figures" aria-label="{{ setting('general.identity.name') }}">
            <dl>
                <div><dd>{{ number_format($statistik['mahasiswa'], 0, ',', '.') }}</dd><dt>{{ __('siakad::siakad.situs.stat_students') }}</dt></div>
                <div><dd>{{ number_format($statistik['dosen'], 0, ',', '.') }}</dd><dt>{{ __('siakad::siakad.situs.stat_lecturers') }}</dt></div>
                <div><dd>{{ $statistik['prodi'] }}</dd><dt>{{ __('siakad::siakad.situs.stat_programs') }}</dt></div>
            </dl>
        </section>
    @endif

    @if (! empty($prodi))
        <section class="ex-wrap ex-section">
            <div class="ex-split-head">
                <div>
                    <p class="ex-eyebrow">{{ __('siakad::siakad.situs.stat_programs') }}</p>
                    <h2>{{ __('siakad::siakad.situs.programs') }}</h2>
                </div>
                <p class="ex-section-lead">{{ __('siakad::siakad.situs.programs_lead') }}</p>
            </div>
            <ul class="ex-list">
                @foreach ($prodi as $p)
                    <li class="ex-list-item">
                        <span class="ex-level">{{ $p['jenjang'] }}</span>
                        <span class="ex-list-main">
                            <strong>{{ $p['nama'] }}</strong>
                            @if ($p['fakultas'])<small>{{ $p['fakultas'] }}</small>@endif
                        </span>
                        @if ($p['akreditasi'])<span class="ex-chip ex-chip-success">{{ __('siakad::siakad.situs.accreditation', ['value' => $p['akreditasi']]) }}</span>@endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="ex-news-band">
        <div class="ex-wrap ex-section">
            <div class="ex-split-head">
                <div>
                    <p class="ex-eyebrow">{{ __('siakad::siakad.situs.announcements') }}</p>
                    <h2>{{ __('siakad::siakad.situs.latest') }}</h2>
                </div>
                @isset($tautan)<a href="{{ $tautan['pengumuman'] }}" class="ex-btn ex-btn-soft">{{ __('siakad::siakad.situs.all') }} <span class="ex-arrow" aria-hidden="true">→</span></a>@endisset
            </div>
            <div class="ex-cards">
                @forelse ($pengumuman ?? [] as $p)
                    @include('theme::partials.news-card', ['p' => $p])
                @empty
                    <p class="ex-empty">{{ __('siakad::siakad.situs.empty') }}</p>
                @endforelse
            </div>
        </div>
    </section>

    @isset($tautan)
        @if (theme_option('show_cta', true))
            <section class="ex-wrap ex-cta-wrap">
                <div class="ex-cta">
                    <div class="ex-cta-copy">
                        <p class="ex-eyebrow">SIAKAD · {{ setting('general.identity.short_name') ?: setting('general.identity.name') }}</p>
                        <h2>{{ theme_option('cta_title') ?: __('siakad::siakad.situs.login') }}</h2>
                        <p>{{ theme_option('cta_text') ?: __('siakad::siakad.situs.login_lead') }}</p>
                    </div>
                    <div class="ex-cta-actions">
                        <a href="{{ $tautan['masuk'] }}" class="ex-btn ex-btn-accent ex-btn-lg">{{ __('siakad::siakad.situs.login') }} <span class="ex-arrow" aria-hidden="true">→</span></a>
                        <a href="{{ $tautan['kontak'] }}" class="ex-btn ex-btn-outline ex-btn-lg">{{ __('siakad::siakad.situs.contact') }}</a>
                    </div>
                </div>
            </section>
        @endif
    @endisset
@endsection
