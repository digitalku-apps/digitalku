@if (theme_option('show_announcement_bar') && filled(theme_option('announcement')))
    <div class="classic-announcement">{{ theme_option('announcement') }}</div>
@endif
<header class="classic-header">
    <div class="classic-container classic-header-inner">
        <a href="{{ url('/') }}" class="classic-brand">
            @if ($logo = setting('branding.logos.logo_light'))
                <img src="{{ $logo }}" alt="" class="classic-logo">
            @endif
            <span>{{ setting('general.identity.name') }}</span>
        </a>
        <nav class="classic-nav" aria-label="{{ setting('general.identity.name') }}">
            @foreach (menu('header') as $item)
                <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif @if ($item['target']) target="{{ $item['target'] }}" @endif>{{ $item['label'] }}</a>
            @endforeach
        </nav>
        <x-dk::locale-links class="classic-locales" />
    </div>
</header>
