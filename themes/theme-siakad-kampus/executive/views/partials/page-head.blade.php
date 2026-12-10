<section class="ex-page-head">
    <span class="ex-blob ex-blob-a" aria-hidden="true"></span>
    <span class="ex-blob ex-blob-b" aria-hidden="true"></span>
    <div @class(['ex-wrap', 'ex-page-head-inner', 'ex-narrow' => $narrow ?? false])>
        @if (! empty($back))
            <a href="{{ $back['url'] }}" class="ex-back"><span class="ex-arrow" aria-hidden="true">←</span> {{ $back['label'] }}</a>
        @elseif (! empty($eyebrow))
            <p class="ex-eyebrow">{{ $eyebrow }}</p>
        @endif
        <h1>{{ $heading }}</h1>
        @if (! empty($lead))<p class="ex-page-lead">{{ $lead }}</p>@endif
        @if (! empty($meta))<p class="ex-page-meta">{{ $meta }}</p>@endif
    </div>
</section>
