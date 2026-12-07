@extends(theme_layout($layout ?? null, 'contact'))

@section('content')
    <div class="nw-page nw-contact">
        <h1>{{ __('news::news.kontak.title') }}</h1>
        <ul class="nw-footer-contact nw-contact-info">
            @if ($kontak['alamat'])<li>{{ $kontak['alamat'] }}</li>@endif
            @if ($kontak['telepon'])<li>@include('theme::partials.icon', ['i' => 'phone'])<span dir="ltr">{{ $kontak['telepon'] }}</span></li>@endif
            @if ($kontak['email'])<li>@include('theme::partials.icon', ['i' => 'mail'])<a href="mailto:{{ $kontak['email'] }}">{{ $kontak['email'] }}</a></li>@endif
        </ul>
        @if (session('status'))<p role="status" class="nw-notice">{{ session('status') }}</p>@endif
        @if ($errors->any())<div role="alert" class="nw-alert">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
        <form method="post" action="{{ $aksi }}" class="nw-form" data-form-kontak>
            @csrf
            <div class="nw-form-row">
                <label>{{ __('news::news.kontak.nama') }}<input name="nama" value="{{ old('nama') }}" required maxlength="100"></label>
                <label>{{ __('news::news.kontak.email') }}<input type="email" name="email" value="{{ old('email') }}" required maxlength="150"></label>
            </div>
            <label>{{ __('news::news.kontak.subjek') }}<input name="subjek" value="{{ old('subjek') }}" required maxlength="150"></label>
            <label>{{ __('news::news.kontak.pesan') }}<textarea name="pesan" rows="6" required minlength="10" maxlength="5000">{{ old('pesan') }}</textarea></label>
            <p class="nw-hp" aria-hidden="true"><label>Website <input name="situs_web" tabindex="-1" autocomplete="off"></label></p>
            <button type="submit" class="nw-btn nw-btn-primary">{{ __('news::news.kontak.kirim') }}</button>
        </form>
    </div>
@endsection
