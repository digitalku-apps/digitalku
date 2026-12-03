@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    <section class="m-hero">
        <span class="m-blob m-blob-a" aria-hidden="true"></span>
        <span class="m-blob m-blob-b" aria-hidden="true"></span>
        <span class="m-blob m-blob-c" aria-hidden="true"></span>
        <div class="m-wrap m-hero-grid">
            <div class="m-hero-copy">
                <p class="m-pill"><span class="m-dot" aria-hidden="true"></span>{{ __('siakad::siakad.situs.welcome', ['name' => setting('general.identity.short_name') ?: setting('general.identity.name')]) }}</p>
                <h1>{{ theme_option('hero_title') ?: setting('general.identity.name') }}</h1>
                <p class="m-hero-lead">{{ theme_option('hero_subtitle') ?: __('siakad::siakad.situs.login_lead') }}</p>
                @isset($tautan)
                    <div class="m-actions">
                        <a href="{{ $tautan['masuk'] }}" class="m-btn m-btn-light m-btn-lg">{{ __('siakad::siakad.situs.login') }} <span class="m-arrow" aria-hidden="true">→</span></a>
                        <a href="{{ $tautan['pengumuman'] }}" class="m-btn m-btn-ghost m-btn-lg">{{ __('siakad::siakad.situs.announcements') }}</a>
                    </div>
                @endisset
            </div>

            @if (! empty($pengumuman))
                <aside class="m-hero-panel" aria-labelledby="m-hero-latest">
                    <p class="m-hero-panel-title" id="m-hero-latest">{{ __('siakad::siakad.situs.latest') }}</p>
                    <ul>
                        @foreach (array_slice($pengumuman, 0, 3) as $p)
                            <li>
                                <a href="{{ $p['url'] }}">
                                    <span class="m-mini-thumb">
                                        @if ($p['gambar'])
                                            <img src="{{ $p['gambar'] }}" alt="" loading="lazy">
                                        @else
                                            <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M3 11v2a1 1 0 0 0 1 1h2l5 4V6L6 10H4a1 1 0 0 0-1 1Zm13.5 1a4.5 4.5 0 0 0-2.5-4v8a4.5 4.5 0 0 0 2.5-4Z" fill="currentColor"/></svg>
                                        @endif
                                    </span>
                                    <span class="m-mini-text">
                                        <time datetime="{{ $p['tanggal_iso'] }}">{{ $p['tanggal'] }}</time>
                                        <strong>{{ $p['judul'] }}</strong>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </aside>
            @endif
        </div>
    </section>

    @if (isset($statistik) && theme_option('show_stats', true))
        <section class="m-wrap m-bento" aria-label="{{ setting('general.identity.name') }}">
            <div class="m-tile m-tile-1">
                <svg class="m-tile-icon" viewBox="0 0 24 24" width="28" height="28" aria-hidden="true"><path d="M12 3 1 9l11 6 9-4.9V17h2V9L12 3Zm-6 9.8V17l6 3.3 6-3.3v-4.2L12 16l-6-3.2Z" fill="currentColor"/></svg>
                <strong>{{ number_format($statistik['mahasiswa'], 0, ',', '.') }}</strong>
                <span>{{ __('siakad::siakad.situs.stat_students') }}</span>
            </div>
            <div class="m-tile m-tile-2">
                <svg class="m-tile-icon" viewBox="0 0 24 24" width="28" height="28" aria-hidden="true"><path d="M12 12a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9Zm0 2c-4.4 0-8 2.2-8 5v2h16v-2c0-2.8-3.6-5-8-5Z" fill="currentColor"/></svg>
                <strong>{{ number_format($statistik['dosen'], 0, ',', '.') }}</strong>
                <span>{{ __('siakad::siakad.situs.stat_lecturers') }}</span>
            </div>
            <div class="m-tile m-tile-3">
                <svg class="m-tile-icon" viewBox="0 0 24 24" width="28" height="28" aria-hidden="true"><path d="M4 4h7v7H4V4Zm9 0h7v7h-7V4ZM4 13h7v7H4v-7Zm9 0h7v7h-7v-7Z" fill="currentColor"/></svg>
                <strong>{{ $statistik['prodi'] }}</strong>
                <span>{{ __('siakad::siakad.situs.stat_programs') }}</span>
            </div>
        </section>
    @endif

    <section class="m-wrap m-section">
        <div class="m-section-head">
            <div>
                <p class="m-eyebrow">{{ __('siakad::siakad.situs.announcements') }}</p>
                <h2>{{ __('siakad::siakad.situs.latest') }}</h2>
            </div>
            @isset($tautan)<a href="{{ $tautan['pengumuman'] }}" class="m-btn m-btn-soft">{{ __('siakad::siakad.situs.all') }} <span class="m-arrow" aria-hidden="true">→</span></a>@endisset
        </div>
        <div class="m-cards">
            @forelse ($pengumuman ?? [] as $p)
                @include('theme::partials.news-card', ['p' => $p])
            @empty
                <p class="m-empty">{{ __('siakad::siakad.situs.empty') }}</p>
            @endforelse
        </div>
    </section>

    @if (! empty($prodi))
        <section class="m-programs-band">
            <div class="m-wrap m-section">
                <div class="m-section-head">
                    <div>
                        <p class="m-eyebrow">{{ __('siakad::siakad.situs.stat_programs') }}</p>
                        <h2>{{ __('siakad::siakad.situs.programs') }}</h2>
                        <p class="m-section-lead">{{ __('siakad::siakad.situs.programs_lead') }}</p>
                    </div>
                </div>
                <div class="m-programs">
                    @foreach ($prodi as $p)
                        <article class="m-program">
                            <div class="m-program-top">
                                <span class="m-level">{{ $p['jenjang'] }}</span>
                                @if ($p['akreditasi'])<span class="m-chip m-chip-success">{{ __('siakad::siakad.situs.accreditation', ['value' => $p['akreditasi']]) }}</span>@endif
                            </div>
                            <h3>{{ $p['nama'] }}</h3>
                            @if ($p['fakultas'])<p>{{ $p['fakultas'] }}</p>@endif
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @isset($tautan)
        @if (theme_option('show_cta', true))
            <section class="m-wrap m-cta-wrap">
                <div class="m-cta">
                    <span class="m-blob m-blob-a" aria-hidden="true"></span>
                    <span class="m-blob m-blob-b" aria-hidden="true"></span>
                    <div class="m-cta-copy">
                        <p class="m-pill m-pill-dark">SIAKAD · {{ setting('general.identity.short_name') ?: setting('general.identity.name') }}</p>
                        <h2>{{ theme_option('cta_title') ?: __('siakad::siakad.situs.login') }}</h2>
                        @if (theme_option('cta_text') || theme_option('hero_subtitle'))
                            <p>{{ theme_option('cta_text') ?: __('siakad::siakad.situs.login_lead') }}</p>
                        @endif
                    </div>
                    <div class="m-cta-actions">
                        <a href="{{ $tautan['masuk'] }}" class="m-btn m-btn-light m-btn-lg">{{ __('siakad::siakad.situs.login') }} <span class="m-arrow" aria-hidden="true">→</span></a>
                        <a href="{{ $tautan['kontak'] }}" class="m-btn m-btn-ghost m-btn-lg">{{ __('siakad::siakad.situs.contact') }}</a>
                    </div>
                </div>
            </section>
        @endif
    @endisset
@endsection
