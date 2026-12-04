<footer class="cl-footer">
    <div class="cl-container cl-footer-grid">
        <div class="cl-footer-id">
            <div class="cl-footer-brand">
                @include('theme::partials.crest')
                <strong>{{ setting('general.identity.name') }}</strong>
            </div>
            @if ($address = setting('general.identity.address'))
                <p class="cl-footer-address">{{ $address }}</p>
            @endif
        </div>
        <div>
            <h2 class="cl-footer-title">{{ __('siakad::siakad.situs.contact') }}</h2>
            <ul class="cl-footer-list">
                @if ($phone = setting('general.identity.phone'))
                    <li><span class="cl-footer-label">{{ __('siakad::siakad.situs.phone') }}</span><a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" dir="ltr">{{ $phone }}</a></li>
                @endif
                @if ($email = setting('general.identity.email'))
                    <li><span class="cl-footer-label">{{ __('siakad::siakad.situs.email') }}</span><a href="mailto:{{ $email }}">{{ $email }}</a></li>
                @endif
                @isset($tautan)
                    <li><a href="{{ $tautan['kontak'] }}" class="cl-footer-more">{{ __('siakad::siakad.situs.contact_lead') }} <span class="cl-arrow" aria-hidden="true">→</span></a></li>
                @endisset
            </ul>
        </div>
        <nav aria-label="{{ setting('general.identity.name') }}">
            <h2 class="cl-footer-title">{{ __('siakad::siakad.situs.about') }}</h2>
            <ul class="cl-footer-list">
                @foreach (menu('header') as $item)
                    <li><a href="{{ $item['url'] }}" @if ($item['target']) target="{{ $item['target'] }}" @endif>{{ $item['label'] }}</a></li>
                @endforeach
            </ul>
        </nav>
        @if (! empty(menu('footer')) || isset($tautan))
            <nav aria-label="{{ __('siakad::siakad.situs.login') }}">
                <h2 class="cl-footer-title">{{ __('siakad::siakad.situs.login') }}</h2>
                <ul class="cl-footer-list">
                    @isset($tautan)
                        <li><a href="{{ $tautan['masuk'] }}">{{ __('siakad::siakad.situs.login') }}</a></li>
                        <li><a href="{{ $tautan['pengumuman'] }}">{{ __('siakad::siakad.situs.announcements') }}</a></li>
                    @endisset
                    @foreach (menu('footer') as $item)
                        <li><a href="{{ $item['url'] }}" @if ($item['target']) target="{{ $item['target'] }}" @endif>{{ $item['label'] }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif
    </div>
    <div class="cl-footer-bottom">
        <div class="cl-container cl-footer-bottom-inner">
            <p>&copy; {{ now()->year }} {{ setting('general.identity.name') }}</p>
            <x-dk::credit class="cl-credit" />
        </div>
    </div>
</footer>
