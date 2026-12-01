{{-- Settings → Language: warn when an RTL language is active but the frontend theme has no RTL support (spec 06). --}}
@php
    $theme = app(\Digitalku\Core\Theme\ThemeManager::class);
    $active = $theme->activeName() !== null ? $theme->find($theme->activeName()) : null;
    $rtl = array_values(array_filter((array) ($state['active'] ?? []), fn ($code) => \Digitalku\Core\Localization\Locales::isRtl((string) $code)));
@endphp
@if ($active !== null && ! $active->rtl && $rtl !== [])
    <x-dk::alert variant="warning" icon="triangle-alert">
        {{ __('dk::theme.rtl_warning', ['theme' => $active->title->resolve(), 'languages' => implode(', ', array_map(\Digitalku\Core\Localization\Locales::native(...), $rtl))]) }}
    </x-dk::alert>
@endif
