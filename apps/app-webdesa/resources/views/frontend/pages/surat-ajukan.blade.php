{{-- Fallback letter request (theme contract: theme::pages.surat-ajukan).
     $tahap = 'verifikasi': $opsi_jenis (slug, nama), $jenis_dipilih, $aksi — POST fields nik, tanggal_lahir, jenis + hidden honeypot situs_web.
     $tahap = 'isian': $pemohon (name of the verified resident), $jenis (nama, syarat, perlu_ttd), $isian (kunci, label, tipe, wajib), $aksi, $keluar —
     POST multipart fields isian[kunci], email, telepon, lampiran[] (max 3: pdf/jpg/png ≤ 2 MB) + honeypot situs_web. --}}
@extends(theme_layout($layout ?? null, 'surat-ajukan'))

@section('content')
    <h1>{{ __('desa::desa.situs.ajukan_surat') }}</h1>
    @if ($tahap === 'verifikasi')
        <p>{{ __('desa::desa.situs.verifikasi_intro') }}</p>
        <form method="post" action="{{ $aksi }}" data-form-verifikasi style="display:grid;gap:.75rem;max-inline-size:28rem">
            @csrf
            <label>{{ __('desa::desa.situs.jenis_surat') }}
                <select name="jenis" required style="display:block;inline-size:100%">
                    @foreach ($opsi_jenis as $o)<option value="{{ $o['slug'] }}" @selected(old('jenis', $jenis_dipilih) === $o['slug'])>{{ $o['nama'] }}</option>@endforeach
                </select></label>
            <label>{{ __('desa::desa.situs.nik') }}<input type="text" name="nik" inputmode="numeric" maxlength="20" autocomplete="off" required style="display:block;inline-size:100%"></label>
            <label>{{ __('desa::desa.situs.tanggal_lahir') }}<input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}" required style="display:block;inline-size:100%"></label>
            <div style="position:absolute;inset-inline-start:-9999px" aria-hidden="true"><input type="text" name="situs_web" tabindex="-1" autocomplete="off"></div>
            @if ($errors->any())<p style="color:#b91c1c" data-form-error>{{ $errors->first() }}</p>@endif
            <button type="submit">{{ __('desa::desa.situs.lanjut') }}</button>
        </form>
        <p class="fb-meta">{{ __('desa::desa.situs.privasi_nik') }}</p>
    @else
        <p data-pemohon>{{ __('desa::desa.situs.pemohon_sebagai', ['nama' => $pemohon]) }}</p>
        <form method="post" action="{{ $keluar }}" style="margin-block-end:1rem">@csrf<button type="submit">{{ __('desa::desa.situs.bukan_saya') }}</button></form>
        <h2>{{ $jenis['nama'] }}</h2>
        @if ($jenis['syarat'])<div class="fb-meta">{{ __('desa::desa.situs.syarat') }}:</div><ul>@foreach ($jenis['syarat'] as $s)<li>{{ $s }}</li>@endforeach</ul>@endif
        <form method="post" action="{{ $aksi }}" enctype="multipart/form-data" data-form-surat style="display:grid;gap:.75rem;max-inline-size:36rem">
            @csrf
            @foreach ($isian as $i)
                <label>{{ $i['label'] }}@if ($i['wajib']) *@endif
                    @if ($i['tipe'] === 'textarea')
                        <textarea name="isian[{{ $i['kunci'] }}]" rows="3" @required($i['wajib']) style="display:block;inline-size:100%">{{ old('isian.'.$i['kunci']) }}</textarea>
                    @else
                        <input type="{{ $i['tipe'] === 'date' ? 'date' : ($i['tipe'] === 'number' ? 'number' : 'text') }}" name="isian[{{ $i['kunci'] }}]" value="{{ old('isian.'.$i['kunci']) }}" @required($i['wajib']) style="display:block;inline-size:100%">
                    @endif
                </label>
            @endforeach
            <label>{{ __('desa::desa.situs.email') }} <span class="fb-meta">({{ __('desa::desa.situs.opsional_email') }})</span><input type="email" name="email" value="{{ old('email') }}" style="display:block;inline-size:100%"></label>
            <label>{{ __('desa::desa.situs.telepon') }}<input type="tel" name="telepon" value="{{ old('telepon') }}" style="display:block;inline-size:100%"></label>
            <label>{{ __('desa::desa.situs.lampiran') }} <span class="fb-meta">({{ __('desa::desa.situs.lampiran_help') }})</span><input type="file" name="lampiran[]" multiple accept=".pdf,.jpg,.jpeg,.png" style="display:block"></label>
            <div style="position:absolute;inset-inline-start:-9999px" aria-hidden="true"><input type="text" name="situs_web" tabindex="-1" autocomplete="off"></div>
            @if ($errors->any())<ul style="color:#b91c1c" data-form-error>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>@endif
            <button type="submit">{{ __('desa::desa.situs.kirim_pengajuan') }}</button>
        </form>
    @endif
@endsection
