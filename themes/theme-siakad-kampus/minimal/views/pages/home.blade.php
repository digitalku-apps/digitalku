@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    <section class="minimal-intro">
        <h1>{{ theme_option('hero_title') ?: setting('general.identity.name') }}</h1>
        <p>{{ __('siakad::siakad.situs.login_lead') }}</p>
        @isset($statistik)
            <dl class="minimal-figures">
                <div><dt>{{ __('siakad::siakad.situs.stat_students') }}</dt><dd>{{ number_format($statistik['mahasiswa'], 0, ',', '.') }}</dd></div>
                <div><dt>{{ __('siakad::siakad.situs.stat_lecturers') }}</dt><dd>{{ number_format($statistik['dosen'], 0, ',', '.') }}</dd></div>
                <div><dt>{{ __('siakad::siakad.situs.stat_programs') }}</dt><dd>{{ $statistik['prodi'] }}</dd></div>
            </dl>
        @endisset
    </section>

    <section class="minimal-section">
        <h2>{{ __('siakad::siakad.situs.latest') }}</h2>
        @forelse ($pengumuman ?? [] as $p)
            @include('theme::partials.news-row', ['p' => $p])
        @empty
            <p class="minimal-muted">{{ __('siakad::siakad.situs.empty') }}</p>
        @endforelse
        @isset($tautan)<p><a href="{{ $tautan['pengumuman'] }}" class="minimal-link">{{ __('siakad::siakad.situs.all') }} →</a></p>@endisset
    </section>

    @if (! empty($prodi) && theme_option('show_programs', true))
        <section class="minimal-section">
            <h2>{{ __('siakad::siakad.situs.programs') }}</h2>
            <ul class="minimal-programs">
                @foreach ($prodi as $p)
                    <li><span>{{ $p['label'] }}</span>@if ($p['akreditasi'])<small>{{ __('siakad::siakad.situs.accreditation', ['value' => $p['akreditasi']]) }}</small>@endif</li>
                @endforeach
            </ul>
        </section>
    @endif
@endsection
