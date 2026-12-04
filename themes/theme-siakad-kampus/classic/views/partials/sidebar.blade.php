{{-- Inner page sidebar. Optional: $sideNews (list of announcement items), $sideNewsTitle, $hideContact. --}}
<aside class="cl-sidebar">
    @if (! empty($sideNews))
        <section class="cl-side-box">
            <h2 class="cl-side-title">{{ $sideNewsTitle ?? __('siakad::siakad.situs.latest') }}</h2>
            <ul class="cl-side-news">
                @foreach ($sideNews as $s)
                    <li>
                        <a href="{{ $s['url'] }}">{{ $s['judul'] }}</a>
                        <time datetime="{{ $s['tanggal_iso'] }}">{{ $s['tanggal'] }}</time>
                    </li>
                @endforeach
            </ul>
            @isset($tautan)<a href="{{ $tautan['pengumuman'] }}" class="cl-more">{{ __('siakad::siakad.situs.all') }} <span class="cl-arrow" aria-hidden="true">→</span></a>@endisset
        </section>
    @endif

    @isset($tautan)
        <section class="cl-side-box cl-side-login">
            <h2 class="cl-side-title">{{ __('siakad::siakad.situs.login') }}</h2>
            <p>{{ __('siakad::siakad.situs.login_lead') }}</p>
            <a href="{{ $tautan['masuk'] }}" class="cl-btn cl-btn-gold">{{ __('siakad::siakad.situs.login') }}</a>
        </section>
    @endisset

    @if (empty($hideContact))
        <section class="cl-side-box">
            <h2 class="cl-side-title">{{ __('siakad::siakad.situs.contact') }}</h2>
            <ul class="cl-side-contact">
                @if ($address = setting('general.identity.address'))<li><span>{{ __('siakad::siakad.situs.address') }}</span>{{ $address }}</li>@endif
                @if ($phone = setting('general.identity.phone'))<li><span>{{ __('siakad::siakad.situs.phone') }}</span><a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" dir="ltr">{{ $phone }}</a></li>@endif
                @if ($email = setting('general.identity.email'))<li><span>{{ __('siakad::siakad.situs.email') }}</span><a href="mailto:{{ $email }}">{{ $email }}</a></li>@endif
            </ul>
            @isset($tautan)<a href="{{ $tautan['kontak'] }}" class="cl-more">{{ __('siakad::siakad.situs.contact') }} <span class="cl-arrow" aria-hidden="true">→</span></a>@endisset
        </section>
    @endif
</aside>
