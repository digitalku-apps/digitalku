<section class="m-page-head">
    <span class="m-blob m-blob-a" aria-hidden="true"></span>
    <span class="m-blob m-blob-b" aria-hidden="true"></span>
    <div @class(['m-wrap', 'm-page-head-inner', 'm-narrow' => $narrow ?? false])>
        @if (! empty($back))
            <a href="{{ $back['url'] }}" class="m-back"><span class="m-arrow" aria-hidden="true">←</span> {{ $back['label'] }}</a>
        @elseif (! empty($eyebrow))
            <p class="m-eyebrow">{{ $eyebrow }}</p>
        @endif
        <h1>{{ $heading }}</h1>
        @if (! empty($lead))<p class="m-page-lead">{{ $lead }}</p>@endif
        @if (! empty($meta))<p class="m-page-meta">{{ $meta }}</p>@endif
    </div>
</section>
