@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    <section class="pt-intro">
        <div class="pt-wrap pt-intro-inner">
            <div>
                <p class="pt-eyebrow">{{ __('siakad::siakad.situs.welcome', ['name' => setting('general.identity.short_name') ?: setting('general.identity.name')]) }}</p>
                <h1>{{ theme_option('hero_title') ?: setting('general.identity.name') }}</h1>
                <p class="pt-intro-lead">{{ theme_option('hero_subtitle') ?: __('siakad::siakad.situs.login_lead') }}</p>
            </div>
            @isset($tautan)
                <div class="pt-actions">
                    <a href="{{ $tautan['masuk'] }}" class="pt-btn pt-btn-primary pt-btn-lg">{{ __('siakad::siakad.situs.login') }} <span class="pt-arrow" aria-hidden="true">→</span></a>
                    @foreach (menu('header') as $item)
                        @if (str_ends_with((string) parse_url($item['url'], PHP_URL_PATH), '/pmb'))
                            <a href="{{ $item['url'] }}" class="pt-btn pt-btn-gold pt-btn-lg">{{ $item['label'] }}</a>
                        @endif
                    @endforeach
                </div>
            @endisset
        </div>
    </section>

    @if (! empty($pengumuman))
        <section class="pt-wrap pt-spot" aria-labelledby="pt-spot-title">
            <h2 class="pt-sr" id="pt-spot-title">{{ __('siakad::siakad.situs.latest') }}</h2>
            @foreach (array_slice($pengumuman, 0, 1) as $first)
            <article class="pt-feature">
                @if ($first['gambar'])
                    <img src="{{ $first['gambar'] }}" alt="" loading="eager">
                @endif
                <div class="pt-feature-body">
                    <time class="pt-chip pt-chip-gold" datetime="{{ $first['tanggal_iso'] }}">{{ $first['tanggal'] }}</time>
                    <h3><a href="{{ $first['url'] }}" class="pt-stretched">{{ $first['judul'] }}</a></h3>
                    <p>{{ $first['ringkas'] }}</p>
                </div>
            </article>
            @endforeach
            <div class="pt-side">
                @foreach (array_slice($pengumuman, 1, 2) as $p)
                    @include('theme::partials.news-card', ['p' => $p])
                @endforeach
            </div>
        </section>
    @endif

    @if (isset($statistik) && theme_option('show_stats', true))
        <section class="pt-band" aria-label="{{ setting('general.identity.name') }}">
            <dl class="pt-wrap pt-band-inner">
                <div><dd>{{ number_format($statistik['mahasiswa'], 0, ',', '.') }}</dd><dt>{{ __('siakad::siakad.situs.stat_students') }}</dt></div>
                <div><dd>{{ number_format($statistik['dosen'], 0, ',', '.') }}</dd><dt>{{ __('siakad::siakad.situs.stat_lecturers') }}</dt></div>
                <div><dd>{{ $statistik['prodi'] }}</dd><dt>{{ __('siakad::siakad.situs.stat_programs') }}</dt></div>
            </dl>
        </section>
    @endif

    <section class="pt-wrap pt-section">
        <div class="pt-section-head">
            <div>
                <p class="pt-eyebrow">{{ __('siakad::siakad.situs.announcements') }}</p>
                <h2>{{ __('siakad::siakad.situs.latest') }}</h2>
            </div>
            @isset($tautan)<a href="{{ $tautan['pengumuman'] }}" class="pt-btn pt-btn-soft">{{ __('siakad::siakad.situs.all') }} <span class="pt-arrow" aria-hidden="true">→</span></a>@endisset
        </div>
        <div class="pt-rows">
            @forelse ($pengumuman ?? [] as $p)
                @include('theme::partials.news-row', ['p' => $p])
            @empty
                <p class="pt-empty">{{ __('siakad::siakad.situs.empty') }}</p>
            @endforelse
        </div>
    </section>

    @if (! empty($prodi))
        <section class="pt-programs-band">
            <div class="pt-wrap pt-section">
                <div class="pt-section-head">
                    <div>
                        <p class="pt-eyebrow">{{ __('siakad::siakad.situs.stat_programs') }}</p>
                        <h2>{{ __('siakad::siakad.situs.programs') }}</h2>
                        <p class="pt-section-lead">{{ __('siakad::siakad.situs.programs_lead') }}</p>
                    </div>
                </div>
                <div class="pt-programs">
                    @foreach ($prodi as $p)
                        <article class="pt-program">
                            <span class="pt-level">{{ $p['jenjang'] }}</span>
                            <div>
                                <h3>{{ $p['nama'] }}</h3>
                                @if ($p['fakultas'])<p>{{ $p['fakultas'] }}</p>@endif
                                @if ($p['akreditasi'])<span class="pt-chip pt-chip-success">{{ __('siakad::siakad.situs.accreditation', ['value' => $p['akreditasi']]) }}</span>@endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @isset($tautan)
        @if (theme_option('show_cta', true))
            <section class="pt-wrap pt-cta-wrap">
                <div class="pt-cta">
                    <div class="pt-cta-copy">
                        <h2>{{ theme_option('cta_title') ?: __('siakad::siakad.situs.login') }}</h2>
                        <p>{{ theme_option('cta_text') ?: __('siakad::siakad.situs.login_lead') }}</p>
                    </div>
                    <div class="pt-cta-actions">
                        <a href="{{ $tautan['masuk'] }}" class="pt-btn pt-btn-gold pt-btn-lg">{{ __('siakad::siakad.situs.login') }} <span class="pt-arrow" aria-hidden="true">→</span></a>
                        <a href="{{ $tautan['kontak'] }}" class="pt-btn pt-btn-ghost pt-btn-lg">{{ __('siakad::siakad.situs.contact') }}</a>
                    </div>
                </div>
            </section>
        @endif
    @endisset
@endsection
