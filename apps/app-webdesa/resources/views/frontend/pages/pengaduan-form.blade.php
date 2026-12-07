{{-- Fallback complaint form (theme contract: theme::pages.pengaduan-form). Vars: $kategori (value => label), $tampil_publik (offer the public option),
     $aksi (POST, multipart: nama, telepon, email, kategori, judul, isi, publik, foto[] ≤ 3, honeypot situs_web), $tautan. --}}
@extends(theme_layout($layout ?? null, 'pengaduan-form'))

@section('content')
    <h1>{{ __('desa::desa.situs.buat_pengaduan') }}</h1>
    <form method="post" action="{{ $aksi }}" enctype="multipart/form-data" data-form-pengaduan style="display:grid;gap:.75rem;max-inline-size:40rem">
        @csrf
        <label>{{ __('desa::desa.pengaduan.nama') }} *<input type="text" name="nama" value="{{ old('nama') }}" maxlength="100" required style="display:block;inline-size:100%"></label>
        <p class="fb-meta" style="margin:0">{{ __('desa::desa.situs.kontak_salah_satu') }}</p>
        <label>{{ __('desa::desa.pengaduan.telepon') }}<input type="tel" name="telepon" value="{{ old('telepon') }}" style="display:block;inline-size:100%"></label>
        <label>{{ __('desa::desa.pengaduan.email') }}<input type="email" name="email" value="{{ old('email') }}" style="display:block;inline-size:100%"></label>
        <label>{{ __('desa::desa.pengaduan.kategori') }} *
            <select name="kategori" required style="display:block;inline-size:100%">
                @foreach ($kategori as $v => $label)<option value="{{ $v }}" @selected(old('kategori') === $v)>{{ $label }}</option>@endforeach
            </select>
        </label>
        <label>{{ __('desa::desa.pengaduan.judul') }} *<input type="text" name="judul" value="{{ old('judul') }}" maxlength="150" required style="display:block;inline-size:100%"></label>
        <label>{{ __('desa::desa.pengaduan.isi') }} *<textarea name="isi" rows="6" maxlength="5000" required style="display:block;inline-size:100%">{{ old('isi') }}</textarea></label>
        <label>{{ __('desa::desa.pengaduan.foto') }} <span class="fb-meta">({{ __('desa::desa.situs.foto_help') }})</span><input type="file" name="foto[]" multiple accept=".jpg,.jpeg,.png,.webp" style="display:block"></label>
        @if ($tampil_publik)
            <label><input type="checkbox" name="publik" value="1" @checked(old('publik'))> {{ __('desa::desa.situs.pengaduan_boleh_publik') }}</label>
        @endif
        <div style="position:absolute;inset-inline-start:-9999px" aria-hidden="true"><input type="text" name="situs_web" tabindex="-1" autocomplete="off"></div>
        @if ($errors->any())<ul style="color:#b91c1c" data-form-error>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>@endif
        <button type="submit">{{ __('desa::desa.situs.kirim_pengaduan') }}</button>
    </form>
@endsection
