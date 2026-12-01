@props(['name', 'class' => 'size-5'])
@php
    try {
        $svg = svg('lucide-'.$name, $class, ['aria-hidden' => 'true']);
    } catch (\BladeUI\Icons\Exceptions\SvgNotFound) {
        $svg = svg('lucide-circle', $class, ['aria-hidden' => 'true']);
    }
@endphp
{!! $svg->toHtml() !!}
