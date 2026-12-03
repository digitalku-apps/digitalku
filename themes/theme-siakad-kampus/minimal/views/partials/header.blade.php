<header class="minimal-header">
    <a href="{{ $tautan['beranda'] ?? url('/') }}" class="minimal-brand">
        @if ($logo = setting('branding.logos.logo_light'))<img src="{{ $logo }}" alt="" class="minimal-logo">@endif
        <span>{{ setting('general.identity.name') }}</span>
    </a>
    <nav class="minimal-nav" aria-label="{{ setting('general.identity.name') }}">
        @foreach (menu('header') as $item)
            <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif @if ($item['target']) target="{{ $item['target'] }}" @endif>{{ $item['label'] }}</a>
        @endforeach
        @isset($tautan)<a href="{{ $tautan['masuk'] }}">{{ __('siakad::siakad.situs.login') }}</a>@endisset
    </nav>
    <x-dk::locale-links class="minimal-locales" />
</header>
