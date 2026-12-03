<header class="ed-header">
    <div class="ed-topbar">
        <div class="ed-wrap ed-topbar-inner">
            <x-dk::locale-links class="ed-locales" />
            @isset($tautan)<a href="{{ $tautan['masuk'] }}" class="ed-signin">{{ __('siakad::siakad.situs.login') }} <span class="ed-arrow" aria-hidden="true">→</span></a>@endisset
        </div>
    </div>
    <div class="ed-wrap ed-header-inner">
        <a href="{{ $tautan['beranda'] ?? url('/') }}" class="ed-brand">
            @if ($logo = setting('branding.logos.logo_light'))<img src="{{ $logo }}" alt="" class="ed-logo">@endif
            <span class="ed-brand-name">{{ setting('general.identity.name') }}</span>
        </a>
        <nav class="ed-nav ed-nav-desktop" aria-label="{{ setting('general.identity.name') }}">
            @foreach (menu('header') as $item)
                <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif @if ($item['target']) target="{{ $item['target'] }}" @endif>{{ $item['label'] }}</a>
            @endforeach
        </nav>
        <details class="ed-menu">
            <summary aria-label="{{ __('dk::ui.toggle_sidebar') }}"><span class="ed-burger" aria-hidden="true"></span></summary>
            <nav class="ed-nav ed-nav-mobile" aria-label="{{ setting('general.identity.name') }}">
                @foreach (menu('header') as $item)
                    <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif @if ($item['target']) target="{{ $item['target'] }}" @endif>{{ $item['label'] }}</a>
                @endforeach
            </nav>
        </details>
    </div>
</header>
