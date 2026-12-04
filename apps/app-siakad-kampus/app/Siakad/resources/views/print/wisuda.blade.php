{{-- Printable list of graduation participants of one period (approved and graduated). --}}
@php $t = fn (string $k, array $r = []) => __('siakad::siakad.wisuda.'.$k, $r); @endphp
@include('siakad::print.partials.head', ['title' => $t('print_title').' — '.$periode->nama])
    <header>
        <h1>{{ setting('kampus.identity.nama') ?: (setting('general.identity.name') ?: config('app.name')) }}</h1>
        <h2>{{ $t('print_title') }} · {{ $periode->nama }}</h2>
    </header>
    <dl>
        @if ($periode->tanggal)<dt>{{ $t('tanggal') }}</dt><dd>{{ $periode->tanggal->translatedFormat('j F Y') }}</dd>@endif
        @if ($periode->tempat)<dt>{{ $t('tempat') }}</dt><dd>{{ $periode->tempat }}</dd>@endif
        <dt>{{ $t('peserta') }}</dt><dd>{{ $peserta->count() }}</dd>
    </dl>
    <table data-siakad-wisuda-print>
        <thead><tr><th>#</th><th>NIM</th><th>{{ __('siakad::siakad.mahasiswa.nama') }}</th><th>{{ __('siakad::siakad.prodi.title') }}</th>
            <th>{{ $t('judul_ta') }}</th><th>IPK</th><th>{{ $t('predikat') }}</th><th>{{ $t('nomor_sk') }}</th></tr></thead>
        <tbody>
            @foreach ($peserta as $i => $p)
                <tr><td class="num">{{ $i + 1 }}</td><td>{{ $p->mahasiswa?->nim }}</td><td>{{ $p->mahasiswa?->nama }}</td><td>{{ $p->prodi?->label() }}</td>
                    <td>{{ $p->judul_ta }}</td><td class="num">{{ $p->ipk }}</td><td>{{ $p->predikat ? $t('predikat_list.'.$p->predikat) : '—' }}</td>
                    <td>{{ $p->nomor_sk ?? '—' }}</td></tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
