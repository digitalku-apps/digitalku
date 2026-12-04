{{-- PMB registration (app contract: $gelombang array|null, $pilihan, $kelasProgram, $aksi, $cekStatus, $tautan). --}}
@extends(theme_layout($layout ?? null, 'pmb'))

@section('content')
    @include('theme::partials.page-head', ['heading' => __('siakad::siakad.pmb.public_title')])
    <div class="cl-container cl-section cl-with-sidebar">
        <div class="cl-content">
            @if ($gelombang === null)
                <div class="cl-notice" data-pmb-closed>
                    <svg class="cl-icon cl-notice-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 4h-1V2h-2v2H8V2H6v2H5a2 2 0 0 0-2 2v14c0 1.1.9 2 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 16H5V9h14zM8.5 11.6l2 2-2 2 1 1 2-2 2 2 1-1-2-2 2-2-1-1-2 2-2-2z"/></svg>
                    <div>
                        <p class="cl-notice-text">{{ __('siakad::siakad.pmb.closed') }}</p>
                        <a href="{{ $cekStatus }}" class="cl-btn cl-btn-navy">{{ __('siakad::siakad.pmb.check_status') }} <span class="cl-arrow" aria-hidden="true">→</span></a>
                    </div>
                </div>
            @else
                <section class="cl-wave" data-pmb-wave>
                    <div class="cl-wave-head">
                        <p class="cl-wave-label">{{ __('siakad::siakad.pmb.gelombang') }} · {{ __('siakad::siakad.mahasiswa.angkatan') }} {{ $gelombang['angkatan'] }}</p>
                        <h2>{{ $gelombang['nama'] }}</h2>
                    </div>
                    <ul class="cl-wave-facts">
                        <li><svg class="cl-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 4h-1V2h-2v2H8V2H6v2H5a2 2 0 0 0-2 2v14c0 1.1.9 2 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 16H5V9h14zM7 11h5v5H7z"/></svg>{{ __('siakad::siakad.pmb.period', ['mulai' => $gelombang['mulai'], 'selesai' => $gelombang['selesai']]) }}</li>
                        @if ($gelombang['biaya'])
                            <li><svg class="cl-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 7H3a1 1 0 0 0-1 1v8a1 1 0 0 0 1 1h18a1 1 0 0 0 1-1V8a1 1 0 0 0-1-1zm-1 8H4V9h16zm-8-5a2 2 0 1 0 0 4 2 2 0 0 0 0-4z"/></svg>{{ __('siakad::siakad.pmb.fee', ['biaya' => $gelombang['biaya']]) }}</li>
                        @endif
                    </ul>
                    @if ($gelombang['keterangan'])
                        <div class="cl-wave-notes">
                            <h3>{{ __('siakad::siakad.pmb.keterangan') }}</h3>
                            <p class="cl-pre" dir="auto">{{ $gelombang['keterangan'] }}</p>
                        </div>
                    @endif
                    <p class="cl-wave-foot"><a href="{{ $cekStatus }}" class="cl-more">{{ __('siakad::siakad.pmb.check_status') }} <span class="cl-arrow" aria-hidden="true">→</span></a></p>
                </section>

                @if ($errors->any())
                    <div class="cl-alert cl-alert-error" role="alert" data-pmb-errors>
                        <p class="cl-alert-title">{{ __('siakad::siakad.pmb.fix_errors') }}</p>
                        <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                @endif

                <form method="post" action="{{ $aksi }}" enctype="multipart/form-data" class="cl-form" data-pmb-form>
                    @csrf
                    <div class="cl-hp" aria-hidden="true">
                        <label>Website <input type="text" name="situs_web" tabindex="-1" autocomplete="off"></label>
                    </div>

                    <fieldset class="cl-fieldset">
                        <legend><span class="cl-step" aria-hidden="true">1</span>{{ __('siakad::siakad.pmb.section_biodata') }}</legend>
                        <div class="cl-fields">
                            <div class="cl-field cl-field-full">
                                <label for="pmb-nama">{{ __('siakad::siakad.pmb.field.nama') }} <span class="cl-req" aria-hidden="true">*</span></label>
                                <input id="pmb-nama" name="nama" value="{{ old('nama') }}" required maxlength="150" autocomplete="name" @error('nama') aria-invalid="true" aria-describedby="pmb-nama-error" @enderror>
                                @error('nama')<p class="cl-field-error" id="pmb-nama-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="cl-field">
                                <label for="pmb-nik">{{ __('siakad::siakad.pmb.field.nik') }}</label>
                                <input id="pmb-nik" name="nik" value="{{ old('nik') }}" inputmode="numeric" pattern="[0-9]{16}" maxlength="16" dir="ltr" @error('nik') aria-invalid="true" aria-describedby="pmb-nik-error" @enderror>
                                @error('nik')<p class="cl-field-error" id="pmb-nik-error">{{ $message }}</p>@enderror
                            </div>
                            <fieldset class="cl-field cl-choice" @error('jenis_kelamin') aria-describedby="pmb-jk-error" @enderror>
                                <legend>{{ __('siakad::siakad.pmb.field.jenis_kelamin') }} <span class="cl-req" aria-hidden="true">*</span></legend>
                                <div class="cl-choice-row">
                                    <label class="cl-check"><input type="radio" name="jenis_kelamin" value="L" @checked(old('jenis_kelamin') === 'L') required> {{ __('siakad::siakad.pmb.gender.L') }}</label>
                                    <label class="cl-check"><input type="radio" name="jenis_kelamin" value="P" @checked(old('jenis_kelamin') === 'P')> {{ __('siakad::siakad.pmb.gender.P') }}</label>
                                </div>
                                @error('jenis_kelamin')<p class="cl-field-error" id="pmb-jk-error">{{ $message }}</p>@enderror
                            </fieldset>
                            <div class="cl-field">
                                <label for="pmb-tempat-lahir">{{ __('siakad::siakad.pmb.field.tempat_lahir') }} <span class="cl-req" aria-hidden="true">*</span></label>
                                <input id="pmb-tempat-lahir" name="tempat_lahir" value="{{ old('tempat_lahir') }}" required maxlength="100" @error('tempat_lahir') aria-invalid="true" aria-describedby="pmb-tempat-lahir-error" @enderror>
                                @error('tempat_lahir')<p class="cl-field-error" id="pmb-tempat-lahir-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="cl-field">
                                <label for="pmb-tanggal-lahir">{{ __('siakad::siakad.pmb.field.tanggal_lahir') }} <span class="cl-req" aria-hidden="true">*</span></label>
                                <input id="pmb-tanggal-lahir" type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}" required @error('tanggal_lahir') aria-invalid="true" aria-describedby="pmb-tanggal-lahir-error" @enderror>
                                @error('tanggal_lahir')<p class="cl-field-error" id="pmb-tanggal-lahir-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="cl-field cl-field-full">
                                <label for="pmb-nama-ibu">{{ __('siakad::siakad.pmb.field.nama_ibu') }} <span class="cl-req" aria-hidden="true">*</span></label>
                                <input id="pmb-nama-ibu" name="nama_ibu" value="{{ old('nama_ibu') }}" required maxlength="150" @error('nama_ibu') aria-invalid="true" aria-describedby="pmb-nama-ibu-error" @enderror>
                                @error('nama_ibu')<p class="cl-field-error" id="pmb-nama-ibu-error">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </fieldset>

                    <fieldset class="cl-fieldset">
                        <legend><span class="cl-step" aria-hidden="true">2</span>{{ __('siakad::siakad.pmb.section_contact') }}</legend>
                        <div class="cl-fields">
                            <div class="cl-field">
                                <label for="pmb-email">{{ __('siakad::siakad.pmb.field.email') }} <span class="cl-req" aria-hidden="true">*</span></label>
                                <input id="pmb-email" type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" dir="ltr" @error('email') aria-invalid="true" aria-describedby="pmb-email-error" @enderror>
                                @error('email')<p class="cl-field-error" id="pmb-email-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="cl-field">
                                <label for="pmb-telepon">{{ __('siakad::siakad.pmb.field.telepon') }} <span class="cl-req" aria-hidden="true">*</span></label>
                                <input id="pmb-telepon" type="tel" name="telepon" value="{{ old('telepon') }}" required maxlength="30" autocomplete="tel" dir="ltr" @error('telepon') aria-invalid="true" aria-describedby="pmb-telepon-error" @enderror>
                                @error('telepon')<p class="cl-field-error" id="pmb-telepon-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="cl-field cl-field-full">
                                <label for="pmb-alamat">{{ __('siakad::siakad.pmb.field.alamat') }} <span class="cl-req" aria-hidden="true">*</span></label>
                                <textarea id="pmb-alamat" name="alamat" rows="3" required maxlength="1000" @error('alamat') aria-invalid="true" aria-describedby="pmb-alamat-error" @enderror>{{ old('alamat') }}</textarea>
                                @error('alamat')<p class="cl-field-error" id="pmb-alamat-error">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </fieldset>

                    <fieldset class="cl-fieldset">
                        <legend><span class="cl-step" aria-hidden="true">3</span>{{ __('siakad::siakad.pmb.section_school') }}</legend>
                        <div class="cl-fields">
                            <div class="cl-field">
                                <label for="pmb-asal-sekolah">{{ __('siakad::siakad.pmb.field.asal_sekolah') }} <span class="cl-req" aria-hidden="true">*</span></label>
                                <input id="pmb-asal-sekolah" name="asal_sekolah" value="{{ old('asal_sekolah') }}" required maxlength="150" @error('asal_sekolah') aria-invalid="true" aria-describedby="pmb-asal-sekolah-error" @enderror>
                                @error('asal_sekolah')<p class="cl-field-error" id="pmb-asal-sekolah-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="cl-field">
                                <label for="pmb-tahun-lulus">{{ __('siakad::siakad.pmb.field.tahun_lulus') }}</label>
                                <input id="pmb-tahun-lulus" type="number" name="tahun_lulus" value="{{ old('tahun_lulus') }}" min="1950" max="{{ now()->year + 1 }}" @error('tahun_lulus') aria-invalid="true" aria-describedby="pmb-tahun-lulus-error" @enderror>
                                @error('tahun_lulus')<p class="cl-field-error" id="pmb-tahun-lulus-error">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </fieldset>

                    <fieldset class="cl-fieldset">
                        <legend><span class="cl-step" aria-hidden="true">4</span>{{ __('siakad::siakad.pmb.section_choice') }}</legend>
                        <div class="cl-fields">
                            <div class="cl-field">
                                <label for="pmb-prodi1">{{ __('siakad::siakad.pmb.field.prodi1_id') }} <span class="cl-req" aria-hidden="true">*</span></label>
                                <select id="pmb-prodi1" name="prodi1_id" required @error('prodi1_id') aria-invalid="true" aria-describedby="pmb-prodi1-error" @enderror>
                                    <option value="">—</option>
                                    @foreach ($pilihan as $id => $label)<option value="{{ $id }}" @selected((string) old('prodi1_id') === (string) $id)>{{ $label }}</option>@endforeach
                                </select>
                                @error('prodi1_id')<p class="cl-field-error" id="pmb-prodi1-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="cl-field">
                                <label for="pmb-prodi2">{{ __('siakad::siakad.pmb.field.prodi2_id') }}</label>
                                <select id="pmb-prodi2" name="prodi2_id" @error('prodi2_id') aria-invalid="true" aria-describedby="pmb-prodi2-error" @enderror>
                                    <option value="">—</option>
                                    @foreach ($pilihan as $id => $label)<option value="{{ $id }}" @selected((string) old('prodi2_id') === (string) $id)>{{ $label }}</option>@endforeach
                                </select>
                                @error('prodi2_id')<p class="cl-field-error" id="pmb-prodi2-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="cl-field">
                                <label for="pmb-kelas">{{ __('siakad::siakad.pmb.field.kelas_program') }} <span class="cl-req" aria-hidden="true">*</span></label>
                                <select id="pmb-kelas" name="kelas_program" required @error('kelas_program') aria-invalid="true" aria-describedby="pmb-kelas-error" @enderror>
                                    @foreach ($kelasProgram as $k => $label)<option value="{{ $k }}" @selected(old('kelas_program', 'reguler') === $k)>{{ $label }}</option>@endforeach
                                </select>
                                @error('kelas_program')<p class="cl-field-error" id="pmb-kelas-error">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </fieldset>

                    <fieldset class="cl-fieldset">
                        <legend><span class="cl-step" aria-hidden="true">5</span>{{ __('siakad::siakad.pmb.section_files') }}</legend>
                        <div class="cl-fields">
                            <div class="cl-field">
                                <label for="pmb-foto">{{ __('siakad::siakad.pmb.field.foto') }}</label>
                                <input id="pmb-foto" type="file" name="foto" accept=".jpg,.jpeg,.png,.webp" aria-describedby="pmb-foto-help @error('foto') pmb-foto-error @enderror" @error('foto') aria-invalid="true" @enderror>
                                <p class="cl-help" id="pmb-foto-help">{{ __('siakad::siakad.pmb.foto_help') }}</p>
                                @error('foto')<p class="cl-field-error" id="pmb-foto-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="cl-field">
                                <label for="pmb-ijazah">{{ __('siakad::siakad.pmb.field.ijazah') }}</label>
                                <input id="pmb-ijazah" type="file" name="ijazah" accept=".pdf,.jpg,.jpeg,.png" aria-describedby="pmb-ijazah-help @error('ijazah') pmb-ijazah-error @enderror" @error('ijazah') aria-invalid="true" @enderror>
                                <p class="cl-help" id="pmb-ijazah-help">{{ __('siakad::siakad.pmb.ijazah_help') }}</p>
                                @error('ijazah')<p class="cl-field-error" id="pmb-ijazah-error">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </fieldset>

                    <div class="cl-form-end">
                        <label class="cl-check cl-agree"><input type="checkbox" name="setuju" value="1" @checked(old('setuju')) required @error('setuju') aria-invalid="true" aria-describedby="pmb-setuju-error" @enderror> <span>{{ __('siakad::siakad.pmb.agree') }} <span class="cl-req" aria-hidden="true">*</span></span></label>
                        @error('setuju')<p class="cl-field-error" id="pmb-setuju-error">{{ $message }}</p>@enderror
                        <button type="submit" class="cl-btn cl-btn-gold cl-submit">{{ __('siakad::siakad.pmb.submit') }}</button>
                    </div>
                </form>
            @endif
        </div>
        @include('theme::partials.sidebar')
    </div>
@endsection
