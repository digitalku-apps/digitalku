@extends(theme_layout($layout ?? null, 'page'))

@section('content')
    @include('theme::partials.page-head', [
        'narrow' => true,
        'eyebrow' => setting('general.identity.short_name') ?: setting('general.identity.name'),
        'heading' => $halaman['judul'],
        'meta' => ! empty($halaman['diperbarui']) ? __('siakad::siakad.situs.updated', ['date' => $halaman['diperbarui']]) : null,
    ])

    <div class="ad-wrap ad-narrow ad-article-wrap">
        <article class="ad-article-card">
            @if (! empty($halaman['gambar']))
                <figure class="ad-cover"><img src="{{ $halaman['gambar'] }}" alt="{{ $halaman['judul'] }}"></figure>
            @endif
            <div class="ad-article-body ad-prose">{{ $halaman['isi'] }}</div>
        </article>
    </div>

    @isset($tautan)
        <section class="ad-wrap ad-narrow ad-section">
            <div class="ad-related">
                <a href="{{ $tautan['pengumuman'] }}" class="ad-card ad-related-card">
                    <span class="ad-related-icon ad-related-icon-1" aria-hidden="true"><svg viewBox="0 0 24 24" width="22" height="22"><path d="M3 11v2a1 1 0 0 0 1 1h2l5 4V6L6 10H4a1 1 0 0 0-1 1Zm13.5 1a4.5 4.5 0 0 0-2.5-4v8a4.5 4.5 0 0 0 2.5-4Z" fill="currentColor"/></svg></span>
                    <span><strong>{{ __('siakad::siakad.situs.announcements') }}</strong><small>{{ __('siakad::siakad.situs.latest') }}</small></span>
                    <span class="ad-arrow" aria-hidden="true">→</span>
                </a>
                <a href="{{ $tautan['kontak'] }}" class="ad-card ad-related-card">
                    <span class="ad-related-icon ad-related-icon-2" aria-hidden="true"><svg viewBox="0 0 24 24" width="22" height="22"><path d="M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7Zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5Z" fill="currentColor"/></svg></span>
                    <span><strong>{{ __('siakad::siakad.situs.contact') }}</strong><small>{{ __('siakad::siakad.situs.contact_lead') }}</small></span>
                    <span class="ad-arrow" aria-hidden="true">→</span>
                </a>
            </div>
        </section>
    @endisset
@endsection
