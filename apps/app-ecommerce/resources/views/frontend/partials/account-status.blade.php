{{-- Flash status + validation errors for account pages. $bag: error bag name (default). --}}
@if (session('status'))
    <p role="status" data-akun-status>{{ session('status') }}</p>
@endif
@php($bagErrors = $errors->getBag($bag ?? 'default'))
@if ($bagErrors->any())
    <div role="alert" data-akun-errors><ul>@foreach ($bagErrors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif
