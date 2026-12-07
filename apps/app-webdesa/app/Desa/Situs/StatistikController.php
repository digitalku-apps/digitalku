<?php

declare(strict_types=1);

namespace App\Desa\Situs;

use App\Desa\Statistik\Statistik;
use App\Desa\Support\Angka;
use Illuminate\Contracts\View\View;

/** Public population statistics: aggregates only, hidden categories left out (spec 50 §1, §12). */
class StatistikController
{
    public function index(Statistik $statistik): View
    {
        page_meta()->title(__('desa::desa.situs.menu_statistik'));
        $kategori = [];
        foreach (Statistik::tampil() as $k) {
            $rows = $statistik->kategori($k);
            $maks = max([1, ...array_column($rows, 'jumlah')]);
            $kategori[] = [
                'kode' => $k,
                'judul' => __('desa::desa.statistik.kategori_'.$k),
                'baris' => array_map(fn (array $r) => $r + ['lebar' => round($r['jumlah'] / $maks * 100, 1), 'persen_label' => Angka::persen($r['persen'])], $rows),
            ];
        }

        return view('theme::pages.statistik', [
            'ringkasan' => $statistik->ringkasan(),
            'kategori' => $kategori,
        ]);
    }
}
