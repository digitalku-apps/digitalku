{{-- Printable transcript. The browser's "Save as PDF" makes the PDF. --}}
@php $t = fn (string $k, array $r = []) => __('siakad::siakad.nilai.'.$k, $r); @endphp
@include('siakad::print.partials.head', ['title' => $t('transkrip').' '.$mahasiswa->nim])
    <header><h1>{{ setting('kampus.identity.nama') ?: (setting('general.identity.name') ?: config('app.name')) }}</h1><h2>{{ $t('transkrip_title') }}</h2></header>
    <dl>
        <dt>NIM</dt><dd>{{ $mahasiswa->nim }}</dd>
        <dt>{{ __('siakad::siakad.mahasiswa.nama') }}</dt><dd>{{ $mahasiswa->nama }}</dd>
        <dt>{{ __('siakad::siakad.prodi.title') }}</dt><dd>{{ $mahasiswa->prodi?->label() }}</dd>
    </dl>
    <table>
        <thead><tr><th>No</th><th>{{ __('siakad::siakad.matakuliah.kode') }}</th><th>{{ __('siakad::siakad.matakuliah.title') }}</th><th>SKS</th><th>{{ $t('letter') }}</th><th>{{ $t('weight_point') }}</th></tr></thead>
        <tbody>
            @foreach ($rows as $i => $r)
                <tr><td class="num">{{ $i + 1 }}</td><td>{{ $r->kode }}</td><td>{{ $r->namaLokal() }}</td><td class="num">{{ $r->sks }}</td><td>{{ $r->nilai_huruf }}</td><td class="num">{{ number_format($r->bobot, 2) }}</td></tr>
            @endforeach
        </tbody>
    </table>
    <p><strong>IPK</strong> {{ $ipk['ipk'] ?? '—' }} · <strong>{{ $t('sks_lulus') }}</strong> {{ $ipk['sks'] }}</p>
    <p style="font-size:9pt;color:#555">{{ $t('rule_'.$aturan) }} {{ $hanyaLulus ? $t('only_passed_note') : $t('all_graded_note') }}</p>
</body></html>
