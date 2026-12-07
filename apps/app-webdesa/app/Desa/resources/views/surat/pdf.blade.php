{{-- Letter PDF (dompdf). Vars: $surat, $isi (HtmlString), $kop (logo, baris, nama, alamat), $tempat_tanggal, $ttd (jabatan, nama, nip, gambar, stempel), $qr (data URI). --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ $surat->jenis->nama }} {{ $surat->nomor }}</title>
    <style>
        @page { margin: 1.6cm 2cm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11pt; line-height: 1.5; color: #111; }
        .kop { border-bottom: 3px double #111; padding-bottom: 6px; margin-bottom: 14px; }
        .kop td { vertical-align: middle; }
        .kop .teks { text-align: center; }
        .kop .baris { font-size: 12pt; font-weight: bold; margin: 0; }
        .kop .nama { font-size: 15pt; font-weight: bold; margin: 0; }
        .kop .alamat { font-size: 9pt; margin: 2px 0 0; }
        .judul { text-align: center; margin: 10px 0 0; font-size: 12pt; font-weight: bold; text-decoration: underline; text-transform: uppercase; }
        .nomor { text-align: center; margin: 0 0 16px; }
        .isi table { border-collapse: collapse; margin: 6px 0 6px 20px; }
        .isi td { padding: 1px 8px 1px 0; vertical-align: top; }
        .isi p { margin: 6px 0; text-align: justify; }
        .ttd { width: 100%; margin-top: 24px; }
        .ttd td { vertical-align: top; }
        .blok { text-align: center; position: relative; }
        .gambar { height: 70px; }
        .stempel { position: absolute; left: 10px; top: 30px; height: 90px; opacity: .85; }
        .qr { width: 85px; height: 85px; }
        .kecil { font-size: 8pt; color: #444; }
    </style>
</head>
<body>
    <table class="kop" width="100%">
        <tr>
            <td width="80">@if ($kop['logo'])<img src="{{ $kop['logo'] }}" style="max-height:70px;max-width:75px" alt="">@endif</td>
            <td class="teks">
                @foreach ($kop['baris'] as $b)<p class="baris">{{ $b }}</p>@endforeach
                <p class="nama">{{ $kop['nama'] }}</p>
                @if ($kop['alamat'])<p class="alamat">{{ $kop['alamat'] }}</p>@endif
            </td>
            <td width="80"></td>
        </tr>
    </table>

    <p class="judul">{{ $surat->jenis->nama }}</p>
    <p class="nomor">{{ __('desa::desa.surat.pdf.nomor') }}: {{ $surat->nomor }}</p>

    <div class="isi">{{ $isi }}</div>

    <table class="ttd">
        <tr>
            <td width="50%">
                <img class="qr" src="{{ $qr }}" alt="">
                <div class="kecil">{{ __('desa::desa.surat.pdf.qr') }}<br>{{ __('desa::desa.surat.pdf.kode', ['kode' => $surat->kode]) }}</div>
            </td>
            <td width="50%" class="blok">
                <div>{{ $tempat_tanggal }}</div>
                <div>{{ $ttd['jabatan'] }}</div>
                @if ($ttd['stempel'])<img class="stempel" src="{{ $ttd['stempel'] }}" alt="">@endif
                <div style="height:75px">@if ($ttd['gambar'])<img class="gambar" src="{{ $ttd['gambar'] }}" alt="">@endif</div>
                <div style="font-weight:bold;text-decoration:underline">{{ $ttd['nama'] }}</div>
                @if ($ttd['nip'])<div>{{ __('desa::desa.surat.pdf.nip', ['nip' => $ttd['nip']]) }}</div>@endif
            </td>
        </tr>
    </table>
</body>
</html>
