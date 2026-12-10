<section class="ad-page-head">
    <span class="ad-blob ad-blob-a" aria-hidden="true"></span>
    <span class="ad-blob ad-blob-b" aria-hidden="true"></span>
    <div @class(['ad-wrap', 'ad-page-head-inner', 'ad-narrow' => $narrow ?? false])>
        @if (! empty($back))
            <a href="{{ $back['url'] }}" class="ad-back"><span class="ad-arrow" aria-hidden="true">←</span> {{ $back['label'] }}</a>
        @elseif (! empty($eyebrow))
            <p class="ad-eyebrow">{{ $eyebrow }}</p>
        @endif
        <h1>{{ $heading }}</h1>
        @if (! empty($lead))<p class="ad-page-lead">{{ $lead }}</p>@endif
        @if (! empty($meta))<p class="ad-page-meta">{{ $meta }}</p>@endif
    </div>
</section>
