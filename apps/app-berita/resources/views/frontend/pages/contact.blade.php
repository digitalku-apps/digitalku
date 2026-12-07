{{-- Fallback contact page (theme contract: theme::pages.contact). Vars: $kontak {alamat, telepon, email}, $aksi (POST URL).
     Keep the hidden "situs_web" field (spam trap). --}}
@extends(theme_layout($layout ?? null, 'contact'))

@section('content')
    <h1>{{ __('news::news.kontak.title') }}</h1>
    @if ($kontak['alamat'])<p>{{ $kontak['alamat'] }}</p>@endif
    @if ($kontak['telepon'])<p dir="ltr">{{ $kontak['telepon'] }}</p>@endif
    @if ($kontak['email'])<p><a href="mailto:{{ $kontak['email'] }}">{{ $kontak['email'] }}</a></p>@endif
    @if (session('status'))<p role="status">{{ session('status') }}</p>@endif
    @if ($errors->any())<div role="alert">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
    <form method="post" action="{{ $aksi }}" data-form-kontak>
        @csrf
        <p><label>{{ __('news::news.kontak.nama') }} <input name="nama" value="{{ old('nama') }}" required maxlength="100"></label></p>
        <p><label>{{ __('news::news.kontak.email') }} <input type="email" name="email" value="{{ old('email') }}" required maxlength="150"></label></p>
        <p><label>{{ __('news::news.kontak.subjek') }} <input name="subjek" value="{{ old('subjek') }}" required maxlength="150"></label></p>
        <p><label>{{ __('news::news.kontak.pesan') }} <textarea name="pesan" rows="6" required minlength="10" maxlength="5000">{{ old('pesan') }}</textarea></label></p>
        <p style="position:absolute;inset-inline-start:-9999px" aria-hidden="true"><label>Website <input name="situs_web" tabindex="-1" autocomplete="off"></label></p>
        <button type="submit">{{ __('news::news.kontak.kirim') }}</button>
    </form>
@endsection
