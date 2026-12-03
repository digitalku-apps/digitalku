<footer class="m-footer">
    <div class="m-wrap m-footer-grid">
        <div class="m-footer-about">
            <a href="{{ $tautan['beranda'] ?? url('/') }}" class="m-brand m-brand-light">
                <span class="m-mark" aria-hidden="true">{{ mb_substr((string) (setting('general.identity.short_name') ?: setting('general.identity.name')), 0, 1) }}</span>
                <span class="m-brand-name">{{ setting('general.identity.short_name') ?: setting('general.identity.name') }}</span>
            </a>
            <p class="m-footer-name">{{ setting('general.identity.name') }}</p>
            @if ($address = setting('general.identity.address'))<p class="m-footer-address">{{ $address }}</p>@endif
        </div>

        <nav class="m-footer-col" aria-label="{{ setting('general.identity.name') }}">
            <h2>{{ setting('general.identity.short_name') ?: setting('general.identity.name') }}</h2>
            <ul>
                @foreach (menu('footer') as $item)
                    <li><a href="{{ $item['url'] }}" @if ($item['target']) target="{{ $item['target'] }}" @endif>{{ $item['label'] }}</a></li>
                @endforeach
                @isset($tautan)
                    <li><a href="{{ $tautan['pengumuman'] }}">{{ __('siakad::siakad.situs.announcements') }}</a></li>
                    <li><a href="{{ $tautan['masuk'] }}">{{ __('siakad::siakad.situs.login') }}</a></li>
                @endisset
            </ul>
        </nav>

        <div class="m-footer-col">
            <h2>{{ __('siakad::siakad.situs.contact') }}</h2>
            <ul>
                @if ($phone = setting('general.identity.phone'))<li><a href="tel:{{ $phone }}" dir="ltr">{{ $phone }}</a></li>@endif
                @if ($email = setting('general.identity.email'))<li><a href="mailto:{{ $email }}">{{ $email }}</a></li>@endif
                @isset($tautan)<li><a href="{{ $tautan['kontak'] }}" class="m-link-arrow">{{ __('siakad::siakad.situs.contact_lead') }} <span class="m-arrow" aria-hidden="true">→</span></a></li>@endisset
            </ul>
        </div>
    </div>
    <div class="m-wrap m-footer-bottom">
        <span>© {{ date('Y') }} {{ setting('general.identity.name') }}</span>
        <x-dk::locale-links class="m-locales m-locales-footer" />
        <x-dk::credit class="m-credit" />
    </div>
</footer>
