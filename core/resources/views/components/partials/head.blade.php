@props(['title' => null])
@php
    $appName = (string) setting('general.identity.name', config('app.name'));
    $themeMode = (string) preference('branding.colors.mode', default: 'system');
@endphp
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="dk-upload" content="{{ \Digitalku\Core\Support\UploadLimit::bytes() }}"
      data-too-big="{{ __('dk::ui.upload.too_big', ['max' => \Digitalku\Core\Support\UploadLimit::label()]) }}" data-failed="{{ __('dk::ui.upload.failed', ['max' => \Digitalku\Core\Support\UploadLimit::label()]) }}">
<meta name="dk-error" content="{{ __('dk::ui.error.support', ['email' => config('dk.support.email')]) }}" data-debug="{{ config('app.debug') ? '1' : '0' }}">
<title>{{ $title ? $title.' · '.$appName : $appName }}</title>
@if ($favicon = setting('branding.logos.favicon'))<link rel="icon" href="{{ $favicon }}">@endif
<x-dk::brand-styles />
<script>
    (() => {
        let mode = @js($themeMode);
        @guest try { mode = localStorage.getItem('dk-theme') ?? mode; } catch (e) {} @endguest
        const dark = mode === 'dark' || (mode === 'system' && matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.classList.toggle('dark', dark);
        document.documentElement.dataset.theme = mode;
    })();
    window.dk = Object.assign(window.dk || {}, {
        @auth themeUrl: @js(route('dk.admin.preferences.theme')), @endauth
        i18n: { confirm: { title: @js(__('dk::ui.are_you_sure')), confirm: @js(__('dk::ui.confirm')), cancel: @js(__('dk::ui.cancel')) } },
    });
</script>
@vite(config('dk.assets.vite'))
@livewireStyles
