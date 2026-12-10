<section class="pt-page-head">
    <span class="pt-blob pt-blob-a" aria-hidden="true"></span>
    <span class="pt-blob pt-blob-b" aria-hidden="true"></span>
    <div @class(['pt-wrap', 'pt-page-head-inner', 'pt-narrow' => $narrow ?? false])>
        @if (! empty($back))
            <a href="{{ $back['url'] }}" class="pt-back"><span class="pt-arrow" aria-hidden="true">←</span> {{ $back['label'] }}</a>
        @elseif (! empty($eyebrow))
            <p class="pt-eyebrow">{{ $eyebrow }}</p>
        @endif
        <h1>{{ $heading }}</h1>
        @if (! empty($lead))<p class="pt-page-lead">{{ $lead }}</p>@endif
        @if (! empty($meta))<p class="pt-page-meta">{{ $meta }}</p>@endif
    </div>
</section>
