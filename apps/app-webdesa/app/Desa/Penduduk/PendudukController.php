<?php

declare(strict_types=1);

namespace App\Desa\Penduduk;

use App\Desa\Penduduk\Models\Penduduk;
use Illuminate\Contracts\View\View;

/** Admin resident detail page. */
class PendudukController
{
    public function show(Penduduk $penduduk): View
    {
        $penduduk->load('wilayah.parent.parent');
        $keluarga = $penduduk->kk_hash === null ? collect()
            : Penduduk::query()->where('kk_hash', $penduduk->kk_hash)->whereKeyNot($penduduk->id)->orderBy('tanggal_lahir')->get();

        return view('desa::admin.penduduk', ['penduduk' => $penduduk, 'keluarga' => $keluarga]);
    }
}
