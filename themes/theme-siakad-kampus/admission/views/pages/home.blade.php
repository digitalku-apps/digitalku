@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    <section class="ad-hero">
        <div class="ad-wrap ad-hero-inner">
            <p class="ad-pill">{{ __('siakad::siakad.situs.welcome', ['name' => setting('general.identity.short_name') ?: setting('general.identity.name')]) }}</p>
            <h1>{{ theme_option('hero_title') ?: setting('general.identity.name') }}</h1>
            <p class="ad-hero-lead">{{ theme_option('hero_subtitle') ?: __('siakad::siakad.situs.login_lead') }}</p>
            @isset($tautan)
                <div class="ad-actions">
                    @foreach (menu('header') as $item)
                        @if (str_ends_with((string) parse_url($item['url'], PHP_URL_PATH), '/pmb'))
                            <a href="{{ $item['url'] }}" class="ad-btn ad-btn-amber ad-btn-lg">{{ $item['label'] }} <span class="ad-arrow" aria-hidden="true">→</span></a>
                        @endif
                    @endforeach
                    <a href="{{ $tautan['masuk'] }}" class="ad-btn ad-btn-light ad-btn-lg">{{ __('siakad::siakad.situs.login') }}</a>
                </div>
            @endisset
        </div>
    </section>

    @if (! empty($prodi))
        <section class="ad-wrap ad-finder-wrap" id="program">
            <form class="ad-finder" data-ad-finder hidden role="search" aria-label="{{ __('siakad::siakad.situs.programs') }}">
                <label class="ad-finder-field">
                    <span>{{ __('siakad::siakad.situs.programs') }}</span>
                    <select data-ad-level>
                        <option value="">—</option>
                        @foreach (array_values(array_unique(array_column($prodi, 'jenjang'))) as $jenjang)
                            <option value="{{ $jenjang }}">{{ $jenjang }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="ad-finder-field ad-finder-grow">
                    <span class="ad-sr">{{ __('siakad::siakad.situs.programs') }}</span>
                    <input type="search" data-ad-query placeholder="{{ __('siakad::siakad.situs.programs') }}…" autocomplete="off">
                </label>
                <button type="submit" class="ad-btn ad-btn-primary">{{ __('siakad::siakad.situs.programs') }}</button>
            </form>
        </section>

        <section class="ad-wrap ad-section ad-section-tight">
            <div class="ad-section-head">
                <div>
                    <p class="ad-eyebrow">{{ __('siakad::siakad.situs.stat_programs') }}</p>
                    <h2>{{ __('siakad::siakad.situs.programs') }}</h2>
                    <p class="ad-section-lead">{{ __('siakad::siakad.situs.programs_lead') }}</p>
                </div>
            </div>
            <div class="ad-programs">
                @foreach ($prodi as $p)
                    <article class="ad-program" data-ad-program data-level="{{ $p['jenjang'] }}" data-text="{{ mb_strtolower($p['nama'].' '.$p['fakultas']) }}">
                        <div class="ad-program-top">
                            <span class="ad-level">{{ $p['jenjang'] }}</span>
                            @if ($p['akreditasi'])<span class="ad-chip ad-chip-success">{{ __('siakad::siakad.situs.accreditation', ['value' => $p['akreditasi']]) }}</span>@endif
                        </div>
                        <h3>{{ $p['nama'] }}</h3>
                        @if ($p['fakultas'])<p>{{ $p['fakultas'] }}</p>@endif
                    </article>
                @endforeach
            </div>
            <p class="ad-empty" data-ad-empty hidden>{{ __('siakad::siakad.situs.empty') }}</p>
        </section>
    @endif

    @if (isset($statistik) && theme_option('show_stats', true))
        <section class="ad-wrap ad-promo" aria-label="{{ setting('general.identity.name') }}">
            <div class="ad-promo-card ad-promo-1"><strong>{{ number_format($statistik['mahasiswa'], 0, ',', '.') }}</strong><span>{{ __('siakad::siakad.situs.stat_students') }}</span></div>
            <div class="ad-promo-card ad-promo-2"><strong>{{ number_format($statistik['dosen'], 0, ',', '.') }}</strong><span>{{ __('siakad::siakad.situs.stat_lecturers') }}</span></div>
            <div class="ad-promo-card ad-promo-3"><strong>{{ $statistik['prodi'] }}</strong><span>{{ __('siakad::siakad.situs.stat_programs') }}</span></div>
        </section>
    @endif

    <section class="ad-wrap ad-section">
        <div class="ad-section-head">
            <div>
                <p class="ad-eyebrow">{{ __('siakad::siakad.situs.announcements') }}</p>
                <h2>{{ __('siakad::siakad.situs.latest') }}</h2>
            </div>
            @isset($tautan)<a href="{{ $tautan['pengumuman'] }}" class="ad-btn ad-btn-soft">{{ __('siakad::siakad.situs.all') }} <span class="ad-arrow" aria-hidden="true">→</span></a>@endisset
        </div>
        <div class="ad-cards">
            @forelse ($pengumuman ?? [] as $p)
                @include('theme::partials.news-card', ['p' => $p])
            @empty
                <p class="ad-empty">{{ __('siakad::siakad.situs.empty') }}</p>
            @endforelse
        </div>
    </section>

    @isset($tautan)
        @if (theme_option('show_cta', true))
            <section class="ad-wrap ad-cta-wrap">
                <div class="ad-cta">
                    <div class="ad-cta-copy">
                        <h2>{{ theme_option('cta_title') ?: __('siakad::siakad.situs.login') }}</h2>
                        <p>{{ theme_option('cta_text') ?: __('siakad::siakad.situs.login_lead') }}</p>
                    </div>
                    <div class="ad-cta-actions">
                        <a href="{{ $tautan['masuk'] }}" class="ad-btn ad-btn-amber ad-btn-lg">{{ __('siakad::siakad.situs.login') }} <span class="ad-arrow" aria-hidden="true">→</span></a>
                        <a href="{{ $tautan['kontak'] }}" class="ad-btn ad-btn-ghost ad-btn-lg">{{ __('siakad::siakad.situs.contact') }}</a>
                    </div>
                </div>
            </section>
        @endif
    @endisset
@endsection
