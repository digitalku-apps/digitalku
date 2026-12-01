@extends(theme_layout($layout ?? null, 'home'))
@section('content')<h1>Aurora home {{ theme_option('hero_style') }}</h1><a href="{{ asset_theme('css/aurora.css') }}">css</a>@foreach (menu('header') as $item)<a class="menu" href="{{ $item['url'] }}">{{ $item['label'] }}</a>@endforeach @endsection
