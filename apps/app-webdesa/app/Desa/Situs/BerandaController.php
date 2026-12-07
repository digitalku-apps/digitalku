<?php

declare(strict_types=1);

namespace App\Desa\Situs;

use App\Desa\Kabar\Models\Agenda;
use App\Desa\Kabar\Models\Pengumuman;
use App\Desa\Profil\Models\Profil;
use Illuminate\Contracts\View\View;

/** Public home page; themes receive ready-made data (spec 50 §12). */
class BerandaController
{
    public function index(Situs $situs): View
    {
        return view('theme::pages.home', [
            'sambutan' => ProfilController::html(Profil::data()->sambutan),
            'kabar' => $situs->kabarList($situs->kabarTayang()->latest('diterbitkan_at')->limit(6)->get()),
            'pengumuman' => Pengumuman::query()->tayang()->orderByDesc('disematkan')->orderByDesc('mulai')->limit(4)->get()
                ->map(fn (Pengumuman $p) => $situs->pengumumanData($p))->all(),
            'agenda' => Agenda::query()->mendatang()->orderBy('mulai')->limit(4)->get()->map(fn (Agenda $a) => $situs->agendaData($a))->all(),
        ]);
    }
}
