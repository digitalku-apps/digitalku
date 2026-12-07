<?php

declare(strict_types=1);

namespace App\Desa\Surat;

use App\Desa\Penduduk\Models\Penduduk;
use App\Desa\Situs\Situs;
use App\Desa\Surat\Models\Surat;
use Digitalku\Core\Support\HtmlSanitizer;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;

/**
 * Fills a letter template: {nama}, {nik}, {ttl}, … from the resident, {desa}, {kecamatan}, … from the village,
 * {tanggal}/{nomor} from the letter and {kunci} of every extra field. Values are escaped; the template is sanitised.
 */
class Templat
{
    /** @return list<string> placeholders offered in the editor help */
    public static function placeholder(): array
    {
        return ['nama', 'nik', 'no_kk', 'ttl', 'tempat_lahir', 'tanggal_lahir', 'umur', 'jenis_kelamin', 'agama', 'pekerjaan', 'pendidikan',
            'status_perkawinan', 'alamat', 'rt', 'rw', 'dusun', 'desa', 'kecamatan', 'kabupaten', 'provinsi', 'wilayah_desa', 'nomor', 'tanggal'];
    }

    public function isi(Surat $surat): HtmlString
    {
        $nilai = $this->nilai($surat->penduduk, $surat->isian ?? [], $surat->jenis->daftarIsian(), $surat->nomor, $surat->tanggal_surat);
        $html = HtmlSanitizer::clean((string) $surat->jenis->templat);
        $html = (string) preg_replace_callback('/\{([a-z0-9_]+)\}/', fn ($m) => array_key_exists($m[1], $nilai) ? e($nilai[$m[1]]) : $m[0], $html);

        return new HtmlString($html);
    }

    /**
     * @param  array<string, mixed>  $isian
     * @param  list<array{kunci: string, label: string, tipe: string, wajib: bool}>  $definisi
     * @return array<string, string>
     */
    public function nilai(Penduduk $p, array $isian, array $definisi, ?string $nomor, ?Carbon $tanggal): array
    {
        $w = $p->wilayah;
        $rantai = [];
        for ($x = $w; $x !== null; $x = $x->parent) {
            $rantai[$x->tingkat] = $x->nama;
        }
        $alamat = implode(', ', array_filter([
            $p->alamat,
            isset($rantai['rt']) ? 'RT '.$rantai['rt'] : null,
            isset($rantai['rw']) ? 'RW '.$rantai['rw'] : null,
            isset($rantai['dusun']) ? __('desa::desa.wilayah.tingkat_dusun').' '.$rantai['dusun'] : null,
            (string) setting('general.identity.name', config('app.name')),
        ]));
        $nilai = [
            'nama' => $p->nama, 'nik' => $p->nik, 'no_kk' => (string) $p->no_kk,
            'tempat_lahir' => (string) $p->tempat_lahir, 'tanggal_lahir' => Situs::tanggal($p->tanggal_lahir),
            'ttl' => trim(($p->tempat_lahir ? $p->tempat_lahir.', ' : '').Situs::tanggal($p->tanggal_lahir)),
            'umur' => (string) $p->umur(),
            'jenis_kelamin' => Penduduk::label('jenis_kelamin', $p->jenis_kelamin), 'agama' => Penduduk::label('agama', $p->agama),
            'pekerjaan' => Penduduk::label('pekerjaan', $p->pekerjaan), 'pendidikan' => Penduduk::label('pendidikan', $p->pendidikan),
            'status_perkawinan' => Penduduk::label('status_perkawinan', $p->status_perkawinan),
            'alamat' => $alamat, 'rt' => $rantai['rt'] ?? '', 'rw' => $rantai['rw'] ?? '', 'dusun' => $rantai['dusun'] ?? '',
            'desa' => (string) setting('general.identity.name', config('app.name')),
            'kecamatan' => (string) setting('desa.profil.kecamatan', ''), 'kabupaten' => (string) setting('desa.profil.kabupaten', ''),
            'provinsi' => (string) setting('desa.profil.provinsi', ''),
            // "Desa Sukamaju, Kecamatan Ciawi, Kabupaten Bogor" — empty parts left out.
            'wilayah_desa' => implode(', ', array_filter([
                (string) setting('general.identity.name', config('app.name')),
                filled(setting('desa.profil.kecamatan')) ? __('desa::desa.surat.pdf.kecamatan_teks', ['nama' => (string) setting('desa.profil.kecamatan')]) : null,
                (string) setting('desa.profil.kabupaten', ''),
            ])),
            'nomor' => (string) $nomor, 'tanggal' => Situs::tanggal($tanggal ?? now(Situs::zona())),
        ];
        foreach ($definisi as $d) {
            $v = $isian[$d['kunci']] ?? '';
            $nilai[$d['kunci']] = $d['tipe'] === 'date' && is_string($v) && $v !== '' ? Situs::tanggal(Carbon::parse($v)) : (is_scalar($v) ? (string) $v : '');
        }

        return $nilai;
    }
}
