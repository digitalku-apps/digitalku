@if (theme_option('show_announcement_bar') && filled(theme_option('announcement')))
    <div class="cl-announcement" role="note">{{ theme_option('announcement') }}</div>
@endif
<div class="cl-topbar">
    <div class="cl-container cl-topbar-inner">
        <div class="cl-topbar-contact">
            @if ($phone = setting('general.identity.phone'))
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}"><svg class="cl-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1A17 17 0 0 1 3 4c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.3.2 2.5.6 3.6.1.3 0 .7-.2 1z"/></svg><span dir="ltr">{{ $phone }}</span></a>
            @endif
            @if ($email = setting('general.identity.email'))
                <a href="mailto:{{ $email }}"><svg class="cl-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4a2 2 0 0 1-2-2V6c0-1.1.9-2 2-2zm8 7 8-5H4zm0 2L4 8v10h16V8z"/></svg><span>{{ $email }}</span></a>
            @endif
        </div>
        <div class="cl-topbar-end">
            <x-dk::locale-links class="cl-locales" />
            @isset($tautan)
                <a href="{{ $tautan['masuk'] }}" class="cl-topbar-login"><svg class="cl-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10zm0 2c-3.3 0-10 1.7-10 5v3h20v-3c0-3.3-6.7-5-10-5z"/></svg>{{ __('siakad::siakad.situs.login') }}</a>
            @endisset
        </div>
    </div>
</div>
<header class="cl-header">
    <div class="cl-container cl-header-inner">
        <a href="{{ $tautan['beranda'] ?? url('/') }}" class="cl-brand">
            @include('theme::partials.crest')
            <span class="cl-brand-text">
                <span class="cl-brand-name">{{ setting('general.identity.name') }}</span>
                @if ($address = setting('general.identity.address'))<span class="cl-brand-sub">{{ $address }}</span>@endif
            </span>
        </a>
        <details class="cl-mobile-nav">
            <summary aria-label="{{ __('dk::ui.toggle_sidebar') }}"><span class="cl-burger" aria-hidden="true"><span></span><span></span><span></span></span></summary>
            <nav aria-label="{{ setting('general.identity.name') }}">
                <ul>
                    @foreach (menu('header') as $item)
                        <li>
                            <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif @if ($item['target']) target="{{ $item['target'] }}" @endif>{{ $item['label'] }}</a>
                            @if (! empty($item['children']))
                                <ul>
                                    @foreach ($item['children'] as $child)
                                        <li><a href="{{ $child['url'] }}" @if ($child['active']) aria-current="page" @endif @if ($child['target']) target="{{ $child['target'] }}" @endif>{{ $child['label'] }}</a></li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </nav>
        </details>
    </div>
    <nav class="cl-navbar" aria-label="{{ setting('general.identity.name') }}">
        <ul class="cl-container cl-nav">
            @foreach (menu('header') as $item)
                <li @class(['cl-has-sub' => ! empty($item['children'])])>
                    <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif @if ($item['target']) target="{{ $item['target'] }}" @endif>{{ $item['label'] }}</a>
                    @if (! empty($item['children']))
                        <ul class="cl-sub">
                            @foreach ($item['children'] as $child)
                                <li><a href="{{ $child['url'] }}" @if ($child['active']) aria-current="page" @endif @if ($child['target']) target="{{ $child['target'] }}" @endif>{{ $child['label'] }}</a></li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ul>
    </nav>
</header>
