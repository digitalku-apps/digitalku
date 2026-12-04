{{-- Inner page title band with breadcrumb. Expects $heading, optional $crumbs (list of [label, url]) and $meta. --}}
<section class="cl-page-head">
    <div class="cl-container">
        <nav class="cl-breadcrumb">
            <ol>
                <li><a href="{{ $tautan['beranda'] ?? url('/') }}">{{ __('dk::ui.home') }}</a></li>
                @foreach ($crumbs ?? [] as $crumb)
                    <li><span class="cl-sep cl-arrow" aria-hidden="true">›</span><a href="{{ $crumb[1] }}">{{ $crumb[0] }}</a></li>
                @endforeach
                <li><span class="cl-sep cl-arrow" aria-hidden="true">›</span><span aria-current="page">{{ $heading }}</span></li>
            </ol>
        </nav>
        <h1>{{ $heading }}</h1>
        @if (! empty($meta))<p class="cl-page-meta">{{ $meta }}</p>@endif
    </div>
</section>
