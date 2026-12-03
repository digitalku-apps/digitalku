@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    <section class="ed-masthead">
        <div class="ed-wrap">
            @if ($eyebrow = theme_option('masthead_eyebrow') ?: setting('general.identity.short_name'))
                <p class="ed-eyebrow ed-masthead-eyebrow">{{ $eyebrow }}</p>
            @endif
            <h1 class="ed-display">{{ theme_option('hero_title') ?: setting('general.identity.name') }}</h1>
            <div class="ed-masthead-foot">
                <p class="ed-lede">{{ ($intro ?? null) ?: __('siakad::siakad.situs.login_lead') }}</p>
                @isset($tautan)
                    <p class="ed-masthead-links">
                        <a href="{{ $tautan['masuk'] }}" class="ed-button">{{ __('siakad::siakad.situs.login') }} <span class="ed-arrow" aria-hidden="true">→</span></a>
                        <a href="{{ $tautan['pengumuman'] }}" class="ed-textlink">{{ __('siakad::siakad.situs.announcements') }}</a>
                    </p>
                @endisset
            </div>
        </div>
    </section>

    @if (isset($statistik) && theme_option('show_figures', true))
        <section class="ed-figures-band" aria-label="{{ setting('general.identity.name') }}">
            <div class="ed-wrap">
                <dl class="ed-figures">
                    <div><dd>{{ number_format($statistik['mahasiswa'], 0, ',', '.') }}</dd><dt>{{ __('siakad::siakad.situs.stat_students') }}</dt></div>
                    <div><dd>{{ number_format($statistik['dosen'], 0, ',', '.') }}</dd><dt>{{ __('siakad::siakad.situs.stat_lecturers') }}</dt></div>
                    <div><dd>{{ $statistik['prodi'] }}</dd><dt>{{ __('siakad::siakad.situs.stat_programs') }}</dt></div>
                </dl>
            </div>
        </section>
    @endif

    <section class="ed-section">
        <div class="ed-wrap">
            <header class="ed-section-head">
                <h2 class="ed-section-title">{{ __('siakad::siakad.situs.latest') }}</h2>
                @isset($tautan)<a href="{{ $tautan['pengumuman'] }}" class="ed-textlink">{{ __('siakad::siakad.situs.all') }} <span class="ed-arrow" aria-hidden="true">→</span></a>@endisset
            </header>
            @if (empty($pengumuman))
                <p class="ed-muted">{{ __('siakad::siakad.situs.empty') }}</p>
            @else
                <div class="ed-news-grid @if (count($pengumuman) === 1) is-single @endif">
                    @foreach ($pengumuman as $p)
                        @if ($loop->first)
                            <article class="ed-feature @if ($p['gambar']) has-image @endif">
                                @if ($p['gambar'])
                                    <a href="{{ $p['url'] }}" class="ed-feature-media" tabindex="-1" aria-hidden="true"><img src="{{ $p['gambar'] }}" alt=""></a>
                                @endif
                                <time class="ed-eyebrow" datetime="{{ $p['tanggal_iso'] }}">{{ $p['tanggal'] }}</time>
                                <h3 class="ed-feature-title"><a href="{{ $p['url'] }}">{{ $p['judul'] }}</a></h3>
                                @if ($p['ringkas'])<p class="ed-feature-excerpt">{{ $p['ringkas'] }}</p>@endif
                                <a href="{{ $p['url'] }}" class="ed-textlink">{{ __('siakad::siakad.situs.read_more') }} <span class="ed-arrow" aria-hidden="true">→</span></a>
                            </article>
                            @if (! $loop->last)<div class="ed-news-list">@endif
                        @else
                            @include('theme::partials.news-row', ['p' => $p])
                            @if ($loop->last)</div>@endif
                        @endif
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    @if (! empty($prodi) && theme_option('show_programs', true))
        <section class="ed-section ed-section-programs">
            <div class="ed-wrap">
                <header class="ed-section-head">
                    <h2 class="ed-section-title">{{ __('siakad::siakad.situs.programs') }}</h2>
                    <p class="ed-section-lead">{{ __('siakad::siakad.situs.programs_lead') }}</p>
                </header>
                <ol class="ed-programs">
                    @foreach ($prodi as $p)
                        <li>
                            <span class="ed-programs-index" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="ed-programs-name">
                                <span class="ed-programs-label">{{ $p['label'] }}</span>
                                @if ($p['fakultas'] ?? null)<small>{{ $p['fakultas'] }}</small>@endif
                            </span>
                            @if ($p['akreditasi'])<span class="ed-programs-acc">{{ __('siakad::siakad.situs.accreditation', ['value' => $p['akreditasi']]) }}</span>@endif
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    @endif
@endsection
