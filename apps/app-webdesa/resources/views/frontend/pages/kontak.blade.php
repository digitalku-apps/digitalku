{{-- Fallback contact page (theme contract: theme::pages.kontak). Vars: $kontak {alamat, telepon, email, jam_layanan}, $peta (Google Maps/OSM embed URL or null),
     $bisa_kirim (office e-mail set), $aksi (POST: nama, email, subjek, pesan; keep the hidden "situs_web" spam trap). --}}
@extends(theme_layout($layout ?? null, 'kontak'))

@section('content')
    <h1>{{ __('desa::desa.situs.menu_kontak') }}</h1>
    <dl data-kontak class="fb-contact">
        @if ($kontak['alamat'])<div class="fb-contact-item"><dt class="fb-meta">{{ __('desa::desa.kontak.alamat') }}</dt><dd>{{ $kontak['alamat'] }}</dd></div>@endif
        @if ($kontak['telepon'])<div class="fb-contact-item"><dt class="fb-meta">{{ __('desa::desa.kontak.telepon') }}</dt><dd dir="ltr"><a href="tel:{{ preg_replace('/[^0-9+]/', '', $kontak['telepon']) }}">{{ $kontak['telepon'] }}</a></dd></div>@endif
        @if ($kontak['email'])<div class="fb-contact-item"><dt class="fb-meta">{{ __('desa::desa.kontak.email') }}</dt><dd><a href="mailto:{{ $kontak['email'] }}">{{ $kontak['email'] }}</a></dd></div>@endif
        @if ($kontak['jam_layanan'])<div class="fb-contact-item"><dt class="fb-meta">{{ __('desa::desa.kontak.jam_layanan') }}</dt><dd>{{ $kontak['jam_layanan'] }}</dd></div>@endif
    </dl>
    @if (! array_filter($kontak) && ! $peta && ! $bisa_kirim)
        <p class="fb-meta" data-kontak-kosong>{{ __('desa::desa.kontak.kosong') }}</p>
    @endif
    @if ($peta)
        <iframe src="{{ $peta }}" title="{{ __('desa::desa.kontak.peta') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" style="inline-size:100%;block-size:320px;border:0;margin-block:1rem" data-kontak-peta></iframe>
    @endif

    @if ($bisa_kirim)
        <h2>{{ __('desa::desa.kontak.kirim_pesan') }}</h2>
        @if (session('status'))<p role="status" data-kontak-terkirim>{{ session('status') }}</p>@endif
        @if ($errors->any())<div role="alert" style="color:#b91c1c">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
        <form method="post" action="{{ $aksi }}" data-form-kontak style="display:grid;gap:.75rem;max-inline-size:40rem">
            @csrf
            <label>{{ __('desa::desa.kontak.nama') }}<input name="nama" value="{{ old('nama') }}" required maxlength="100" style="display:block;inline-size:100%"></label>
            <label>{{ __('desa::desa.kontak.email') }}<input type="email" name="email" value="{{ old('email') }}" required maxlength="150" style="display:block;inline-size:100%"></label>
            <label>{{ __('desa::desa.kontak.subjek') }}<input name="subjek" value="{{ old('subjek') }}" required maxlength="150" style="display:block;inline-size:100%"></label>
            <label>{{ __('desa::desa.kontak.pesan') }}<textarea name="pesan" rows="6" required minlength="10" maxlength="5000" style="display:block;inline-size:100%">{{ old('pesan') }}</textarea></label>
            <div style="position:absolute;inset-inline-start:-9999px" aria-hidden="true"><input type="text" name="situs_web" tabindex="-1" autocomplete="off"></div>
            <button type="submit">{{ __('desa::desa.kontak.kirim') }}</button>
        </form>
    @endif
@endsection
