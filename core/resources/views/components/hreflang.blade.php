{{-- <head> alternates for SEO; the default language is also x-default. --}}
@foreach (\Digitalku\Core\Localization\Locales::active() as $code)
    <link rel="alternate" hreflang="{{ $code }}" href="{{ \Digitalku\Core\Localization\Locales::url($code) }}">
@endforeach
<link rel="alternate" hreflang="x-default" href="{{ \Digitalku\Core\Localization\Locales::url(\Digitalku\Core\Localization\Locales::default()) }}">
