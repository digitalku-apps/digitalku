<article class="pt-card pt-news-card">
    <a href="{{ $p['url'] }}" class="pt-thumb" tabindex="-1" aria-hidden="true">
        @if ($p['gambar'] ?? null)
            <img src="{{ $p['gambar'] }}" alt="" loading="lazy">
        @else
            <span class="pt-thumb-ph">
                <svg viewBox="0 0 24 24" width="40" height="40" aria-hidden="true"><path d="M3 11v2a1 1 0 0 0 1 1h2l5 4V6L6 10H4a1 1 0 0 0-1 1Zm13.5 1a4.5 4.5 0 0 0-2.5-4v8a4.5 4.5 0 0 0 2.5-4ZM14 3.2v2.1a7 7 0 0 1 0 13.4v2.1a9 9 0 0 0 0-17.6Z" fill="currentColor"/></svg>
            </span>
        @endif
    </a>
    <div class="pt-card-body">
        <div class="pt-card-meta">
            <time class="pt-chip" datetime="{{ $p['tanggal_iso'] }}">{{ $p['tanggal'] }}</time>
            @if ($p['lampiran'] ?? null)
                <span class="pt-chip pt-chip-accent" title="{{ __('siakad::siakad.situs.attachment') }}">
                    <svg viewBox="0 0 24 24" width="13" height="13" aria-hidden="true"><path d="M16.5 6.5 8.4 14.6a2 2 0 1 0 2.8 2.8l8.1-8.1a4 4 0 0 0-5.7-5.7L5.5 11.7a6 6 0 0 0 8.5 8.5l6.4-6.4" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round"/></svg>
                    <span class="pt-sr">{{ __('siakad::siakad.situs.attachment') }}</span>
                </span>
            @endif
        </div>
        <h3><a href="{{ $p['url'] }}" class="pt-stretched">{{ $p['judul'] }}</a></h3>
        <p>{{ $p['ringkas'] }}</p>
        <span class="pt-more" aria-hidden="true">{{ __('siakad::siakad.situs.read_more') }} <span class="pt-arrow">→</span></span>
    </div>
</article>
