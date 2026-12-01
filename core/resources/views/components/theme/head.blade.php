{{--
    Put inside <head> of every theme layout:  <x-dk::theme.head :title="$title ?? null" />
    Renders meta tags, brand colours and fonts, language alternates and the
    site's custom CSS / head JS (Settings → Appearance → Custom code).
--}}
@props(['title' => null, 'description' => null])
@php
    $appName = (string) setting('general.identity.name', config('app.name'));
    $customCss = \Digitalku\Core\Theme\CustomCode::get('css');
    $customJsHead = \Digitalku\Core\Theme\CustomCode::get('js_head');
@endphp
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $title ? $title.' · '.$appName : $appName }}</title>
@if ($description)<meta name="description" content="{{ $description }}">@endif
@if ($favicon = setting('branding.logos.favicon'))<link rel="icon" href="{{ $favicon }}">@endif
<x-dk::brand-styles />
<x-dk::hreflang />
{{ $slot }}
@if ($customCss !== '')<style data-dk-custom-css>{!! str_ireplace('</style', '<\/style', $customCss) !!}</style>@endif
@if ($customJsHead !== ''){!! $customJsHead !!}@endif
