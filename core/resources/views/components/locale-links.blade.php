{{-- Frontend language links (for themes): same page in each active language. --}}
@php $current = app()->getLocale(); @endphp
<nav {{ $attributes->class('flex flex-wrap items-center gap-2 text-sm') }} aria-label="{{ __('dk::ui.language') }}">
    @foreach (\Digitalku\Core\Localization\Locales::active() as $code)
        <a href="{{ \Digitalku\Core\Localization\Locales::url($code) }}" hreflang="{{ $code }}" lang="{{ $code }}"
           @if ($code === $current) aria-current="true" @endif
           @class(['font-semibold' => $code === $current])>{{ \Digitalku\Core\Localization\Locales::native($code) }}</a>
    @endforeach
</nav>
