<header class="ex-header">
    <div class="ex-util">
        <div class="ex-wrap ex-util-inner">
            <nav aria-label="{{ setting('general.identity.name') }}" class="ex-util-links">
                @isset($tautan)
                    <a href="{{ $tautan['pengumuman'] }}">{{ __('siakad::siakad.situs.announcements') }}</a>
                    <a href="{{ $tautan['kontak'] }}">{{ __('siakad::siakad.situs.contact') }}</a>
                @endisset
            </nav>
            <x-dk::locale-links class="ex-locales" />
        </div>
    </div>
    <div class="ex-wrap ex-header-inner">
        <a href="{{ $tautan['beranda'] ?? url('/') }}" class="ex-brand">
            @if ($logo = setting('branding.logos.logo_light') ?: setting('branding.logos.logo_dark'))
                <img src="{{ $logo }}" alt="" class="ex-logo">
            @else
                <span class="ex-mark" aria-hidden="true">{{ mb_substr((string) (setting('general.identity.short_name') ?: setting('general.identity.name')), 0, 1) }}</span>
            @endif
            <span class="ex-brand-name">{{ setting('general.identity.short_name') ?: setting('general.identity.name') }}</span>
        </a>

        <nav class="ex-nav" aria-label="{{ setting('general.identity.name') }}">
            <ul>
                @foreach (menu('header') as $item)
                    <li @class(['ex-has-sub' => ! empty($item['children'])])>
                        <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif @if ($item['target']) target="{{ $item['target'] }}" @endif>{{ $item['label'] }}</a>
                        @if (! empty($item['children']))
                            <ul class="ex-sub">
                                @foreach ($item['children'] as $child)
                                    <li><a href="{{ $child['url'] }}" @if ($child['active']) aria-current="page" @endif @if ($child['target']) target="{{ $child['target'] }}" @endif>{{ $child['label'] }}</a></li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="ex-header-end">
            @foreach (menu('header') as $item)
                @if (str_ends_with((string) parse_url($item['url'], PHP_URL_PATH), '/pmb'))
                    <a href="{{ $item['url'] }}" class="ex-btn ex-btn-accent ex-btn-sm">{{ $item['label'] }}</a>
                @endif
            @endforeach
            @isset($tautan)<a href="{{ $tautan['masuk'] }}" class="ex-btn ex-btn-dark ex-btn-sm">{{ __('siakad::siakad.situs.login') }}</a>@endisset
        </div>

        <details class="ex-menu">
            <summary aria-label="Menu">
                <svg class="ex-menu-open" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/></svg>
                <svg class="ex-menu-close" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/></svg>
            </summary>
            <div class="ex-menu-panel">
                <nav aria-label="{{ setting('general.identity.name') }}">
                    @foreach (menu('header') as $item)
                        <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif @if ($item['target']) target="{{ $item['target'] }}" @endif>{{ $item['label'] }}</a>
                        @foreach ($item['children'] ?? [] as $child)
                            <a href="{{ $child['url'] }}" class="ex-menu-child" @if ($child['active']) aria-current="page" @endif @if ($child['target']) target="{{ $child['target'] }}" @endif>{{ $child['label'] }}</a>
                        @endforeach
                    @endforeach
                </nav>
                <x-dk::locale-links class="ex-locales ex-locales-mobile" />
                @isset($tautan)
                    <a href="{{ $tautan['masuk'] }}" class="ex-btn ex-btn-primary ex-btn-block">{{ __('siakad::siakad.situs.login') }} <span class="ex-arrow" aria-hidden="true">→</span></a>
                @endisset
            </div>
        </details>
    </div>
</header>
