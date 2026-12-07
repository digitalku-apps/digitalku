{{-- Comments: plain text (isi is already escaped), one reply level. Keep the hidden "situs_web" field (spam trap). --}}
@if ($komentar['tampil'] && ! $pratinjau)
    <section id="komentar" class="nw-comments" data-komentar>
        <h2 class="nw-section-title">{{ __('news::news.komentar.situs.judul', ['n' => $komentar['jumlah']]) }}</h2>
        @if (session('komentar_status'))<p role="status" class="nw-notice" data-komentar-status>{{ session('komentar_status') }}</p>@endif
        @if ($errors->komentar->any())<div role="alert" class="nw-alert">@foreach ($errors->komentar->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
        @foreach ($komentar['daftar'] as $k)
            <div class="nw-comment" data-komentar-item="{{ $k['id'] }}">
                <p class="nw-comment-head"><strong>{{ $k['nama'] }}</strong>@if ($k['redaksi'])<span class="nw-badge">{{ __('news::news.komentar.situs.redaksi') }}</span>@endif <time datetime="{{ $k['waktu'] }}">{{ $k['waktu_label'] }}</time></p>
                <p>{{ $k['isi'] }}</p>
                @foreach ($k['balasan'] as $b)
                    <div class="nw-comment nw-reply" data-komentar-balasan="{{ $b['id'] }}">
                        <p class="nw-comment-head"><strong>{{ $b['nama'] }}</strong>@if ($b['redaksi'])<span class="nw-badge">{{ __('news::news.komentar.situs.redaksi') }}</span>@endif <time datetime="{{ $b['waktu'] }}">{{ $b['waktu_label'] }}</time></p>
                        <p>{{ $b['isi'] }}</p>
                    </div>
                @endforeach
            </div>
        @endforeach
        @if ($komentar['terbuka'])
            <form method="post" action="{{ $komentar['url'] }}" class="nw-form" data-komentar-form>
                @csrf
                <p class="nw-hp" aria-hidden="true"><label>Website <input type="text" name="situs_web" tabindex="-1" autocomplete="off"></label></p>
                @if ($komentar['daftar'])
                    <label>{{ __('news::news.komentar.situs.balas') }}
                        <select name="parent_id"><option value="">{{ __('news::news.komentar.situs.komentar_baru') }}</option>@foreach ($komentar['daftar'] as $k)<option value="{{ $k['id'] }}" @selected(old('parent_id') == $k['id'])>{{ $k['nama'] }}</option>@endforeach</select>
                    </label>
                @endif
                <div class="nw-form-row">
                    <label>{{ __('news::news.komentar.situs.nama') }}<input type="text" name="nama" value="{{ old('nama') }}" required maxlength="100"></label>
                    <label>{{ __('news::news.komentar.situs.email') }}<input type="email" name="email" value="{{ old('email') }}" required maxlength="150"><small>{{ __('news::news.komentar.situs.email_privat') }}</small></label>
                </div>
                <label>{{ __('news::news.komentar.situs.isi') }}<textarea name="isi" rows="4" required maxlength="3000">{{ old('isi') }}</textarea></label>
                <button type="submit" class="nw-btn nw-btn-primary">{{ __('news::news.komentar.situs.kirim') }}</button>
            </form>
        @else
            <p class="nw-meta" data-komentar-tutup>{{ __('news::news.komentar.situs.ditutup') }}</p>
        @endif
    </section>
@endif
