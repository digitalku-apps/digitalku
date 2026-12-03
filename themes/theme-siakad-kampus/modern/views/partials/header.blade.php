<header class="m-header">
    <div class="m-wrap m-header-inner">
        <a href="{{ $tautan['beranda'] ?? url('/') }}" class="m-brand">
            @if ($logo = setting('branding.logos.logo_light') ?: setting('branding.logos.logo_dark'))
                <img src="{{ $logo }}" alt="" class="m-logo">
            @else
                <span class="m-mark" aria-hidden="true">{{ mb_substr((string) (setting('general.identity.short_name') ?: setting('general.identity.name')), 0, 1) }}</span>
            @endif
            <span class="m-brand-name">{{ setting('general.identity.short_name') ?: setting('general.identity.name') }}</span>
        </a>

        <nav class="m-nav" aria-label="{{ setting('general.identity.name') }}">
            <ul>
                @foreach (menu('header') as $item)
                    <li @class(['m-has-sub' => ! empty($item['children'])])>
                        <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif @if ($item['target']) target="{{ $item['target'] }}" @endif>{{ $item['label'] }}</a>
                        @if (! empty($item['children']))
                            <ul class="m-sub">
                                @foreach ($item['children'] as $child)
                                    <li><a href="{{ $child['url'] }}" @if ($child['active']) aria-current="page" @endif @if ($child['target']) target="{{ $child['target'] }}" @endif>{{ $child['label'] }}</a></li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="m-header-end">
            <x-dk::locale-links class="m-locales" />
            @isset($tautan)
                <a href="{{ $tautan['masuk'] }}" class="m-btn m-btn-dark m-btn-sm">
                    {{ __('siakad::siakad.situs.login') }}
                    <span class="m-arrow" aria-hidden="true">→</span>
                </a>
            @endisset
        </div>

        <details class="m-menu">
            <summary aria-label="Menu">
                <svg class="m-menu-open" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/></svg>
                <svg class="m-menu-close" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/></svg>
            </summary>
            <div class="m-menu-panel">
                <nav aria-label="{{ setting('general.identity.name') }}">
                    @foreach (menu('header') as $item)
                        <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif @if ($item['target']) target="{{ $item['target'] }}" @endif>{{ $item['label'] }}</a>
                        @foreach ($item['children'] ?? [] as $child)
                            <a href="{{ $child['url'] }}" class="m-menu-child" @if ($child['active']) aria-current="page" @endif @if ($child['target']) target="{{ $child['target'] }}" @endif>{{ $child['label'] }}</a>
                        @endforeach
                    @endforeach
                </nav>
                <x-dk::locale-links class="m-locales m-locales-mobile" />
                @isset($tautan)
                    <a href="{{ $tautan['masuk'] }}" class="m-btn m-btn-primary m-btn-block">{{ __('siakad::siakad.situs.login') }} <span class="m-arrow" aria-hidden="true">→</span></a>
                @endisset
            </div>
        </details>
    </div>
</header>
