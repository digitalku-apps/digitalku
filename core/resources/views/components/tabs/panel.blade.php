@props(['name'])
<div x-show="active === @js($name)" role="tabpanel" {{ $attributes }}>{{ $slot }}</div>
