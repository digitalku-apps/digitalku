<header class="modern-header">
    <div class="modern-wrap modern-header-inner">
        <a href="{{ $tautan['beranda'] ?? url('/') }}" class="modern-brand">
            @if ($logo = setting('branding.logos.logo_dark') ?: setting('branding.logos.logo_light'))
                <img src="{{ $logo }}" alt="" class="modern-logo">
            @else
                <span class="modern-mark">{{ mb_substr((string) (setting('general.identity.short_name') ?: setting('general.identity.name')), 0, 1) }}</span>
            @endif
            <span>{{ setting('general.identity.short_name') ?: setting('general.identity.name') }}</span>
        </a>
        <nav class="modern-nav" aria-label="{{ setting('general.identity.name') }}">
            @foreach (menu('header') as $item)
                <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif @if ($item['target']) target="{{ $item['target'] }}" @endif>{{ $item['label'] }}</a>
            @endforeach
        </nav>
        <x-dk::locale-links class="modern-locales" />
        @isset($tautan)<a href="{{ $tautan['masuk'] }}" class="modern-btn modern-btn-sm">{{ __('siakad::siakad.situs.login') }}</a>@endisset
    </div>
</header>
