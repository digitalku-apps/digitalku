{{-- Fallback PMB page (theme contract: theme::pages.pmb). Vars: $gelombang (array|null), $pilihan (id => label), $kelasProgram, $aksi, $cekStatus. --}}
@extends(theme_layout($layout ?? null, 'pmb'))

@php
    $f = fn (string $k) => __('siakad::siakad.pmb.field.'.$k);
    $err = fn (string $k) => $errors->first($k);
@endphp

@section('content')
    <h1>{{ __('siakad::siakad.pmb.public_title') }}</h1>

    @if ($gelombang === null)
        <p data-pmb-closed>{{ __('siakad::siakad.pmb.closed') }}</p>
        <p><a href="{{ $cekStatus }}">{{ __('siakad::siakad.pmb.check_status') }}</a></p>
    @else
        <section data-pmb-wave>
            <h2>{{ $gelombang['nama'] }}</h2>
            <p>{{ __('siakad::siakad.pmb.period', ['mulai' => $gelombang['mulai'], 'selesai' => $gelombang['selesai']]) }}
                @if ($gelombang['biaya']) · {{ __('siakad::siakad.pmb.fee', ['biaya' => $gelombang['biaya']]) }}@endif</p>
            @if ($gelombang['keterangan'])<p style="white-space: pre-line">{{ $gelombang['keterangan'] }}</p>@endif
            <p><a href="{{ $cekStatus }}">{{ __('siakad::siakad.pmb.check_status') }}</a></p>
        </section>

        @if ($errors->any())
            <div role="alert" data-pmb-errors><p>{{ __('siakad::siakad.pmb.fix_errors') }}</p>
                <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif

        <form method="post" action="{{ $aksi }}" enctype="multipart/form-data" data-pmb-form>
            @csrf
            <div style="position: absolute; inset-inline-start: -10000px" aria-hidden="true">
                <label>Website <input type="text" name="situs_web" tabindex="-1" autocomplete="off"></label>
            </div>

            <fieldset>
                <legend>{{ __('siakad::siakad.pmb.section_biodata') }}</legend>
                <p><label>{{ $f('nama') }} *<br><input name="nama" value="{{ old('nama') }}" required maxlength="150" autocomplete="name"></label></p>
                <p><label>{{ $f('nik') }}<br><input name="nik" value="{{ old('nik') }}" inputmode="numeric" pattern="[0-9]{16}" maxlength="16"></label></p>
                <p>{{ $f('jenis_kelamin') }} *<br>
                    <label><input type="radio" name="jenis_kelamin" value="L" @checked(old('jenis_kelamin') === 'L') required> {{ __('siakad::siakad.pmb.gender.L') }}</label>
                    <label><input type="radio" name="jenis_kelamin" value="P" @checked(old('jenis_kelamin') === 'P')> {{ __('siakad::siakad.pmb.gender.P') }}</label></p>
                <p><label>{{ $f('tempat_lahir') }} *<br><input name="tempat_lahir" value="{{ old('tempat_lahir') }}" required maxlength="100"></label></p>
                <p><label>{{ $f('tanggal_lahir') }} *<br><input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}" required></label></p>
                <p><label>{{ $f('nama_ibu') }} *<br><input name="nama_ibu" value="{{ old('nama_ibu') }}" required maxlength="150"></label></p>
            </fieldset>

            <fieldset>
                <legend>{{ __('siakad::siakad.pmb.section_contact') }}</legend>
                <p><label>{{ $f('email') }} *<br><input type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email"></label></p>
                <p><label>{{ $f('telepon') }} *<br><input type="tel" name="telepon" value="{{ old('telepon') }}" required maxlength="30" autocomplete="tel"></label></p>
                <p><label>{{ $f('alamat') }} *<br><textarea name="alamat" rows="3" required maxlength="1000">{{ old('alamat') }}</textarea></label></p>
            </fieldset>

            <fieldset>
                <legend>{{ __('siakad::siakad.pmb.section_school') }}</legend>
                <p><label>{{ $f('asal_sekolah') }} *<br><input name="asal_sekolah" value="{{ old('asal_sekolah') }}" required maxlength="150"></label></p>
                <p><label>{{ $f('tahun_lulus') }}<br><input type="number" name="tahun_lulus" value="{{ old('tahun_lulus') }}" min="1950" max="{{ now()->year + 1 }}"></label></p>
            </fieldset>

            <fieldset>
                <legend>{{ __('siakad::siakad.pmb.section_choice') }}</legend>
                <p><label>{{ $f('prodi1_id') }} *<br><select name="prodi1_id" required>
                    <option value="">—</option>
                    @foreach ($pilihan as $id => $label)<option value="{{ $id }}" @selected((string) old('prodi1_id') === (string) $id)>{{ $label }}</option>@endforeach
                </select></label></p>
                <p><label>{{ $f('prodi2_id') }}<br><select name="prodi2_id">
                    <option value="">—</option>
                    @foreach ($pilihan as $id => $label)<option value="{{ $id }}" @selected((string) old('prodi2_id') === (string) $id)>{{ $label }}</option>@endforeach
                </select></label></p>
                <p><label>{{ $f('kelas_program') }} *<br><select name="kelas_program" required>
                    @foreach ($kelasProgram as $k => $label)<option value="{{ $k }}" @selected(old('kelas_program', 'reguler') === $k)>{{ $label }}</option>@endforeach
                </select></label></p>
            </fieldset>

            <fieldset>
                <legend>{{ __('siakad::siakad.pmb.section_files') }}</legend>
                <p><label>{{ $f('foto') }}<br><input type="file" name="foto" accept=".jpg,.jpeg,.png,.webp"></label><br><small>{{ __('siakad::siakad.pmb.foto_help') }}</small></p>
                <p><label>{{ $f('ijazah') }}<br><input type="file" name="ijazah" accept=".pdf,.jpg,.jpeg,.png"></label><br><small>{{ __('siakad::siakad.pmb.ijazah_help') }}</small></p>
            </fieldset>

            <p><label><input type="checkbox" name="setuju" value="1" @checked(old('setuju')) required> {{ __('siakad::siakad.pmb.agree') }}</label></p>
            <p><button type="submit">{{ __('siakad::siakad.pmb.submit') }}</button></p>
        </form>
    @endif
@endsection
