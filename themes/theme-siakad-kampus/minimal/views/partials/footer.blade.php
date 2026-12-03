<footer class="ed-footer">
    <div class="ed-wrap">
        <div class="ed-footer-grid">
            <div class="ed-footer-id">
                <p class="ed-footer-name">{{ setting('general.identity.name') }}</p>
                @if ($address = setting('general.identity.address'))<p class="ed-footer-address">{{ $address }}</p>@endif
            </div>
            <ul class="ed-footer-contact">
                @if ($phone = setting('general.identity.phone'))<li><span class="ed-eyebrow">{{ __('siakad::siakad.situs.phone') }}</span> <a href="tel:{{ $phone }}" dir="ltr">{{ $phone }}</a></li>@endif
                @if ($email = setting('general.identity.email'))<li><span class="ed-eyebrow">{{ __('siakad::siakad.situs.email') }}</span> <a href="mailto:{{ $email }}">{{ $email }}</a></li>@endif
            </ul>
            @if (count(menu('footer')))
                <nav class="ed-footer-nav" aria-label="{{ setting('general.identity.name') }}">
                    @foreach (menu('footer') as $item)
                        <a href="{{ $item['url'] }}" @if ($item['target']) target="{{ $item['target'] }}" @endif>{{ $item['label'] }}</a>
                    @endforeach
                </nav>
            @endif
        </div>
        <div class="ed-footer-base">
            <p class="ed-copy">© {{ date('Y') }} {{ setting('general.identity.short_name') ?: setting('general.identity.name') }}</p>
            <x-dk::credit class="ed-credit" />
        </div>
    </div>
</footer>
