{{-- Printable KHS. The browser's "Save as PDF" makes the PDF. --}}
@php $t = fn (string $k, array $r = []) => __('siakad::siakad.nilai.'.$k, $r); @endphp
@include('siakad::print.partials.head', ['title' => $t('khs').' '.$mahasiswa->nim])
    <header><h1>{{ setting('kampus.identity.nama') ?: (setting('general.identity.name') ?: config('app.name')) }}</h1><h2>{{ $t('khs_title') }} · {{ $semester?->name() }}</h2></header>
    <dl>
        <dt>NIM</dt><dd>{{ $mahasiswa->nim }}</dd>
        <dt>{{ __('siakad::siakad.mahasiswa.nama') }}</dt><dd>{{ $mahasiswa->nama }}</dd>
        <dt>{{ __('siakad::siakad.prodi.title') }}</dt><dd>{{ $mahasiswa->prodi?->label() }}</dd>
    </dl>
    <table>
        <thead><tr><th>{{ __('siakad::siakad.matakuliah.kode') }}</th><th>{{ __('siakad::siakad.matakuliah.title') }}</th><th>SKS</th><th>{{ $t('letter') }}</th><th>{{ $t('weight_point') }}</th><th>{{ $t('quality') }}</th></tr></thead>
        <tbody>
            @foreach ($courses as $c)
                <tr><td>{{ $c->kode }}</td><td>{{ $c->nama }}</td><td class="num">{{ $c->sks }}</td>
                    @if ($c->published)<td>{{ $c->huruf }}</td><td class="num">{{ number_format($c->bobot, 2) }}</td><td class="num">{{ number_format($c->bobot * $c->sks, 2) }}</td>
                    @else<td colspan="3">{{ $t('not_published') }}</td>@endif</tr>
            @endforeach
        </tbody>
    </table>
    <p><strong>IPS</strong> {{ $ips['ip'] ?? '—' }} · <strong>IPK</strong> {{ $ipk['ipk'] ?? '—' }} · <strong>{{ $t('sks_lulus') }}</strong> {{ $ipk['sks'] }}</p>
</body></html>
