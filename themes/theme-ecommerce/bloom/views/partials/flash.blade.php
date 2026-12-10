@if (session('status'))
    <p class="tk-alert tk-alert-ok" role="status">{{ session('status') }}</p>
@endif
@if ($errors->any())
    <div class="tk-alert tk-alert-error" role="alert"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif
