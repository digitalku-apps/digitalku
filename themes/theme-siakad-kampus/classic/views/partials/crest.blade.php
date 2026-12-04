@if ($logo = setting('branding.logos.logo_light'))
    <img src="{{ $logo }}" alt="" class="cl-crest-img">
@else
    <span class="cl-crest" aria-hidden="true">
        <svg viewBox="0 0 48 56" focusable="false"><path d="M24 2 45 9v17c0 14-9 23-21 28C12 49 3 40 3 26V9Z" fill="currentColor" stroke="var(--cl-gold)" stroke-width="2.5"/><path d="M24 7.5 40 13v13c0 11-7 18.5-16 22.5C15 44.5 8 37 8 26V13Z" fill="none" stroke="var(--cl-gold)" stroke-width=".8" opacity=".7"/></svg>
        <span class="cl-crest-text">{{ setting('general.identity.short_name') ?: collect(preg_split('/\s+/', trim((string) setting('general.identity.name'))))->filter()->take(3)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') }}</span>
    </span>
@endif
