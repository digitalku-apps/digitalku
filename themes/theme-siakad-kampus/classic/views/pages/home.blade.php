@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    <section @class(['classic-hero', 'classic-hero-gradient' => theme_option('hero_style') === 'gradient'])>
        <div class="classic-container">
            <h1>{{ theme_option('hero_title') ?: setting('general.identity.name') }}</h1>
            @if ($tagline ?? null)<p>{{ $tagline }}</p>@endif
        </div>
    </section>
    <section class="classic-container classic-section">
        @if ($intro ?? null)
            <p>{{ $intro }}</p>
        @endif
    </section>
@endsection
