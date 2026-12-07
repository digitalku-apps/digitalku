<?php

declare(strict_types=1);

namespace App\Desa\Statistik;

use App\Desa\Penduduk\Models\Penduduk;
use App\Desa\Profil\Models\Wilayah;
use App\Desa\Situs\Situs;
use Illuminate\Support\Carbon;

/**
 * Aggregate population figures computed from living residents only (spec 50 §1, §9). Never returns
 * personal data; categories can be hidden from the public site in Settings → Desa → Statistik.
 */
class Statistik
{
    public const KATEGORI = ['jenis_kelamin', 'umur', 'dusun', 'pendidikan', 'pekerjaan', 'agama', 'status_perkawinan'];

    /** Age groups (years): label key → [min, max]. */
    public const UMUR = ['0_4' => [0, 4], '5_9' => [5, 9], '10_14' => [10, 14], '15_19' => [15, 19], '20_24' => [20, 24], '25_29' => [25, 29],
        '30_34' => [30, 34], '35_39' => [35, 39], '40_44' => [40, 44], '45_49' => [45, 49], '50_54' => [50, 54], '55_59' => [55, 59],
        '60_64' => [60, 64], '65_69' => [65, 69], '70_74' => [70, 74], '75' => [75, null]];

    /** @return list<string> categories shown on the public site */
    public static function tampil(): array
    {
        return array_values(array_filter(self::KATEGORI, fn ($k) => (bool) setting('desa.statistik.tampil_'.$k, true)));
    }

    /** @return array{penduduk: int, laki: int, perempuan: int, kk: int} */
    public function ringkasan(): array
    {
        $jk = Penduduk::query()->hidup()->groupBy('jenis_kelamin')->selectRaw('jenis_kelamin, COUNT(*) as n')->pluck('n', 'jenis_kelamin');

        return [
            'penduduk' => (int) $jk->sum(),
            'laki' => (int) ($jk['L'] ?? 0),
            'perempuan' => (int) ($jk['P'] ?? 0),
            'kk' => Penduduk::query()->hidup()->whereNotNull('kk_hash')->distinct()->count('kk_hash'),
        ];
    }

    /**
     * One category as rows {label, jumlah, persen, laki, perempuan}, largest share first for free-form
     * categories and in natural order for ordered ones (age, education).
     *
     * @return list<array{kode: string, label: string, jumlah: int, laki: int, perempuan: int, persen: float}>
     */
    public function kategori(string $kategori, ?Carbon $pada = null): array
    {
        $hitung = match ($kategori) {
            'umur' => $this->umur($pada),
            'dusun' => $this->dusun(),
            default => $this->kolom($kategori),
        };
        $total = array_sum(array_column($hitung, 'jumlah')) ?: 1;

        return array_map(fn (array $r) => $r + ['persen' => round($r['jumlah'] / $total * 100, 1)], $hitung);
    }

    /** @return list<array{kode: string, label: string, jumlah: int, laki: int, perempuan: int}> */
    private function kolom(string $kolom): array
    {
        $rows = Penduduk::query()->hidup()->groupBy($kolom, 'jenis_kelamin')->selectRaw("{$kolom} as k, jenis_kelamin as jk, COUNT(*) as n")->get();
        $urut = $kolom === 'jenis_kelamin' ? Penduduk::OPSI['jenis_kelamin'] : [...Penduduk::OPSI[$kolom], ''];
        $out = [];
        foreach ($urut as $kode) {
            $cocok = $rows->filter(fn ($r) => (string) $r->getAttribute('k') === $kode);
            $n = (int) $cocok->sum('n');
            if ($n === 0) {
                continue;
            }
            $out[] = [
                'kode' => $kode === '' ? 'tidak_diisi' : $kode,
                'label' => $kode === '' ? __('desa::desa.statistik.tidak_diisi') : Penduduk::label($kolom, $kode),
                'jumlah' => $n,
                'laki' => (int) $cocok->where('jk', 'L')->sum('n'),
                'perempuan' => (int) $cocok->where('jk', 'P')->sum('n'),
            ];
        }
        if (in_array($kolom, ['pekerjaan', 'agama'], true)) {
            usort($out, fn ($a, $b) => $b['jumlah'] <=> $a['jumlah']);
        }

        return $out;
    }

    /** @return list<array{kode: string, label: string, jumlah: int, laki: int, perempuan: int}> */
    private function umur(?Carbon $pada): array
    {
        $hari = ($pada ?? now(Situs::zona()))->copy()->startOfDay();
        $grup = array_fill_keys(array_keys(self::UMUR), ['L' => 0, 'P' => 0]);
        foreach (Penduduk::query()->hidup()->toBase()->get(['tanggal_lahir', 'jenis_kelamin']) as $r) {
            $umur = (int) Carbon::parse((string) $r->tanggal_lahir)->diffInYears($hari, true);
            foreach (self::UMUR as $k => [$min, $max]) {
                if ($umur >= $min && ($max === null || $umur <= $max)) {
                    $grup[$k][$r->jenis_kelamin === 'L' ? 'L' : 'P']++;
                    break;
                }
            }
        }

        return collect($grup)->map(fn ($g, $k) => ['kode' => (string) $k, 'label' => __('desa::desa.statistik.umur_'.$k), 'jumlah' => $g['L'] + $g['P'], 'laki' => $g['L'], 'perempuan' => $g['P']])
            ->values()->all();
    }

    /** @return list<array{kode: string, label: string, jumlah: int, laki: int, perempuan: int}> */
    private function dusun(): array
    {
        $peta = Wilayah::petaDusun();
        $grup = [];
        foreach (Penduduk::query()->hidup()->groupBy('wilayah_id', 'jenis_kelamin')->selectRaw('wilayah_id as w, jenis_kelamin as jk, COUNT(*) as n')->get() as $r) {
            $nama = $r->getAttribute('w') !== null ? ($peta[(int) $r->getAttribute('w')] ?? null) : null;
            $kunci = $nama ?? '';
            $grup[$kunci] ??= ['L' => 0, 'P' => 0];
            $grup[$kunci][$r->getAttribute('jk') === 'L' ? 'L' : 'P'] += (int) $r->getAttribute('n');
        }
        $urut = array_values(array_unique([...array_values(Wilayah::query()->tingkat(Wilayah::DUSUN)->orderBy('urutan')->orderBy('nama')->pluck('nama')->all()), '']));
        $out = [];
        foreach ($urut as $nama) {
            if (! isset($grup[$nama])) {
                continue;
            }
            $out[] = ['kode' => $nama === '' ? 'tidak_diisi' : $nama, 'label' => $nama === '' ? __('desa::desa.statistik.tidak_diisi') : $nama,
                'jumlah' => $grup[$nama]['L'] + $grup[$nama]['P'], 'laki' => $grup[$nama]['L'], 'perempuan' => $grup[$nama]['P']];
        }

        return $out;
    }
}
