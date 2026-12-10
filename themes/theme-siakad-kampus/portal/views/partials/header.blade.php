<header class="pt-header">
    <div class="pt-topbar">
        <div class="pt-wrap pt-topbar-inner">
            <span class="pt-topbar-name">{{ setting('general.identity.name') }}</span>
            <div class="pt-topbar-end">
                @if ($phone = setting('general.identity.phone'))<a href="tel:{{ $phone }}" dir="ltr">{{ $phone }}</a>@endif
                <x-dk::locale-links class="pt-locales" />
                @isset($tautan)<a href="{{ $tautan['masuk'] }}" class="pt-topbar-login">{{ __('siakad::siakad.situs.login') }}</a>@endisset
            </div>
        </div>
    </div>
    <div class="pt-wrap pt-header-inner">
        <a href="{{ $tautan['beranda'] ?? url('/') }}" class="pt-brand">
            @if ($logo = setting('branding.logos.logo_light') ?: setting('branding.logos.logo_dark'))
                <img src="{{ $logo }}" alt="" class="pt-logo">
            @else
                <span class="pt-mark" aria-hidden="true">{{ mb_substr((string) (setting('general.identity.short_name') ?: setting('general.identity.name')), 0, 1) }}</span>
            @endif
            <span class="pt-brand-name">{{ setting('general.identity.short_name') ?: setting('general.identity.name') }}</span>
        </a>

        <nav class="pt-nav" aria-label="{{ setting('general.identity.name') }}">
            <ul>
                @foreach (menu('header') as $item)
                    <li @class(['pt-has-sub' => ! empty($item['children'])])>
                        <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif @if ($item['target']) target="{{ $item['target'] }}" @endif>{{ $item['label'] }}</a>
                        @if (! empty($item['children']))
                            <ul class="pt-sub">
                                @foreach ($item['children'] as $child)
                                    <li><a href="{{ $child['url'] }}" @if ($child['active']) aria-current="page" @endif @if ($child['target']) target="{{ $child['target'] }}" @endif>{{ $child['label'] }}</a></li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            </ul>
        </nav>

        <details class="pt-menu">
            <summary aria-label="Menu">
                <svg class="pt-menu-open" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/></svg>
                <svg class="pt-menu-close" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/></svg>
            </summary>
            <div class="pt-menu-panel">
                <nav aria-label="{{ setting('general.identity.name') }}">
                    @foreach (menu('header') as $item)
                        <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif @if ($item['target']) target="{{ $item['target'] }}" @endif>{{ $item['label'] }}</a>
                        @foreach ($item['children'] ?? [] as $child)
                            <a href="{{ $child['url'] }}" class="pt-menu-child" @if ($child['active']) aria-current="page" @endif @if ($child['target']) target="{{ $child['target'] }}" @endif>{{ $child['label'] }}</a>
                        @endforeach
                    @endforeach
                </nav>
                <x-dk::locale-links class="pt-locales pt-locales-mobile" />
                @isset($tautan)
                    <a href="{{ $tautan['masuk'] }}" class="pt-btn pt-btn-primary pt-btn-block">{{ __('siakad::siakad.situs.login') }} <span class="pt-arrow" aria-hidden="true">→</span></a>
                @endisset
            </div>
        </details>
    </div>
</header>
