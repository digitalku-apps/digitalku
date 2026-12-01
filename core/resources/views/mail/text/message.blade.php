<x-mail::layout>
<x-slot:header>
{{ setting('general.identity.name') ?: config('app.name') }}
</x-slot:header>

{!! $slot !!}

@isset($subcopy)
<x-slot:subcopy>
{!! $subcopy !!}
</x-slot:subcopy>
@endisset

<x-slot:footer>
© {{ date('Y') }} {{ setting('general.identity.name') ?: config('app.name') }}
</x-slot:footer>
</x-mail::layout>
