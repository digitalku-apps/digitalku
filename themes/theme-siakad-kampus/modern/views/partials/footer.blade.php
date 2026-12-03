<footer class="modern-footer">
    <div class="modern-wrap modern-footer-grid">
        <div>
            <strong class="modern-footer-name">{{ setting('general.identity.name') }}</strong>
            @if ($address = setting('general.identity.address'))<p>{{ $address }}</p>@endif
        </div>
        @if (setting('general.identity.phone') || setting('general.identity.email'))
        <div>
            <strong>{{ __('siakad::siakad.situs.contact') }}</strong>
            @if ($phone = setting('general.identity.phone'))<p>{{ $phone }}</p>@endif
            @if ($email = setting('general.identity.email'))<p><a href="mailto:{{ $email }}">{{ $email }}</a></p>@endif
        </div>
        @endif
        <nav class="modern-footer-nav">
            @foreach (menu('footer') as $item)
                <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
            @endforeach
        </nav>
    </div>
    <div class="modern-wrap modern-footer-bottom">
        <span>© {{ date('Y') }} {{ setting('general.identity.name') }}</span>
        <x-dk::credit class="modern-credit" />
    </div>
</footer>
