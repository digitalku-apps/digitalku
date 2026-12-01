{{-- Branded notification email: logo or name, brand color buttons. No credit footer (spec 10: web pages only). --}}
@php
    $appName = (string) (setting('general.identity.name') ?: config('app.name'));
    $logo = setting('branding.logos.logo_light');
@endphp
<x-mail::layout>
<x-slot:header>
<tr>
<td class="header">
<a href="{{ url('/') }}" style="display: inline-block;">
@if ($logo)
<img src="{{ str_starts_with((string) $logo, 'http') ? $logo : url((string) $logo) }}" alt="{{ $appName }}" style="max-height: 48px;">
@else
{{ $appName }}
@endif
</a>
</td>
</tr>
</x-slot:header>

{!! $slot !!}

@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

<x-slot:footer>
<x-mail::footer>
© {{ date('Y') }} {{ $appName }}@if ($address = setting('general.identity.address')) · {{ $address }}@endif
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
