{{-- Printable receipt for one accepted payment. The browser's "Save as PDF" makes the PDF. --}}
@php
    $t = fn (string $k, array $r = []) => __('siakad::siakad.keuangan.'.$k, $r);
    $rp = fn ($n) => \App\Siakad\Keuangan\Kasir::rupiah($n);
    $m = $tagihan->mahasiswa;
@endphp
@include('siakad::print.partials.head', ['title' => $t('receipt').' '.$p->nomor])
    <header><h1>{{ setting('kampus.identity.nama') ?: (setting('general.identity.name') ?: config('app.name')) }}</h1><h2>{{ $t('receipt') }} · {{ $p->nomor }}</h2></header>
    <dl>
        <dt>{{ $t('date') }}</dt><dd>{{ $p->tanggal->translatedFormat('d F Y') }}</dd>
        <dt>NIM</dt><dd>{{ $m?->nim }}</dd>
        <dt>{{ __('siakad::siakad.mahasiswa.nama') }}</dt><dd>{{ $m?->nama }}</dd>
        <dt>{{ __('siakad::siakad.prodi.title') }}</dt><dd>{{ $m?->prodi?->label() }}</dd>
        <dt>{{ $t('bill') }}</dt><dd>{{ $tagihan->nomor }} · {{ $t('jenis_'.$tagihan->jenis) }}{{ $tagihan->semester ? ' · '.$tagihan->semester->name() : '' }}</dd>
        <dt>{{ $t('method') }}</dt><dd>{{ $t('method_'.$p->metode) }}</dd>
    </dl>
    <table>
        <tbody>
            <tr><th>{{ $t('amount_paid') }}</th><td class="num" data-siakad-receipt-amount><strong>{{ $rp($p->jumlah) }}</strong></td></tr>
            <tr><th>{{ $t('bill_total') }}</th><td class="num">{{ $rp($tagihan->total) }}</td></tr>
            <tr><th>{{ $t('paid_total') }}</th><td class="num">{{ $rp($tagihan->dibayar) }}</td></tr>
            <tr><th>{{ $t('remaining') }}</th><td class="num">{{ $rp($tagihan->sisa()) }}</td></tr>
        </tbody>
    </table>
    <p style="font-size:9pt;color:#555">{{ $t('receipt_note') }}</p>
</body></html>
